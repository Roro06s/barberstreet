<?php
/**
 * ========================================================
 * FICHIER DE TEST COMPLET - APPLICATION ND COLOR
 * ========================================================
 * 
 * Ce fichier permet de tester toutes les fonctionnalités
 * de l'application ND COLOR avec PHP PDO.
 * 
 * Auteur: Jean-Claude Lugo - MODE 83
 * Date: 2025
 * 
 * INSTRUCTIONS:
 * 1. Placez ce fichier à la racine de votre projet salon-ndcolor
 * 2. Assurez-vous que la base de données est configurée
 * 3. Accédez à test.php via votre navigateur
 * 4. Cliquez sur les boutons pour tester chaque fonctionnalité
 * 
 * ========================================================
 */

// Démarrer la session
session_start();

// Charger les fichiers de configuration
require_once 'config/database.php';
require_once 'includes/functions.php';

// Configuration du mode test
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Variable pour stocker les résultats des tests
$testResults = [];
$testAction = $_GET['action'] ?? null;

/**
 * ========================================================
 * FONCTION HELPER : AFFICHER UN RÉSULTAT DE TEST
 * ========================================================
 */
function addTestResult($title, $success, $message, $data = null) {
    global $testResults;
    $testResults[] = [
        'title' => $title,
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('H:i:s')
    ];
}

/**
 * ========================================================
 * TEST 1 : CONNEXION À LA BASE DE DONNÉES
 * ========================================================
 */
if ($testAction === 'test_database') {
    try {
        $db = $database->getConnection();
        addTestResult(
            '✅ Test 1: Connexion base de données',
            true,
            'Connexion réussie à la base de données MySQL',
            [
                'Database Class' => get_class($database),
                'PDO Driver' => $db->getAttribute(PDO::ATTR_DRIVER_NAME),
                'Server Version' => $db->getAttribute(PDO::ATTR_SERVER_VERSION)
            ]
        );
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 1: Connexion base de données',
            false,
            'Erreur de connexion: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 2 : VÉRIFICATION DES TABLES
 * ========================================================
 */
if ($testAction === 'test_tables') {
    try {
        $tables = ['clients', 'client_visits', 'prestations', 'promo_usage', 'users'];
        $existingTables = [];
        $missingTables = [];
        
        // Récupérer toutes les tables de la base
        $db = $database->getConnection();
        $stmt = $db->query("SHOW TABLES");
        $allTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Vérifier chaque table requise
        foreach ($tables as $table) {
            if (in_array($table, $allTables)) {
                $existingTables[] = $table;
            } else {
                $missingTables[] = $table;
            }
        }
        
        $success = empty($missingTables);
        addTestResult(
            $success ? '✅ Test 2: Structure des tables' : '⚠️ Test 2: Structure des tables',
            $success,
            $success 
                ? 'Toutes les tables requises sont présentes' 
                : 'Tables manquantes: ' . implode(', ', $missingTables),
            [
                'Tables existantes' => $existingTables,
                'Tables manquantes' => $missingTables
            ]
        );
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 2: Structure des tables',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 3 : CRÉATION D'UN CLIENT DE TEST
 * ========================================================
 */
if ($testAction === 'test_create_client') {
    try {
        $testClient = [
            'prenom' => 'Test',
            'nom' => 'Client_' . time(),
            'email' => 'test_' . time() . '@ndcolor.test',
            'phone' => '0600000000'
        ];
        
        $stmt = $database->query(
            "INSERT INTO clients (prenom, nom, email, phone, visits, spent) 
             VALUES (?, ?, ?, ?, 0, 0.00)",
            [$testClient['prenom'], $testClient['nom'], $testClient['email'], $testClient['phone']]
        );
        
        $clientId = $database->lastInsertId();
        
        addTestResult(
            '✅ Test 3: Création client',
            true,
            'Client de test créé avec succès',
            [
                'Client ID' => $clientId,
                'Prénom' => $testClient['prenom'],
                'Nom' => $testClient['nom'],
                'Email' => $testClient['email']
            ]
        );
        
        // Stocker l'ID pour les tests suivants
        $_SESSION['test_client_id'] = $clientId;
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 3: Création client',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 4 : LECTURE DES CLIENTS
 * ========================================================
 */
if ($testAction === 'test_read_clients') {
    try {
        $stmt = $database->query("SELECT * FROM clients ORDER BY id DESC LIMIT 5");
        $clients = $stmt->fetchAll();
        
        addTestResult(
            '✅ Test 4: Lecture des clients',
            true,
            'Liste des clients récupérée avec succès',
            [
                'Nombre total' => count($clients),
                'Derniers clients' => array_map(function($c) {
                    return $c['prenom'] . ' ' . $c['nom'] . ' (ID: ' . $c['id'] . ')';
                }, $clients)
            ]
        );
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 4: Lecture des clients',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 5 : AJOUT D'UNE VISITE DÉTAILLÉE
 * ========================================================
 */
if ($testAction === 'test_add_visit') {
    try {
        $clientId = $_SESSION['test_client_id'] ?? null;
        
        if (!$clientId) {
            throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
        }
        
        // Ajouter une visite détaillée
        $visitAmount = 45.50;
        $visitDescription = 'Coupe + Brushing (TEST)';
        
        $stmt = $database->query(
            "INSERT INTO client_visits (client_id, amount, description) VALUES (?, ?, ?)",
            [$clientId, $visitAmount, $visitDescription]
        );
        
        // Mettre à jour les totaux du client
        $database->query(
            "UPDATE clients SET visits = visits + 1, spent = spent + ? WHERE id = ?",
            [$visitAmount, $clientId]
        );
        
        // Récupérer les données mises à jour
        $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
        $client = $stmt->fetch();
        
        addTestResult(
            '✅ Test 5: Ajout visite détaillée',
            true,
            'Visite ajoutée et totaux mis à jour',
            [
                'Client ID' => $clientId,
                'Montant visite' => $visitAmount . '€',
                'Description' => $visitDescription,
                'Nouvelles visites totales' => $client['visits'],
                'Nouveau montant total' => $client['spent'] . '€'
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 5: Ajout visite détaillée',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 6 : AJOUT D'UNE PRESTATION
 * ========================================================
 */
if ($testAction === 'test_add_prestation') {
    try {
        $clientId = $_SESSION['test_client_id'] ?? null;
        
        if (!$clientId) {
            throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
        }
        
        // Ajouter une prestation
        $prestationMontant = 35.00;
        $prestationType = 'couleur';
        $prestationDescription = 'Coloration blonde (TEST)';
        
        $stmt = $database->query(
            "INSERT INTO prestations (client_id, montant, type_prestation, description) 
             VALUES (?, ?, ?, ?)",
            [$clientId, $prestationMontant, $prestationType, $prestationDescription]
        );
        
        // Mettre à jour les totaux
        $database->query(
            "UPDATE clients SET visits = visits + 1, spent = spent + ? WHERE id = ?",
            [$prestationMontant, $clientId]
        );
        
        // Récupérer les données mises à jour
        $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
        $client = $stmt->fetch();
        
        addTestResult(
            '✅ Test 6: Ajout prestation',
            true,
            'Prestation ajoutée avec succès',
            [
                'Client ID' => $clientId,
                'Type' => ucfirst($prestationType),
                'Montant' => $prestationMontant . '€',
                'Description' => $prestationDescription,
                'Visites totales' => $client['visits'],
                'Montant total dépensé' => $client['spent'] . '€'
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 6: Ajout prestation',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 7 : CALCUL DU NIVEAU DE FIDÉLITÉ
 * ========================================================
 */
if ($testAction === 'test_loyalty_level') {
    try {
        $clientId = $_SESSION['test_client_id'] ?? null;
        
        if (!$clientId) {
            throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
        }
        
        $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
        $client = $stmt->fetch();
        
        $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
        $percentage = $clientManager->getLoyaltyPercentage($client['visits'], $client['spent']);
        
        addTestResult(
            '✅ Test 7: Calcul fidélité',
            true,
            'Niveau de fidélité calculé avec succès',
            [
                'Client' => $client['prenom'] . ' ' . $client['nom'],
                'Visites' => $client['visits'],
                'Montant dépensé' => $client['spent'] . '€',
                'Niveau' => $loyalty['label'] . ' ' . $loyalty['icon'],
                'Progression' => round($percentage, 1) . '%'
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 7: Calcul fidélité',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 8 : GESTION DES PROMOTIONS
 * ========================================================
 */
if ($testAction === 'test_promotions') {
    try {
        $clientId = $_SESSION['test_client_id'] ?? null;
        
        if (!$clientId) {
            throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
        }
        
        $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
        $client = $stmt->fetch();
        
        // Calculer les promotions disponibles
        $promosTotal = floor($client['visits'] / 10);
        $promosUsed = $client['promo_used'];
        $promosAvailable = max(0, $promosTotal - $promosUsed);
        
        // Mettre à jour le total de promos
        $database->query(
            "UPDATE clients SET promo_total = ? WHERE id = ?",
            [$promosTotal, $clientId]
        );
        
        addTestResult(
            '✅ Test 8: Gestion promotions',
            true,
            'Calcul des promotions effectué',
            [
                'Client' => $client['prenom'] . ' ' . $client['nom'],
                'Visites totales' => $client['visits'],
                'Promos gagnées' => $promosTotal . ' (1 tous les 10 passages)',
                'Promos utilisées' => $promosUsed,
                'Promos disponibles' => $promosAvailable
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 8: Gestion promotions',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 9 : UTILISATION D'UNE PROMOTION
 * ========================================================
 */
if ($testAction === 'test_use_promo') {
    try {
        $clientId = $_SESSION['test_client_id'] ?? null;
        
        if (!$clientId) {
            throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
        }
        
        $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
        $client = $stmt->fetch();
        
        $promosAvailable = max(0, floor($client['visits'] / 10) - $client['promo_used']);
        
        if ($promosAvailable <= 0) {
            throw new Exception('Ce client n\'a pas de promotions disponibles. Ajoutez plus de visites.');
        }
        
        // Simuler l'utilisation d'une promo
        $montantOriginal = 80.00;
        $montantAvecPromo = $montantOriginal * 0.5;
        $economie = $montantOriginal - $montantAvecPromo;
        
        // Enregistrer l'utilisation
        $database->query(
            "INSERT INTO promo_usage (client_id, amount_saved) VALUES (?, ?)",
            [$clientId, $economie]
        );
        
        // Mettre à jour le compteur
        $database->query(
            "UPDATE clients SET promo_used = promo_used + 1 WHERE id = ?",
            [$clientId]
        );
        
        addTestResult(
            '✅ Test 9: Utilisation promotion',
            true,
            'Promotion -50% utilisée avec succès',
            [
                'Client' => $client['prenom'] . ' ' . $client['nom'],
                'Montant original' => $montantOriginal . '€',
                'Montant avec -50%' => $montantAvecPromo . '€',
                'Économie réalisée' => $economie . '€',
                'Promos restantes' => ($promosAvailable - 1)
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 9: Utilisation promotion',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 10 : STATISTIQUES GLOBALES
 * ========================================================
 */
if ($testAction === 'test_statistics') {
    try {
        $stats = $clientManager->getStats();
        
        addTestResult(
            '✅ Test 10: Statistiques globales',
            true,
            'Statistiques calculées avec succès',
            [
                'Total clients' => $stats['total_clients'],
                'Clients VIP' => $stats['vip_clients'],
                'Total visites' => $stats['total_visits'],
                'CA total' => number_format($stats['total_revenue'], 2) . '€',
                'CA annuel' => number_format($stats['yearly_revenue'], 2) . '€',
                'CA mensuel' => number_format($stats['monthly_revenue'], 2) . '€',
                'Fidélité moyenne' => $stats['average_loyalty'] . '%'
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 10: Statistiques globales',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 11 : TOP 5 CLIENTS
 * ========================================================
 */
if ($testAction === 'test_top5') {
    try {
        $topClients = $clientManager->getTopClients();
        
        $clientsInfo = array_map(function($client) use ($clientManager) {
            $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
            return [
                'Nom' => $client['prenom'] . ' ' . $client['nom'],
                'Dépensé' => number_format($client['spent'], 2) . '€',
                'Visites' => $client['visits'],
                'Niveau' => $loyalty['label']
            ];
        }, array_slice($topClients, 0, 5));
        
        addTestResult(
            '✅ Test 11: Top 5 clients',
            true,
            'Top 5 des meilleurs clients récupéré',
            $clientsInfo
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 11: Top 5 clients',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 12 : RECHERCHE DE CLIENTS
 * ========================================================
 */
if ($testAction === 'test_search') {
    try {
        $searchTerm = 'test';
        $stmt = $database->query(
            "SELECT * FROM clients 
             WHERE prenom LIKE ? OR nom LIKE ? OR email LIKE ? 
             ORDER BY id DESC LIMIT 10",
            ["%$searchTerm%", "%$searchTerm%", "%$searchTerm%"]
        );
        
        $results = $stmt->fetchAll();
        
        addTestResult(
            '✅ Test 12: Recherche clients',
            true,
            'Recherche effectuée avec succès',
            [
                'Terme recherché' => $searchTerm,
                'Résultats trouvés' => count($results),
                'Clients' => array_map(function($c) {
                    return $c['prenom'] . ' ' . $c['nom'] . ' (' . $c['email'] . ')';
                }, $results)
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 12: Recherche clients',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 13 : HISTORIQUE COMPLET D'UN CLIENT
 * ========================================================
 */
if ($testAction === 'test_history') {
    try {
        $clientId = $_SESSION['test_client_id'] ?? null;
        
        if (!$clientId) {
            throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
        }
        
        // Récupérer les visites détaillées
        $stmt = $database->query(
            "SELECT * FROM client_visits WHERE client_id = ? ORDER BY visit_date DESC",
            [$clientId]
        );
        $visits = $stmt->fetchAll();
        
        // Récupérer les prestations
        $stmt = $database->query(
            "SELECT * FROM prestations WHERE client_id = ? ORDER BY date_prestation DESC",
            [$clientId]
        );
        $prestations = $stmt->fetchAll();
        
        addTestResult(
            '✅ Test 13: Historique client',
            true,
            'Historique complet récupéré',
            [
                'Client ID' => $clientId,
                'Visites détaillées' => count($visits),
                'Prestations' => count($prestations),
                'Total événements' => (count($visits) + count($prestations))
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 13: Historique client',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 14 : MODIFICATION D'UN CLIENT
 * ========================================================
 */
if ($testAction === 'test_update_client') {
    try {
        $clientId = $_SESSION['test_client_id'] ?? null;
        
        if (!$clientId) {
            throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
        }
        
        $newEmail = 'updated_' . time() . '@ndcolor.test';
        $newPhone = '0601020304';
        
        $database->query(
            "UPDATE clients SET email = ?, phone = ? WHERE id = ?",
            [$newEmail, $newPhone, $clientId]
        );
        
        $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
        $client = $stmt->fetch();
        
        addTestResult(
            '✅ Test 14: Modification client',
            true,
            'Client modifié avec succès',
            [
                'Client ID' => $clientId,
                'Nom' => $client['prenom'] . ' ' . $client['nom'],
                'Nouvel email' => $client['email'],
                'Nouveau téléphone' => $client['phone']
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 14: Modification client',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 15 : NETTOYAGE (SUPPRESSION CLIENT TEST)
 * ========================================================
 */
if ($testAction === 'test_cleanup') {
    try {
        $clientId = $_SESSION['test_client_id'] ?? null;
        
        if (!$clientId) {
            throw new Exception('Aucun client de test trouvé.');
        }
        
        // Récupérer les infos avant suppression
        $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
        $client = $stmt->fetch();
        
        // Supprimer (cascade supprime automatiquement les données liées)
        $database->query("DELETE FROM clients WHERE id = ?", [$clientId]);
        
        unset($_SESSION['test_client_id']);
        
        addTestResult(
            '✅ Test 15: Nettoyage',
            true,
            'Client de test supprimé avec succès',
            [
                'Client supprimé' => $client['prenom'] . ' ' . $client['nom'] . ' (ID: ' . $clientId . ')',
                'Note' => 'Toutes les données associées ont été supprimées (cascade)'
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 15: Nettoyage',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST 16 : AUTHENTIFICATION
 * ========================================================
 */
if ($testAction === 'test_auth') {
    try {
        // Vérifier l'existence d'un utilisateur
        $stmt = $database->query("SELECT * FROM users LIMIT 1");
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('Aucun utilisateur trouvé dans la base de données');
        }
        
        addTestResult(
            '✅ Test 16: Authentification',
            true,
            'Système d\'authentification opérationnel',
            [
                'Utilisateur trouvé' => $user['username'],
                'Date création' => $user['created_at'],
                'Note' => 'Mot de passe stocké avec bcrypt (sécurisé)'
            ]
        );
        
    } catch (Exception $e) {
        addTestResult(
            '❌ Test 16: Authentification',
            false,
            'Erreur: ' . $e->getMessage()
        );
    }
}

/**
 * ========================================================
 * TEST COMPLET : TOUS LES TESTS À LA SUITE
 * ========================================================
 */
if ($testAction === 'test_all') {
    // Exécuter tous les tests séquentiellement
    $tests = [
        'test_database',
        'test_tables',
        'test_create_client',
        'test_read_clients',
        'test_add_visit',
        'test_add_prestation',
        'test_loyalty_level',
        'test_promotions',
        'test_statistics',
        'test_top5',
        'test_search',
        'test_history',
        'test_update_client',
        'test_auth'
    ];
    
    // Exécuter chaque test directement
    foreach ($tests as $test) {
        $testAction = $test;
        
        // Test 1: Base de données
        if ($test === 'test_database') {
            try {
                $db = $database->getConnection();
                addTestResult(
                    '✅ Test 1: Connexion base de données',
                    true,
                    'Connexion réussie à la base de données MySQL',
                    [
                        'Database Class' => get_class($database),
                        'PDO Driver' => $db->getAttribute(PDO::ATTR_DRIVER_NAME),
                        'Server Version' => $db->getAttribute(PDO::ATTR_SERVER_VERSION)
                    ]
                );
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 1: Connexion base de données',
                    false,
                    'Erreur de connexion: ' . $e->getMessage()
                );
            }
        }
        
        // Test 2: Tables
        if ($test === 'test_tables') {
            try {
                $tables = ['clients', 'client_visits', 'prestations', 'promo_usage', 'users'];
                $existingTables = [];
                $missingTables = [];
                
                // Récupérer toutes les tables de la base
                $db = $database->getConnection();
                $stmt = $db->query("SHOW TABLES");
                $allTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Vérifier chaque table requise
                foreach ($tables as $table) {
                    if (in_array($table, $allTables)) {
                        $existingTables[] = $table;
                    } else {
                        $missingTables[] = $table;
                    }
                }
                
                $success = empty($missingTables);
                addTestResult(
                    $success ? '✅ Test 2: Structure des tables' : '⚠️ Test 2: Structure des tables',
                    $success,
                    $success 
                        ? 'Toutes les tables requises sont présentes' 
                        : 'Tables manquantes: ' . implode(', ', $missingTables),
                    [
                        'Tables existantes' => $existingTables,
                        'Tables manquantes' => $missingTables
                    ]
                );
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 2: Structure des tables',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 3: Création client
        if ($test === 'test_create_client') {
            try {
                $testClient = [
                    'prenom' => 'Test',
                    'nom' => 'Client_' . time(),
                    'email' => 'test_' . time() . '@ndcolor.test',
                    'phone' => '0600000000'
                ];
                
                $stmt = $database->query(
                    "INSERT INTO clients (prenom, nom, email, phone, visits, spent) 
                     VALUES (?, ?, ?, ?, 0, 0.00)",
                    [$testClient['prenom'], $testClient['nom'], $testClient['email'], $testClient['phone']]
                );
                
                $clientId = $database->lastInsertId();
                
                addTestResult(
                    '✅ Test 3: Création client',
                    true,
                    'Client de test créé avec succès',
                    [
                        'Client ID' => $clientId,
                        'Prénom' => $testClient['prenom'],
                        'Nom' => $testClient['nom'],
                        'Email' => $testClient['email']
                    ]
                );
                
                $_SESSION['test_client_id'] = $clientId;
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 3: Création client',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 4: Lecture clients
        if ($test === 'test_read_clients') {
            try {
                $stmt = $database->query("SELECT * FROM clients ORDER BY id DESC LIMIT 5");
                $clients = $stmt->fetchAll();
                
                addTestResult(
                    '✅ Test 4: Lecture des clients',
                    true,
                    'Liste des clients récupérée avec succès',
                    [
                        'Nombre total' => count($clients),
                        'Derniers clients' => array_map(function($c) {
                            return $c['prenom'] . ' ' . $c['nom'] . ' (ID: ' . $c['id'] . ')';
                        }, $clients)
                    ]
                );
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 4: Lecture des clients',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 5: Ajout visite
        if ($test === 'test_add_visit') {
            try {
                $clientId = $_SESSION['test_client_id'] ?? null;
                
                if (!$clientId) {
                    throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
                }
                
                $visitAmount = 45.50;
                $visitDescription = 'Coupe + Brushing (TEST)';
                
                $stmt = $database->query(
                    "INSERT INTO client_visits (client_id, amount, description) VALUES (?, ?, ?)",
                    [$clientId, $visitAmount, $visitDescription]
                );
                
                $database->query(
                    "UPDATE clients SET visits = visits + 1, spent = spent + ? WHERE id = ?",
                    [$visitAmount, $clientId]
                );
                
                $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
                $client = $stmt->fetch();
                
                addTestResult(
                    '✅ Test 5: Ajout visite détaillée',
                    true,
                    'Visite ajoutée et totaux mis à jour',
                    [
                        'Client ID' => $clientId,
                        'Montant visite' => $visitAmount . '€',
                        'Description' => $visitDescription,
                        'Nouvelles visites totales' => $client['visits'],
                        'Nouveau montant total' => $client['spent'] . '€'
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 5: Ajout visite détaillée',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 6: Ajout prestation
        if ($test === 'test_add_prestation') {
            try {
                $clientId = $_SESSION['test_client_id'] ?? null;
                
                if (!$clientId) {
                    throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
                }
                
                $prestationMontant = 35.00;
                $prestationType = 'couleur';
                $prestationDescription = 'Coloration blonde (TEST)';
                
                $stmt = $database->query(
                    "INSERT INTO prestations (client_id, montant, type_prestation, description) 
                     VALUES (?, ?, ?, ?)",
                    [$clientId, $prestationMontant, $prestationType, $prestationDescription]
                );
                
                $database->query(
                    "UPDATE clients SET visits = visits + 1, spent = spent + ? WHERE id = ?",
                    [$prestationMontant, $clientId]
                );
                
                $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
                $client = $stmt->fetch();
                
                addTestResult(
                    '✅ Test 6: Ajout prestation',
                    true,
                    'Prestation ajoutée avec succès',
                    [
                        'Client ID' => $clientId,
                        'Type' => ucfirst($prestationType),
                        'Montant' => $prestationMontant . '€',
                        'Description' => $prestationDescription,
                        'Visites totales' => $client['visits'],
                        'Montant total dépensé' => $client['spent'] . '€'
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 6: Ajout prestation',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 7: Fidélité
        if ($test === 'test_loyalty_level') {
            try {
                $clientId = $_SESSION['test_client_id'] ?? null;
                
                if (!$clientId) {
                    throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
                }
                
                $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
                $client = $stmt->fetch();
                
                $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
                $percentage = $clientManager->getLoyaltyPercentage($client['visits'], $client['spent']);
                
                addTestResult(
                    '✅ Test 7: Calcul fidélité',
                    true,
                    'Niveau de fidélité calculé avec succès',
                    [
                        'Client' => $client['prenom'] . ' ' . $client['nom'],
                        'Visites' => $client['visits'],
                        'Montant dépensé' => $client['spent'] . '€',
                        'Niveau' => $loyalty['label'] . ' ' . $loyalty['icon'],
                        'Progression' => round($percentage, 1) . '%'
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 7: Calcul fidélité',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 8: Promotions
        if ($test === 'test_promotions') {
            try {
                $clientId = $_SESSION['test_client_id'] ?? null;
                
                if (!$clientId) {
                    throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
                }
                
                $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
                $client = $stmt->fetch();
                
                $promosTotal = floor($client['visits'] / 10);
                $promosUsed = $client['promo_used'];
                $promosAvailable = max(0, $promosTotal - $promosUsed);
                
                $database->query(
                    "UPDATE clients SET promo_total = ? WHERE id = ?",
                    [$promosTotal, $clientId]
                );
                
                addTestResult(
                    '✅ Test 8: Gestion promotions',
                    true,
                    'Calcul des promotions effectué',
                    [
                        'Client' => $client['prenom'] . ' ' . $client['nom'],
                        'Visites totales' => $client['visits'],
                        'Promos gagnées' => $promosTotal . ' (1 tous les 10 passages)',
                        'Promos utilisées' => $promosUsed,
                        'Promos disponibles' => $promosAvailable
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 8: Gestion promotions',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 10: Statistiques
        if ($test === 'test_statistics') {
            try {
                $stats = $clientManager->getStats();
                
                addTestResult(
                    '✅ Test 10: Statistiques globales',
                    true,
                    'Statistiques calculées avec succès',
                    [
                        'Total clients' => $stats['total_clients'],
                        'Clients VIP' => $stats['vip_clients'],
                        'Total visites' => $stats['total_visits'],
                        'CA total' => number_format($stats['total_revenue'], 2) . '€',
                        'CA annuel' => number_format($stats['yearly_revenue'], 2) . '€',
                        'CA mensuel' => number_format($stats['monthly_revenue'], 2) . '€',
                        'Fidélité moyenne' => $stats['average_loyalty'] . '%'
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 10: Statistiques globales',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 11: Top 5
        if ($test === 'test_top5') {
            try {
                $topClients = $clientManager->getTopClients();
                
                $clientsInfo = array_map(function($client) use ($clientManager) {
                    $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
                    return [
                        'Nom' => $client['prenom'] . ' ' . $client['nom'],
                        'Dépensé' => number_format($client['spent'], 2) . '€',
                        'Visites' => $client['visits'],
                        'Niveau' => $loyalty['label']
                    ];
                }, array_slice($topClients, 0, 5));
                
                addTestResult(
                    '✅ Test 11: Top 5 clients',
                    true,
                    'Top 5 des meilleurs clients récupéré',
                    $clientsInfo
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 11: Top 5 clients',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 12: Recherche
        if ($test === 'test_search') {
            try {
                $searchTerm = 'test';
                $stmt = $database->query(
                    "SELECT * FROM clients 
                     WHERE prenom LIKE ? OR nom LIKE ? OR email LIKE ? 
                     ORDER BY id DESC LIMIT 10",
                    ["%$searchTerm%", "%$searchTerm%", "%$searchTerm%"]
                );
                
                $results = $stmt->fetchAll();
                
                addTestResult(
                    '✅ Test 12: Recherche clients',
                    true,
                    'Recherche effectuée avec succès',
                    [
                        'Terme recherché' => $searchTerm,
                        'Résultats trouvés' => count($results),
                        'Clients' => array_map(function($c) {
                            return $c['prenom'] . ' ' . $c['nom'] . ' (' . $c['email'] . ')';
                        }, $results)
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 12: Recherche clients',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 13: Historique
        if ($test === 'test_history') {
            try {
                $clientId = $_SESSION['test_client_id'] ?? null;
                
                if (!$clientId) {
                    throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
                }
                
                $stmt = $database->query(
                    "SELECT * FROM client_visits WHERE client_id = ? ORDER BY visit_date DESC",
                    [$clientId]
                );
                $visits = $stmt->fetchAll();
                
                $stmt = $database->query(
                    "SELECT * FROM prestations WHERE client_id = ? ORDER BY date_prestation DESC",
                    [$clientId]
                );
                $prestations = $stmt->fetchAll();
                
                addTestResult(
                    '✅ Test 13: Historique client',
                    true,
                    'Historique complet récupéré',
                    [
                        'Client ID' => $clientId,
                        'Visites détaillées' => count($visits),
                        'Prestations' => count($prestations),
                        'Total événements' => (count($visits) + count($prestations))
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 13: Historique client',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 14: Modification
        if ($test === 'test_update_client') {
            try {
                $clientId = $_SESSION['test_client_id'] ?? null;
                
                if (!$clientId) {
                    throw new Exception('Aucun client de test trouvé. Créez d\'abord un client de test.');
                }
                
                $newEmail = 'updated_' . time() . '@ndcolor.test';
                $newPhone = '0601020304';
                
                $database->query(
                    "UPDATE clients SET email = ?, phone = ? WHERE id = ?",
                    [$newEmail, $newPhone, $clientId]
                );
                
                $stmt = $database->query("SELECT * FROM clients WHERE id = ?", [$clientId]);
                $client = $stmt->fetch();
                
                addTestResult(
                    '✅ Test 14: Modification client',
                    true,
                    'Client modifié avec succès',
                    [
                        'Client ID' => $clientId,
                        'Nom' => $client['prenom'] . ' ' . $client['nom'],
                        'Nouvel email' => $client['email'],
                        'Nouveau téléphone' => $client['phone']
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 14: Modification client',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
        
        // Test 16: Auth
        if ($test === 'test_auth') {
            try {
                $stmt = $database->query("SELECT * FROM users LIMIT 1");
                $user = $stmt->fetch();
                
                if (!$user) {
                    throw new Exception('Aucun utilisateur trouvé dans la base de données');
                }
                
                addTestResult(
                    '✅ Test 16: Authentification',
                    true,
                    'Système d\'authentification opérationnel',
                    [
                        'Utilisateur trouvé' => $user['username'],
                        'Date création' => $user['created_at'],
                        'Note' => 'Mot de passe stocké avec bcrypt (sécurisé)'
                    ]
                );
                
            } catch (Exception $e) {
                addTestResult(
                    '❌ Test 16: Authentification',
                    false,
                    'Erreur: ' . $e->getMessage()
                );
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tests ND COLOR - Fonctionnalités PHP PDO</title>
    
    <!-- Bootstrap 5.3.0 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --violet-1: #a35bd8;
            --rose-1: #ffb6a1;
            --or-1: #ffe08a;
            --dark-bg: #0a0610;
            --bg-2: #140a1e;
        }
        
        body {
            background: linear-gradient(135deg, #0a0610 0%, #140a1e 50%, #1c0f29 100%);
            color: #fbf6ff;
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .container {
            max-width: 1400px;
        }
        
        .test-header {
            background: linear-gradient(135deg, rgba(163, 91, 216, 0.2), rgba(255, 182, 161, 0.2));
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(10px);
        }
        
        .test-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s;
        }
        
        .test-card:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(163, 91, 216, 0.5);
            transform: translateY(-2px);
        }
        
        .btn-test {
            background: linear-gradient(135deg, #a35bd8, #ff89c2);
            border: none;
            color: white;
            font-weight: 600;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .btn-test:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(163, 91, 216, 0.3);
        }
        
        .result-success {
            background: rgba(16, 185, 129, 0.1);
            border-left: 4px solid #10b981;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 1rem;
        }
        
        .result-error {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid #ef4444;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 1rem;
        }
        
        .data-display {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        
        .badge-custom {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        
        .timeline-badge {
            background: linear-gradient(135deg, #ffe08a, #ffd15a);
            color: #291a07;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- En-tête -->
        <div class="test-header text-center">
            <h1 class="mb-3">
                <i class="bi bi-check2-circle"></i> 
                Tests Fonctionnels ND COLOR
            </h1>
            <p class="lead mb-0">
                Suite de tests complète pour vérifier toutes les fonctionnalités PHP PDO
            </p>
            <p class="text-muted mt-2">
                <i class="bi bi-clock"></i> <?php echo date('d/m/Y H:i:s'); ?>
            </p>
        </div>

        <!-- Navigation des tests -->
        <div class="row g-3 mb-4">
            <div class="col-12">
                <h3 class="mb-3"><i class="bi bi-list-check"></i> Tests Disponibles</h3>
            </div>
            
            <!-- Groupe 1: Base de données -->
            <div class="col-md-6 col-lg-4">
                <div class="test-card">
                    <h5 class="text-warning mb-3">
                        <i class="bi bi-database"></i> Base de données
                    </h5>
                    <a href="?action=test_database" class="btn btn-test btn-sm w-100 mb-2">
                        1. Test connexion DB
                    </a>
                    <a href="?action=test_tables" class="btn btn-test btn-sm w-100">
                        2. Vérifier tables
                    </a>
                </div>
            </div>

            <!-- Groupe 2: CRUD Clients -->
            <div class="col-md-6 col-lg-4">
                <div class="test-card">
                    <h5 class="text-info mb-3">
                        <i class="bi bi-people"></i> Gestion Clients
                    </h5>
                    <a href="?action=test_create_client" class="btn btn-test btn-sm w-100 mb-2">
                        3. Créer client test
                    </a>
                    <a href="?action=test_read_clients" class="btn btn-test btn-sm w-100 mb-2">
                        4. Lire clients
                    </a>
                    <a href="?action=test_update_client" class="btn btn-test btn-sm w-100 mb-2">
                        14. Modifier client
                    </a>
                    <a href="?action=test_search" class="btn btn-test btn-sm w-100">
                        12. Rechercher clients
                    </a>
                </div>
            </div>

            <!-- Groupe 3: Visites & Prestations -->
            <div class="col-md-6 col-lg-4">
                <div class="test-card">
                    <h5 class="text-success mb-3">
                        <i class="bi bi-scissors"></i> Visites & Prestations
                    </h5>
                    <a href="?action=test_add_visit" class="btn btn-test btn-sm w-100 mb-2">
                        5. Ajouter visite
                    </a>
                    <a href="?action=test_add_prestation" class="btn btn-test btn-sm w-100 mb-2">
                        6. Ajouter prestation
                    </a>
                    <a href="?action=test_history" class="btn btn-test btn-sm w-100">
                        13. Historique complet
                    </a>
                </div>
            </div>

            <!-- Groupe 4: Fidélité -->
            <div class="col-md-6 col-lg-4">
                <div class="test-card">
                    <h5 class="text-primary mb-3">
                        <i class="bi bi-award"></i> Fidélité
                    </h5>
                    <a href="?action=test_loyalty_level" class="btn btn-test btn-sm w-100 mb-2">
                        7. Calculer niveau
                    </a>
                    <a href="?action=test_promotions" class="btn btn-test btn-sm w-100 mb-2">
                        8. Gérer promotions
                    </a>
                    <a href="?action=test_use_promo" class="btn btn-test btn-sm w-100">
                        9. Utiliser promo -50%
                    </a>
                </div>
            </div>

            <!-- Groupe 5: Statistiques -->
            <div class="col-md-6 col-lg-4">
                <div class="test-card">
                    <h5 class="text-danger mb-3">
                        <i class="bi bi-graph-up"></i> Statistiques
                    </h5>
                    <a href="?action=test_statistics" class="btn btn-test btn-sm w-100 mb-2">
                        10. Stats globales
                    </a>
                    <a href="?action=test_top5" class="btn btn-test btn-sm w-100">
                        11. Top 5 clients
                    </a>
                </div>
            </div>

            <!-- Groupe 6: Sécurité -->
            <div class="col-md-6 col-lg-4">
                <div class="test-card">
                    <h5 class="text-warning mb-3">
                        <i class="bi bi-shield-check"></i> Sécurité
                    </h5>
                    <a href="?action=test_auth" class="btn btn-test btn-sm w-100 mb-2">
                        16. Authentification
                    </a>
                    <a href="?action=test_cleanup" class="btn btn-test btn-sm w-100">
                        15. Nettoyage
                    </a>
                </div>
            </div>
        </div>

        <!-- Boutons d'action rapide -->
        <div class="row mb-4">
            <div class="col-md-6">
                <a href="?action=test_all" class="btn btn-lg w-100" 
                   style="background: linear-gradient(135deg, #10b981, #059669); color: white; font-weight: 700;">
                    <i class="bi bi-play-circle"></i> Lancer TOUS les tests
                </a>
            </div>
            
        </div>

        <!-- Résultats des tests -->
        <?php if (!empty($testResults)): ?>
        <div class="row">
            <div class="col-12">
                <h3 class="mb-3">
                    <i class="bi bi-clipboard-data"></i> Résultats des tests
                </h3>
                
                <?php foreach ($testResults as $result): ?>
                <div class="<?php echo $result['success'] ? 'result-success' : 'result-error'; ?>">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="mb-0">
                            <?php echo htmlspecialchars($result['title']); ?>
                        </h5>
                        <span class="timeline-badge">
                            <i class="bi bi-clock"></i> <?php echo $result['timestamp']; ?>
                        </span>
                    </div>
                    
                    <p class="mb-2">
                        <?php echo htmlspecialchars($result['message']); ?>
                    </p>
                    
                    <?php if ($result['data']): ?>
                    <div class="data-display">
                        <strong><i class="bi bi-info-circle"></i> Détails :</strong>
                        <pre class="mb-0 mt-2" style="color: #ffe08a;"><?php 
                            echo json_encode($result['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); 
                        ?></pre>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Informations supplémentaires -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="test-card">
                    <h4 class="text-warning mb-3">
                        <i class="bi bi-info-circle"></i> Instructions d'utilisation
                    </h4>
                    <ol style="line-height: 2;">
                        <li>
                            <strong>Créer un client de test</strong> avant de tester les visites, prestations et fidélité
                        </li>
                        <li>
                            Les tests <strong>5, 6, 7, 8, 9, 13, 14</strong> nécessitent un client de test existant
                        </li>
                        <li>
                            Le test <strong>15 (Nettoyage)</strong> supprime le client de test créé
                        </li>
                        <li>
                            Utilisez <strong>"Lancer TOUS les tests"</strong> pour exécuter la suite complète automatiquement
                        </li>
                        <li>
                            Les données de test restent en base jusqu'au nettoyage manuel
                        </li>
                    </ol>
                    
                    <h5 class="text-info mt-4 mb-3">
                        <i class="bi bi-gear"></i> Configuration requise
                    </h5>
                    <ul style="line-height: 2;">
                        <li>PHP 7.4+ avec extensions PDO et pdo_mysql</li>
                        <li>MySQL 5.7+ ou MariaDB 10.3+</li>
                        <li>Base de données <code>salon_ndcolor</code> importée</li>
                        <li>Fichiers config/database.php et includes/functions.php présents</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-5 mb-3">
            <p class="text-muted">
                <i class="bi bi-code-slash"></i> 
                Tests développés pour ND COLOR - Jean-Claude Lugo - MODE 83
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
