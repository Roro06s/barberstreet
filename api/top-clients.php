<?php
/**
 * API Top 5 clients fidèles - MD COLOR
 * Récupération des meilleurs clients par dépenses et visites
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérification de l'authentification
checkApiAuth();
setApiHeaders();

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGetTopClients();
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage()
    ]);
}

/**
 * GET - Récupérer le top 5 des clients
 */
function handleGetTopClients() {
    global $clientManager;
    
    $action = $_GET['action'] ?? 'top5';
    
    switch ($action) {
        case 'top5':
            getTop5Clients();
            break;
            
        case 'top10':
            getTop10Clients();
            break;
            
        case 'by_visits':
            getTopClientsByVisits();
            break;
            
        case 'by_loyalty':
            getTopClientsByLoyalty();
            break;
            
        case 'vip_only':
            getVipClients();
            break;
            
        case 'stats':
            getTopClientsStats();
            break;
            
        default:
            getTop5Clients();
    }
}

/**
 * Top 5 clients par montant dépensé
 */
function getTop5Clients() {
    global $clientManager;
    
    try {
        $topClients = $clientManager->getTopClients();
        
        // Enrichir les données avec des calculs supplémentaires
        $enrichedClients = array_map(function($client) use ($clientManager) {
            $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
            $percentage = $clientManager->getLoyaltyPercentage($client['visits'], $client['spent']);
            $promosDispo = max(0, (+$client['promo_total'] || 0) - (+$client['promo_used'] || 0));
            
            return [
                'id' => $client['id'],
                'prenom' => $client['prenom'],
                'nom' => $client['nom'],
                'email' => $client['email'],
                'phone' => $client['phone'],
                'visits' => (int)$client['visits'],
                'spent' => (float)$client['spent'],
                'promo_total' => (int)$client['promo_total'],
                'promo_used' => (int)$client['promo_used'],
                'promo_available' => $promosDispo,
                'date_created' => $client['date_created'],
                'loyalty_level' => $loyalty['level'],
                'loyalty_label' => $loyalty['label'],
                'loyalty_icon' => $loyalty['icon'],
                'loyalty_percentage' => round($percentage, 1),
                'average_spending_per_visit' => $client['visits'] > 0 ? round($client['spent'] / $client['visits'], 2) : 0,
                'is_vip' => $loyalty['level'] !== 'standard'
            ];
        }, $topClients);
        
        echo json_encode([
            'success' => true,
            'clients' => $enrichedClients,
            'total_count' => count($enrichedClients)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération du top 5',
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * Top 10 clients par montant dépensé
 */
function getTop10Clients() {
    global $database;
    
    try {
        $stmt = $database->query(
            "SELECT * FROM clients 
             ORDER BY spent DESC, visits DESC 
             LIMIT 10"
        );
        $clients = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'clients' => $clients,
            'total_count' => count($clients)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération du top 10'
        ]);
    }
}

/**
 * Top clients par nombre de visites
 */
function getTopClientsByVisits() {
    global $database;
    
    try {
        $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 5;
        
        $stmt = $database->query(
            "SELECT * FROM clients 
             ORDER BY visits DESC, spent DESC 
             LIMIT ?",
            [$limit]
        );
        $clients = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'clients' => $clients,
            'total_count' => count($clients),
            'criteria' => 'visits'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération des clients par visites'
        ]);
    }
}

/**
 * Top clients par niveau de fidélité
 */
function getTopClientsByLoyalty() {
    global $clientManager;
    
    try {
        $allClients = $clientManager->getAllClients();
        
        // Calculer le niveau de fidélité pour chaque client
        $clientsWithLoyalty = array_map(function($client) use ($clientManager) {
            $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
            $percentage = $clientManager->getLoyaltyPercentage($client['visits'], $client['spent']);
            
            $client['loyalty_level'] = $loyalty['level'];
            $client['loyalty_percentage'] = $percentage;
            
            // Score de fidélité pour le tri
            $scores = ['gold' => 4, 'silver' => 3, 'bronze' => 2, 'standard' => 1];
            $client['loyalty_score'] = $scores[$loyalty['level']];
            
            return $client;
        }, $allClients);
        
        // Trier par score de fidélité puis par pourcentage
        usort($clientsWithLoyalty, function($a, $b) {
            if ($a['loyalty_score'] === $b['loyalty_score']) {
                return $b['loyalty_percentage'] <=> $a['loyalty_percentage'];
            }
            return $b['loyalty_score'] <=> $a['loyalty_score'];
        });
        
        $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;
        $topClients = array_slice($clientsWithLoyalty, 0, $limit);
        
        echo json_encode([
            'success' => true,
            'clients' => $topClients,
            'total_count' => count($topClients),
            'criteria' => 'loyalty'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération des clients par fidélité'
        ]);
    }
}

/**
 * Clients VIP uniquement (Bronze, Argent, Or)
 */
function getVipClients() {
    global $clientManager, $database;
    
    try {
        $allClients = $clientManager->getAllClients();
        
        // Filtrer les clients VIP
        $vipClients = array_filter($allClients, function($client) use ($clientManager) {
            $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
            return $loyalty['level'] !== 'standard';
        });
        
        // Trier par montant dépensé
        usort($vipClients, function($a, $b) {
            if ($a['spent'] === $b['spent']) {
                return $b['visits'] <=> $a['visits'];
            }
            return $b['spent'] <=> $a['spent'];
        });
        
        // Enrichir avec les informations de fidélité
        $enrichedVipClients = array_map(function($client) use ($clientManager) {
            $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
            $client['loyalty_level'] = $loyalty['level'];
            $client['loyalty_label'] = $loyalty['label'];
            $client['loyalty_icon'] = $loyalty['icon'];
            return $client;
        }, $vipClients);
        
        echo json_encode([
            'success' => true,
            'clients' => array_values($enrichedVipClients),
            'total_count' => count($enrichedVipClients),
            'criteria' => 'vip_only'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération des clients VIP'
        ]);
    }
}

/**
 * Statistiques des top clients
 */
function getTopClientsStats() {
    global $clientManager, $database;
    
    try {
        $topClients = $clientManager->getTopClients();
        
        if (empty($topClients)) {
            echo json_encode([
                'success' => true,
                'stats' => [
                    'total_top_clients' => 0,
                    'total_spent_top5' => 0,
                    'total_visits_top5' => 0,
                    'average_spent_top5' => 0,
                    'average_visits_top5' => 0,
                    'percentage_of_total_revenue' => 0
                ]
            ]);
            return;
        }
        
        // Calculer les stats du top 5
        $totalSpentTop5 = array_sum(array_column($topClients, 'spent'));
        $totalVisitsTop5 = array_sum(array_column($topClients, 'visits'));
        $averageSpentTop5 = $totalSpentTop5 / count($topClients);
        $averageVisitsTop5 = $totalVisitsTop5 / count($topClients);
        
        // Calculer le pourcentage du CA total
        $allStats = $clientManager->getStats();
        $totalRevenue = $allStats['total_revenue'];
        $percentageOfTotalRevenue = $totalRevenue > 0 ? 
            round(($totalSpentTop5 / $totalRevenue) * 100, 1) : 0;
        
        // Analyser la répartition par niveau de fidélité
        $loyaltyDistribution = [];
        foreach ($topClients as $client) {
            $loyalty = $clientManager->getLoyaltyLevel($client['visits'], $client['spent']);
            $level = $loyalty['level'];
            
            if (!isset($loyaltyDistribution[$level])) {
                $loyaltyDistribution[$level] = [
                    'count' => 0,
                    'label' => $loyalty['label'],
                    'icon' => $loyalty['icon']
                ];
            }
            $loyaltyDistribution[$level]['count']++;
        }
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_top_clients' => count($topClients),
                'total_spent_top5' => round($totalSpentTop5, 2),
                'total_visits_top5' => $totalVisitsTop5,
                'average_spent_top5' => round($averageSpentTop5, 2),
                'average_visits_top5' => round($averageVisitsTop5, 1),
                'percentage_of_total_revenue' => $percentageOfTotalRevenue,
                'loyalty_distribution' => $loyaltyDistribution,
                'most_valuable_client' => $topClients[0] ?? null
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors du calcul des statistiques'
        ]);
    }
}
?>