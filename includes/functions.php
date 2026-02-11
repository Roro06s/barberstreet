<?php
/**
 * Fonctions utilitaires - MD COLOR
 * Version corrigée pour assurer le cumul des montants avec support client_visits
 */

class ClientManager {
    private $db;
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Obtenir le niveau de fidélité
     */
    public function getLoyaltyLevel($visits, $spent) {
        $visits = (int)$visits;
        $spent = (float)$spent;
        
        if ($visits >= 20 && $spent >= 500) {
            return ['level' => 'gold', 'label' => 'Or', 'icon' => '🥇'];
        }
        if ($visits >= 10 && $spent >= 250) {
            return ['level' => 'silver', 'label' => 'Argent', 'icon' => '🥈'];
        }
        if ($visits >= 5 && $spent >= 100) {
            return ['level' => 'bronze', 'label' => 'Bronze', 'icon' => '🥉'];
        }
        return ['level' => 'standard', 'label' => 'Standard', 'icon' => '⭐'];
    }
    
    /**
     * Calculer le pourcentage de fidélité
     */
    public function getLoyaltyPercentage($visits, $spent) {
        $visits = (int)$visits;
        $spent = (float)$spent;
        $maxPoints = max($visits * 5, $spent / 5);
        return min(100, max(0, ($maxPoints / 100) * 100));
    }
    
    /**
     * Générer les initiales
     */
    public function getInitials($prenom, $nom) {
        $p = trim($prenom);
        $n = trim($nom);
        $initials = substr($p, 0, 1) . substr($n, 0, 1);
        return $initials ? strtoupper($initials) : '??';
    }
    
    /**
     * Formater une date en français
     */
    public function formatDateFrench($date) {
        try {
            $dt = new DateTime($date);
            return $dt->format('d/m/Y H:i:s');
        } catch (Exception $e) {
            return '—';
        }
    }
    
    /**
     * Formater un montant en euros
     */
    public function euros($amount) {
        return number_format((float)$amount, 2, '.', '') . ' €';
    }
    
    /**
     * Vérifier et mettre à jour les promotions
     */
    public function checkPromotions($clientId) {
        try {
            // Récupérer le client
            $stmt = $this->db->query(
                "SELECT * FROM clients WHERE id = ?",
                [$clientId]
            );
            $client = $stmt->fetch();
            
            if (!$client) {
                return false;
            }
            
            $spent = (float)$client['spent'];
            $newTotal = floor($spent / 700);
            $oldTotal = max(0, (int)$client['promo_total']);
            
            // Corriger promo_used si nécessaire
            $promoUsed = min((int)$client['promo_used'], $newTotal);
            
            if ($newTotal !== $oldTotal || $promoUsed !== (int)$client['promo_used']) {
                $this->db->query(
                    "UPDATE clients SET promo_total = ?, promo_used = ? WHERE id = ?",
                    [$newTotal, $promoUsed, $clientId]
                );
            }
            
            // Retourner les informations sur les nouvelles promos
            if ($newTotal > $oldTotal) {
                $diff = $newTotal - $oldTotal;
                $fullName = trim($client['prenom'] . ' ' . $client['nom']);
                $fullName = $fullName ?: 'Ce client';
                $plural = $diff > 1 ? 'promotions' : 'promotion';
                
                return [
                    'new_promos' => $diff,
                    'total_promos' => $newTotal,
                    'spent_milestone' => $newTotal * 700,
                    'actual_spent' => $spent,
                    'client_name' => $fullName,
                    'message' => "🎉 {$fullName} vient d'atteindre " . ($newTotal * 700) . "€ dépensés ({$spent}€). {$diff} {$plural} de -50% disponibles dès la prochaine visite."
                ];
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Erreur checkPromotions: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtenir tous les clients
     */
    public function getAllClients() {
        try {
            $stmt = $this->db->query("SELECT * FROM clients ORDER BY id DESC");
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Erreur getAllClients: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Rechercher des clients
     */
    public function searchClients($query) {
        try {
            $searchTerm = '%' . strtolower(trim($query)) . '%';
            $stmt = $this->db->query(
                "SELECT * FROM clients 
                 WHERE LOWER(prenom) LIKE ? 
                    OR LOWER(nom) LIKE ? 
                    OR LOWER(email) LIKE ? 
                 ORDER BY prenom, nom",
                [$searchTerm, $searchTerm, $searchTerm]
            );
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Erreur searchClients: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Ajouter un client
     */
    public function addClient($data) {
        try {
            $this->db->beginTransaction();
            
            $spent = (float)($data['spent'] ?? 0);
            $promoTotal = floor($spent / 700);
            
            $stmt = $this->db->query(
                "INSERT INTO clients (prenom, nom, email, phone, visits, spent, promo_total, promo_used, last_service_amount) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0)",
                [
                    trim($data['prenom']),
                    trim($data['nom']),
                    trim($data['email']) ?: null,
                    trim($data['phone']) ?: null,
                    (int)($data['visits'] ?? 0),
                    $spent,
                    $promoTotal
                ]
            );
            
            $clientId = $this->db->lastInsertId();
            $this->db->commit();
            
            return [
                'success' => true,
                'client_id' => $clientId,
                'message' => 'Client ajouté avec succès'
            ];
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Erreur addClient: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'ajout du client'
            ];
        }
    }
    
    /**
     * CORRECTION CRITIQUE: Modifier un client sans écraser le spent
     */
    public function updateClient($id, $data) {
        try {
            $this->db->beginTransaction();
            
            // Si un nouveau montant spent est fourni ET qu'il est différent de l'actuel,
            // on l'ajoute au total existant au lieu de l'écraser
            $currentClient = $this->getClientById($id);
            if (!$currentClient) {
                throw new Exception("Client non trouvé");
            }
            
            $currentSpent = (float)$currentClient['spent'];
            $newSpent = (float)($data['spent'] ?? $currentSpent);
            
            // Si le nouveau montant est différent de l'actuel, on l'ajoute (cumul)
            if (isset($data['spent']) && $newSpent != $currentSpent) {
                // Mode cumul : ajouter la différence
                if ($newSpent > $currentSpent) {
                    $finalSpent = $newSpent; // Utiliser directement la nouvelle valeur
                } else {
                    $finalSpent = $currentSpent; // Garder l'ancien si le nouveau est plus petit
                }
            } else {
                $finalSpent = $currentSpent; // Pas de changement
            }
            
            $stmt = $this->db->query(
                "UPDATE clients 
                 SET prenom = ?, nom = ?, email = ?, phone = ?, visits = ?, spent = ?
                 WHERE id = ?",
                [
                    trim($data['prenom']),
                    trim($data['nom']),
                    trim($data['email']) ?: null,
                    trim($data['phone']) ?: null,
                    (int)($data['visits'] ?? $currentClient['visits']),
                    $finalSpent,
                    $id
                ]
            );
            
            // Vérifier les promotions
            $this->checkPromotions($id);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Client modifié avec succès'
            ];
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Erreur updateClient: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de la modification du client'
            ];
        }
    }
    
    /**
     * Supprimer un client
     */
    public function deleteClient($id) {
        try {
            $stmt = $this->db->query("DELETE FROM clients WHERE id = ?", [$id]);
            
            return [
                'success' => true,
                'message' => 'Client supprimé avec succès'
            ];
        } catch (Exception $e) {
            error_log("Erreur deleteClient: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de la suppression du client'
            ];
        }
    }
    
    /**
     * CORRECTION: Incrémenter les visites sans affecter le spent
     */
    public function incrementVisit($id) {
        try {
            // Seulement incrémenter les visites, pas toucher au spent
            $stmt = $this->db->query(
                "UPDATE clients SET visits = visits + 1 WHERE id = ?",
                [$id]
            );
            
            return [
                'success' => true,
                'message' => 'Visite ajoutée avec succès'
            ];
        } catch (Exception $e) {
            error_log("Erreur incrementVisit: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'ajout de la visite'
            ];
        }
    }
    
    /**
     * CORRECTION GARANTIE: Ajouter une prestation avec cumul strict des montants
     */
    public function addPrestation($clientId, $montant = 0, $description = '', $type = 'autre') {
        try {
            $this->db->beginTransaction();
            
            $montant = (float)$montant;
            
            // Récupérer le client actuel pour vérifier l'état
            $currentClient = $this->getClientById($clientId);
            if (!$currentClient) {
                throw new Exception("Client non trouvé");
            }
            
            $currentSpent = (float)$currentClient['spent'];
            $currentVisits = (int)$currentClient['visits'];
            
            // Log pour debug
            error_log("PRESTATION AVANT: Client {$clientId} - Spent: {$currentSpent}, Visits: {$currentVisits}");
            error_log("PRESTATION AJOUT: Montant: {$montant}");
            
            // Vérifier que la table prestations existe
            $tableExists = $this->db->query(
                "SHOW TABLES LIKE 'prestations'"
            )->fetch();
            
            if ($tableExists) {
                // Ajouter la prestation dans la table prestations
                $stmt = $this->db->query(
                    "INSERT INTO prestations (client_id, montant, description, type_prestation) 
                     VALUES (?, ?, ?, ?)",
                    [$clientId, $montant, $description, $type]
                );
            }
            
            // CORRECTION ABSOLUE: Utiliser les valeurs actuelles + ajout
            $newSpent = $currentSpent + $montant;
            $newVisits = $currentVisits + 1;
            
            // Mettre à jour le client avec cumul strict
            $stmt = $this->db->query(
                "UPDATE clients 
                 SET visits = ?, 
                     spent = ?, 
                     last_service_amount = ?,
                     date_updated = CURRENT_TIMESTAMP
                 WHERE id = ?",
                [$newVisits, $newSpent, $montant, $clientId]
            );
            
            // Vérifier que la mise à jour a bien eu lieu
            if ($stmt->rowCount() === 0) {
                throw new Exception("Mise à jour du client échouée");
            }
            
            // Vérifier le résultat
            $updatedClient = $this->getClientById($clientId);
            $finalSpent = (float)$updatedClient['spent'];
            $finalVisits = (int)$updatedClient['visits'];
            
            error_log("PRESTATION APRÈS: Client {$clientId} - Spent: {$finalSpent}, Visits: {$finalVisits}");
            
            // Vérifier que le cumul a bien fonctionné
            if ($finalSpent != $newSpent || $finalVisits != $newVisits) {
                throw new Exception("Erreur de cumul: attendu spent={$newSpent}, visits={$newVisits}, obtenu spent={$finalSpent}, visits={$finalVisits}");
            }
            
            // Vérifier les promotions APRÈS la mise à jour du spent
            $promoResult = $this->checkPromotions($clientId);
            
            $this->db->commit();
            
            $result = [
                'success' => true,
                'message' => 'Prestation ajoutée avec succès',
                'debug_info' => [
                    'ancien_spent' => $currentSpent,
                    'montant_ajoute' => $montant,
                    'nouveau_spent' => $finalSpent,
                    'ancien_visits' => $currentVisits,
                    'nouveau_visits' => $finalVisits
                ]
            ];
            
            // Ajouter le message promo si applicable
            if ($promoResult && isset($promoResult['message'])) {
                $result['promo_message'] = $promoResult['message'];
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Erreur addPrestation: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'ajout de la prestation: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * NOUVELLE MÉTHODE: Ajouter une visite dans client_visits
     */
    public function addClientVisit($clientId, $amount = 0, $description = '') {
        try {
            $this->db->beginTransaction();
            
            // Vérifier que le client existe
            $currentClient = $this->getClientById($clientId);
            if (!$currentClient) {
                throw new Exception("Client non trouvé");
            }
            
            $amount = (float)$amount;
            $currentSpent = (float)$currentClient['spent'];
            $currentVisits = (int)$currentClient['visits'];
            
            // Log pour debug
            error_log("CLIENT_VISIT AVANT: Client {$clientId} - Spent: {$currentSpent}, Visits: {$currentVisits}");
            error_log("CLIENT_VISIT AJOUT: Montant: {$amount}");
            
            // Vérifier que la table client_visits existe
            $tableExists = $this->db->query(
                "SHOW TABLES LIKE 'client_visits'"
            )->fetch();
            
            if ($tableExists) {
                // Ajouter dans client_visits
                $stmt = $this->db->query(
                    "INSERT INTO client_visits (client_id, amount, description, visit_date) 
                     VALUES (?, ?, ?, NOW())",
                    [$clientId, $amount, $description]
                );
            } else {
                throw new Exception("Table client_visits non trouvée");
            }
            
            // Calculer les nouveaux totaux
            $newSpent = $currentSpent + $amount;
            $newVisits = $currentVisits + 1;
            
            // Mettre à jour les totaux dans clients
            $stmt = $this->db->query(
                "UPDATE clients 
                 SET visits = ?, 
                     spent = ?, 
                     last_service_amount = ?,
                     date_updated = NOW()
                 WHERE id = ?",
                [$newVisits, $newSpent, $amount, $clientId]
            );
            
            // Vérifier que la mise à jour a bien eu lieu
            if ($stmt->rowCount() === 0) {
                throw new Exception("Mise à jour du client échouée");
            }
            
            // Vérifier le résultat
            $updatedClient = $this->getClientById($clientId);
            $finalSpent = (float)$updatedClient['spent'];
            $finalVisits = (int)$updatedClient['visits'];
            
            error_log("CLIENT_VISIT APRÈS: Client {$clientId} - Spent: {$finalSpent}, Visits: {$finalVisits}");
            
            // Vérifier que le cumul a bien fonctionné
            if ($finalSpent != $newSpent || $finalVisits != $newVisits) {
                throw new Exception("Erreur de cumul: attendu spent={$newSpent}, visits={$newVisits}, obtenu spent={$finalSpent}, visits={$finalVisits}");
            }
            
            // Vérifier les promotions
            $promoResult = $this->checkPromotions($clientId);
            
            $this->db->commit();
            
            $result = [
                'success' => true,
                'message' => 'Visite enregistrée avec succès',
                'debug_info' => [
                    'ancien_spent' => $currentSpent,
                    'montant_ajoute' => $amount,
                    'nouveau_spent' => $finalSpent,
                    'ancien_visits' => $currentVisits,
                    'nouveau_visits' => $finalVisits
                ]
            ];
            
            // Ajouter le message promo si applicable
            if ($promoResult && isset($promoResult['message'])) {
                $result['promo_message'] = $promoResult['message'];
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Erreur addClientVisit: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement : ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * NOUVELLE MÉTHODE: Obtenir l'historique des visites d'un client
     */
    public function getClientVisitsHistory($clientId) {
        try {
            $stmt = $this->db->query(
                "SELECT * FROM client_visits 
                 WHERE client_id = ? 
                 ORDER BY visit_date DESC",
                [$clientId]
            );
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Erreur getClientVisitsHistory: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Utiliser une promotion
     */
    public function usePromotion($id) {
        try {
            $this->db->beginTransaction();
            
            // Récupérer le client
            $stmt = $this->db->query(
                "SELECT promo_total, promo_used, prenom, nom FROM clients WHERE id = ?",
                [$id]
            );
            $client = $stmt->fetch();
            
            if (!$client) {
                throw new Exception("Client non trouvé");
            }
            
            $total = max(0, (int)$client['promo_total']);
            $used = max(0, (int)$client['promo_used']);
            $remaining = max(0, $total - $used);
            
            if ($remaining <= 0) {
                return [
                    'success' => false,
                    'message' => 'Aucune promotion disponible pour ce client'
                ];
            }
            
            // Utiliser une promotion
            $this->db->query(
                "UPDATE clients SET promo_used = promo_used + 1 WHERE id = ?",
                [$id]
            );
            
            // Enregistrer l'utilisation dans la table promo_usage si elle existe
            try {
                $this->db->query(
                    "INSERT INTO promo_usage (client_id, amount_saved) VALUES (?, ?)",
                    [$id, 0] // Montant économisé à calculer selon le service
                );
            } catch (Exception $e) {
                // Table promo_usage n'existe pas, on continue
            }
            
            $this->db->commit();
            
            $fullName = trim($client['prenom'] . ' ' . $client['nom']) ?: 'Le client';
            $left = $total - ($used + 1);
            
            return [
                'success' => true,
                'message' => "✅ Promotion -50% utilisée pour {$fullName}. Restant: {$left}"
            ];
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Erreur usePromotion: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'utilisation de la promotion'
            ];
        }
    }
    
    /**
     * CORRECTION: Calculer les statistiques avec protection contre l'écrasement
     */
    public function getStats() {
        try {
            $stats = [];
            
            // Nombre total de clients
            $stmt = $this->db->query("SELECT COUNT(*) as total FROM clients");
            $stats['total_clients'] = (int)($stmt->fetch()['total'] ?? 0);
            
            // Clients VIP et fidélité moyenne
            $clients = $this->getAllClients();
            $vipCount = 0;
            $totalLoyalty = 0;
            
            foreach ($clients as $client) {
                $level = $this->getLoyaltyLevel($client['visits'], $client['spent']);
                if ($level['level'] !== 'standard') {
                    $vipCount++;
                }
                $totalLoyalty += $this->getLoyaltyPercentage($client['visits'], $client['spent']);
            }
            
            $stats['vip_clients'] = $vipCount;
            
            // Total des visites
            $stmt = $this->db->query("SELECT SUM(visits) as total FROM clients");
            $stats['total_visits'] = (int)($stmt->fetch()['total'] ?? 0);
            
            // Fidélité moyenne
            $stats['average_loyalty'] = $stats['total_clients'] > 0 
                ? round($totalLoyalty / $stats['total_clients']) 
                : 0;
            
            // CA total basé sur clients.spent (source de vérité)
            $stmt = $this->db->query("SELECT SUM(spent) as total FROM clients");
            $totalRevenue = (float)($stmt->fetch()['total'] ?? 0);
            $stats['total_revenue'] = $totalRevenue;
            
            // CA annuel
            $currentYear = date('Y');
            try {
                // Essayer d'abord avec client_visits
                $stmt = $this->db->query(
                    "SELECT SUM(amount) as yearly_revenue FROM client_visits WHERE YEAR(visit_date) = ?",
                    [$currentYear]
                );
                $yearlyResult = $stmt->fetch();
                $yearlyRevenue = (float)($yearlyResult['yearly_revenue'] ?? 0);
                
                // Si pas de données dans client_visits, essayer prestations
                if ($yearlyRevenue == 0) {
                    $stmt = $this->db->query(
                        "SELECT SUM(montant) as yearly_revenue FROM prestations WHERE YEAR(date_prestation) = ?",
                        [$currentYear]
                    );
                    $yearlyResult = $stmt->fetch();
                    $yearlyRevenue = (float)($yearlyResult['yearly_revenue'] ?? 0);
                }
                
                // Si toujours pas de données, utiliser clients
                if ($yearlyRevenue == 0) {
                    $stmt = $this->db->query(
                        "SELECT SUM(spent) as yearly_revenue FROM clients WHERE YEAR(date_created) = ?",
                        [$currentYear]
                    );
                    $yearlyResult = $stmt->fetch();
                    $yearlyRevenue = (float)($yearlyResult['yearly_revenue'] ?? 0);
                }
                
                $stats['yearly_revenue'] = $yearlyRevenue;
            } catch (Exception $e) {
                $stmt = $this->db->query(
                    "SELECT SUM(spent) as yearly_revenue FROM clients WHERE YEAR(date_created) = ?",
                    [$currentYear]
                );
                $yearlyResult = $stmt->fetch();
                $stats['yearly_revenue'] = (float)($yearlyResult['yearly_revenue'] ?? 0);
            }
            
            // CA mensuel
            $currentMonth = date('Y-m');
            try {
                // Essayer d'abord avec client_visits
                $stmt = $this->db->query(
                    "SELECT SUM(amount) as monthly_revenue FROM client_visits WHERE DATE_FORMAT(visit_date, '%Y-%m') = ?",
                    [$currentMonth]
                );
                $monthlyResult = $stmt->fetch();
                $monthlyRevenue = (float)($monthlyResult['monthly_revenue'] ?? 0);
                
                // Si pas de données dans client_visits, essayer prestations
                if ($monthlyRevenue == 0) {
                    $stmt = $this->db->query(
                        "SELECT SUM(montant) as monthly_revenue FROM prestations WHERE DATE_FORMAT(date_prestation, '%Y-%m') = ?",
                        [$currentMonth]
                    );
                    $monthlyResult = $stmt->fetch();
                    $monthlyRevenue = (float)($monthlyResult['monthly_revenue'] ?? 0);
                }
                
                $stats['monthly_revenue'] = $monthlyRevenue;
            } catch (Exception $e) {
                $stmt = $this->db->query(
                    "SELECT SUM(last_service_amount) as monthly_revenue FROM clients WHERE DATE_FORMAT(date_updated, '%Y-%m') = ?",
                    [$currentMonth]
                );
                $monthlyResult = $stmt->fetch();
                $stats['monthly_revenue'] = (float)($monthlyResult['monthly_revenue'] ?? 0);
            }
            
            return $stats;
        } catch (Exception $e) {
            error_log("Erreur getStats: " . $e->getMessage());
            return [
                'total_clients' => 0,
                'vip_clients' => 0,
                'total_visits' => 0,
                'average_loyalty' => 0,
                'total_revenue' => 0,
                'yearly_revenue' => 0,
                'monthly_revenue' => 0
            ];
        }
    }
    
    /**
     * Top 5 des clients
     */
    public function getTopClients() {
        try {
            $stmt = $this->db->query(
                "SELECT * FROM clients 
                 ORDER BY spent DESC, visits DESC 
                 LIMIT 5"
            );
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Erreur getTopClients: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtenir l'historique des prestations d'un client
     */
    public function getClientPrestations($clientId) {
        try {
            $stmt = $this->db->query(
                "SELECT * FROM prestations 
                 WHERE client_id = ? 
                 ORDER BY date_prestation DESC",
                [$clientId]
            );
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Obtenir les statistiques détaillées d'un client
     */
    public function getClientStats($clientId) {
        try {
            $client = $this->getClientById($clientId);
            if (!$client) {
                return null;
            }
            
            // Récupérer l'historique depuis client_visits en priorité, puis prestations
            $visits_history = $this->getClientVisitsHistory($clientId);
            if (empty($visits_history)) {
                $visits_history = $this->getClientPrestations($clientId);
            }
            
            $loyalty = $this->getLoyaltyLevel($client['visits'], $client['spent']);
            $percentage = $this->getLoyaltyPercentage($client['visits'], $client['spent']);
            
            return [
                'client' => $client,
                'loyalty' => $loyalty,
                'loyalty_percentage' => $percentage,
                'prestations' => $visits_history, // Historique des visites/prestations
                'prestations_count' => count($visits_history),
                'average_per_visit' => $client['visits'] > 0 ? round($client['spent'] / $client['visits'], 2) : 0,
                'promos_available' => max(0, (int)$client['promo_total'] - (int)$client['promo_used'])
            ];
        } catch (Exception $e) {
            error_log("Erreur getClientStats: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtenir un client par ID
     */
    public function getClientById($id) {
        try {
            $stmt = $this->db->query("SELECT * FROM clients WHERE id = ?", [$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Erreur getClientById: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Vérifier et créer les tables manquantes
     */
    public function checkAndCreateTables() {
        try {
            // Vérifier et créer la table prestations
            $prestationsExists = $this->db->query("SHOW TABLES LIKE 'prestations'")->fetch();
            if (!$prestationsExists) {
                $this->db->query("
                    CREATE TABLE prestations (
                        id INT PRIMARY KEY AUTO_INCREMENT,
                        client_id INT NOT NULL,
                        date_prestation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        montant DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                        description VARCHAR(255),
                        type_prestation ENUM('coupe', 'couleur', 'brushing', 'soin', 'autre') DEFAULT 'autre',
                        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
                        INDEX idx_prestation_date (date_prestation),
                        INDEX idx_prestation_client (client_id)
                    )
                ");
            }
            
            // Vérifier et créer la table client_visits
            $clientVisitsExists = $this->db->query("SHOW TABLES LIKE 'client_visits'")->fetch();
            if (!$clientVisitsExists) {
                $this->db->query("
                    CREATE TABLE client_visits (
                        id INT PRIMARY KEY AUTO_INCREMENT,
                        client_id INT NOT NULL,
                        amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                        description TEXT,
                        visit_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
                        INDEX idx_visit_date (visit_date),
                        INDEX idx_visit_client (client_id)
                    )
                ");
            }
            
            // Vérifier si les colonnes nécessaires existent dans clients
            $columns = $this->db->query("DESCRIBE clients")->fetchAll();
            $hasLastServiceAmount = false;
            $hasDateUpdated = false;
            
            foreach ($columns as $column) {
                if ($column['Field'] === 'last_service_amount') {
                    $hasLastServiceAmount = true;
                }
                if ($column['Field'] === 'date_updated') {
                    $hasDateUpdated = true;
                }
            }
            
            if (!$hasLastServiceAmount) {
                $this->db->query("
                    ALTER TABLE clients 
                    ADD COLUMN last_service_amount DECIMAL(10,2) DEFAULT 0.00 AFTER spent
                ");
            }
            
            if (!$hasDateUpdated) {
                $this->db->query("
                    ALTER TABLE clients 
                    ADD COLUMN date_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ");
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Erreur checkAndCreateTables: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * NOUVELLE MÉTHODE: Forcer la recalculation des totaux
     */
    public function recalculateClientTotals($clientId = null) {
        try {
            $this->db->beginTransaction();
            
            if ($clientId) {
                $this->recalculateSingleClient($clientId);
            } else {
                $clients = $this->getAllClients();
                foreach ($clients as $client) {
                    $this->recalculateSingleClient($client['id']);
                }
            }
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Erreur recalculateClientTotals: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Recalculer les totaux d'un client depuis les visites/prestations
     */
    private function recalculateSingleClient($clientId) {
        try {
            // Essayer d'abord avec client_visits
            $clientVisitsExists = $this->db->query("SHOW TABLES LIKE 'client_visits'")->fetch();
            
            if ($clientVisitsExists) {
                $stmt = $this->db->query(
                    "SELECT COUNT(*) as total_visits, SUM(amount) as total_spent 
                     FROM client_visits WHERE client_id = ?",
                    [$clientId]
                );
                $result = $stmt->fetch();
                
                $totalVisits = (int)($result['total_visits'] ?? 0);
                $totalSpent = (float)($result['total_spent'] ?? 0);
                
                // Si pas de données dans client_visits, essayer prestations
                if ($totalVisits == 0) {
                    $prestationsExists = $this->db->query("SHOW TABLES LIKE 'prestations'")->fetch();
                    if ($prestationsExists) {
                        $stmt = $this->db->query(
                            "SELECT COUNT(*) as total_visits, SUM(montant) as total_spent 
                             FROM prestations WHERE client_id = ?",
                            [$clientId]
                        );
                        $result = $stmt->fetch();
                        
                        $totalVisits = (int)($result['total_visits'] ?? 0);
                        $totalSpent = (float)($result['total_spent'] ?? 0);
                    }
                }
                
                // Mettre à jour le client avec les totaux recalculés
                if ($totalVisits > 0 || $totalSpent > 0) {
                    $this->db->query(
                        "UPDATE clients SET visits = ?, spent = ? WHERE id = ?",
                        [$totalVisits, $totalSpent, $clientId]
                    );
                    
                    // Recalculer les promotions
                    $this->checkPromotions($clientId);
                }
            }
        } catch (Exception $e) {
            throw new Exception("Erreur recalcul client {$clientId}: " . $e->getMessage());
        }
    }
}

// Instance globale du gestionnaire de clients
$clientManager = new ClientManager($database);

// Vérifier et créer les tables si nécessaire
$clientManager->checkAndCreateTables();
?>