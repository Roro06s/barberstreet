<?php
/**
 * API REST pour la gestion des clients - MD COLOR
 * Routes : GET, POST, PUT, DELETE
 * Version corrigée avec gestion des prestations et client_visits
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérification de l'authentification
checkApiAuth();
setApiHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($method) {
        case 'GET':
            handleGet();
            break;
        case 'POST':
            handlePost($input);
            break;
        case 'PUT':
            handlePut($input);
            break;
        case 'DELETE':
            handleDelete($input);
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
 * GET - Récupérer les clients ou rechercher
 */
function handleGet() {
    global $clientManager;
    
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            $clients = $clientManager->getAllClients();
            echo json_encode([
                'success' => true,
                'clients' => $clients
            ]);
            break;
            
        case 'search':
            $query = $_GET['q'] ?? '';
            if (empty(trim($query))) {
                echo json_encode([
                    'success' => true,
                    'clients' => []
                ]);
                return;
            }
            
            $results = $clientManager->searchClients($query);
            echo json_encode([
                'success' => true,
                'clients' => $results
            ]);
            break;
            
        case 'stats':
            $stats = $clientManager->getStats();
            echo json_encode([
                'success' => true,
                'stats' => $stats
            ]);
            break;
            
        case 'top':
            $topClients = $clientManager->getTopClients();
            echo json_encode([
                'success' => true,
                'clients' => $topClients
            ]);
            break;
            
        case 'client_details':
            $clientId = (int)($_GET['id'] ?? 0);
            if ($clientId <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID client invalide'
                ]);
                return;
            }
            
            $clientStats = $clientManager->getClientStats($clientId);
            if ($clientStats) {
                echo json_encode([
                    'success' => true,
                    'client_stats' => $clientStats
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Client non trouvé'
                ]);
            }
            break;
            
        case 'prestations':
            $clientId = (int)($_GET['client_id'] ?? 0);
            if ($clientId <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID client invalide'
                ]);
                return;
            }
            
            $prestations = $clientManager->getClientPrestations($clientId);
            echo json_encode([
                'success' => true,
                'prestations' => $prestations
            ]);
            break;
            
        case 'client_visits':
            $clientId = (int)($_GET['client_id'] ?? 0);
            if ($clientId <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID client invalide'
                ]);
                return;
            }
            
            $visits = $clientManager->getClientVisitsHistory($clientId);
            echo json_encode([
                'success' => true,
                'visits' => $visits
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Action non reconnue'
            ]);
    }
}

/**
 * POST - Ajouter un client ou action spécifique
 */
function handlePost($input) {
    global $clientManager;
    
    $action = $input['action'] ?? 'add';
    
    switch ($action) {
        case 'add':
            // Validation des données
            if (empty(trim($input['prenom'])) || empty(trim($input['nom']))) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Merci de renseigner au minimum le prénom et le nom.'
                ]);
                return;
            }
            
            $result = $clientManager->addClient($input);
            
            // Vérifier les promotions initiales
            if ($result['success']) {
                $promoInfo = $clientManager->checkPromotions($result['client_id']);
                if ($promoInfo && $promoInfo['new_promos'] > 0) {
                    $result['promo_message'] = $promoInfo['message'];
                    $result['has_initial_promos'] = true;
                }
                $result['client_id'] = $result['client_id']; // Pour l'impression de carte
            }
            
            echo json_encode($result);
            break;
            
        case 'increment_visit':
            $clientId = (int)($input['id'] ?? 0);
            if ($clientId <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID client invalide'
                ]);
                return;
            }
            
            $result = $clientManager->incrementVisit($clientId);
            echo json_encode($result);
            break;
            
        case 'add_prestation':
            $clientId = (int)($input['id'] ?? 0);
            $montant = (float)($input['montant'] ?? 0);
            $description = trim($input['description'] ?? '');
            $type = trim($input['type'] ?? 'autre');
            
            if ($clientId <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID client invalide'
                ]);
                return;
            }
            
            if ($montant < 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Le montant ne peut pas être négatif'
                ]);
                return;
            }
            
            $result = $clientManager->addPrestation($clientId, $montant, $description, $type);
            
            // Vérifier les promotions après ajout
            if ($result['success']) {
                $promoInfo = $clientManager->checkPromotions($clientId);
                if ($promoInfo && $promoInfo['new_promos'] > 0) {
                    $result['promo_message'] = $promoInfo['message'];
                    $result['new_promotions'] = $promoInfo['new_promos'];
                }
            }
            
            echo json_encode($result);
            break;
            
        case 'add_client_visit':
            $clientId = (int)($input['id'] ?? 0);
            $amount = (float)($input['amount'] ?? 0);
            $description = trim($input['description'] ?? '');
            
            if ($clientId <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID client invalide'
                ]);
                return;
            }
            
            if ($amount < 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Le montant ne peut pas être négatif'
                ]);
                return;
            }
            
            $result = $clientManager->addClientVisit($clientId, $amount, $description);
            
            // Vérifier les promotions après ajout
            if ($result['success']) {
                $promoInfo = $clientManager->checkPromotions($clientId);
                if ($promoInfo && $promoInfo['new_promos'] > 0) {
                    $result['promo_message'] = $promoInfo['message'];
                    $result['new_promotions'] = $promoInfo['new_promos'];
                }
            }
            
            echo json_encode($result);
            break;
            
        case 'use_promotion':
            $clientId = (int)($input['id'] ?? 0);
            if ($clientId <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID client invalide'
                ]);
                return;
            }
            
            $result = $clientManager->usePromotion($clientId);
            echo json_encode($result);
            break;
            
        case 'bulk_add_prestations':
            // Ajouter plusieurs prestations en une fois
            $prestations = $input['prestations'] ?? [];
            if (empty($prestations)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Aucune prestation fournie'
                ]);
                return;
            }
            
            $results = [];
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($prestations as $prestation) {
                $clientId = (int)($prestation['client_id'] ?? 0);
                $montant = (float)($prestation['montant'] ?? 0);
                $description = trim($prestation['description'] ?? '');
                $type = trim($prestation['type'] ?? 'autre');
                
                if ($clientId > 0) {
                    $result = $clientManager->addPrestation($clientId, $montant, $description, $type);
                    if ($result['success']) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                    $results[] = $result;
                } else {
                    $errorCount++;
                    $results[] = [
                        'success' => false,
                        'message' => 'ID client invalide'
                    ];
                }
            }
            
            echo json_encode([
                'success' => $successCount > 0,
                'message' => "Prestations ajoutées: {$successCount}, Erreurs: {$errorCount}",
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'details' => $results
            ]);
            break;
            
        case 'bulk_add_client_visits':
            // Ajouter plusieurs visites en une fois
            $visits = $input['visits'] ?? [];
            if (empty($visits)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Aucune visite fournie'
                ]);
                return;
            }
            
            $results = [];
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($visits as $visit) {
                $clientId = (int)($visit['client_id'] ?? 0);
                $amount = (float)($visit['amount'] ?? 0);
                $description = trim($visit['description'] ?? '');
                
                if ($clientId > 0) {
                    $result = $clientManager->addClientVisit($clientId, $amount, $description);
                    if ($result['success']) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                    $results[] = $result;
                } else {
                    $errorCount++;
                    $results[] = [
                        'success' => false,
                        'message' => 'ID client invalide'
                    ];
                }
            }
            
            echo json_encode([
                'success' => $successCount > 0,
                'message' => "Visites ajoutées: {$successCount}, Erreurs: {$errorCount}",
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'details' => $results
            ]);
            break;
            
        case 'recalculate_totals':
            // Recalculer les totaux depuis les tables visits/prestations
            $clientId = (int)($input['client_id'] ?? 0);
            
            if ($clientId > 0) {
                $result = $clientManager->recalculateClientTotals($clientId);
                $message = $result ? 'Totaux recalculés pour le client' : 'Erreur lors du recalcul';
            } else {
                $result = $clientManager->recalculateClientTotals();
                $message = $result ? 'Totaux recalculés pour tous les clients' : 'Erreur lors du recalcul global';
            }
            
            echo json_encode([
                'success' => $result,
                'message' => $message
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Action non reconnue'
            ]);
    }
}

/**
 * PUT - Modifier un client
 */
function handlePut($input) {
    global $clientManager;
    
    $clientId = (int)($input['id'] ?? 0);
    if ($clientId <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'ID client invalide'
        ]);
        return;
    }
    
    // Validation des données
    if (empty(trim($input['prenom'])) || empty(trim($input['nom']))) {
        echo json_encode([
            'success' => false,
            'message' => 'Merci de renseigner au minimum le prénom et le nom.'
        ]);
        return;
    }
    
    // Validation des champs numériques
    if (isset($input['visits']) && (int)$input['visits'] < 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Le nombre de visites ne peut pas être négatif'
        ]);
        return;
    }
    
    if (isset($input['spent']) && (float)$input['spent'] < 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Le montant dépensé ne peut pas être négatif'
        ]);
        return;
    }
    
    // Validation de l'email si fourni
    if (!empty($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false,
            'message' => 'Format d\'email invalide'
        ]);
        return;
    }
    
    $result = $clientManager->updateClient($clientId, $input);
    
    // Vérifier les promotions après modification
    if ($result['success']) {
        $promoInfo = $clientManager->checkPromotions($clientId);
        if ($promoInfo && $promoInfo['new_promos'] > 0) {
            $result['promo_message'] = $promoInfo['message'];
            $result['new_promotions'] = $promoInfo['new_promos'];
        }
    }
    
    echo json_encode($result);
}

/**
 * DELETE - Supprimer un client
 */
function handleDelete($input) {
    global $clientManager;
    
    $clientId = (int)($input['id'] ?? 0);
    if ($clientId <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'ID client invalide'
        ]);
        return;
    }
    
    // Vérifier que le client existe avant suppression
    $client = $clientManager->getClientById($clientId);
    if (!$client) {
        echo json_encode([
            'success' => false,
            'message' => 'Client non trouvé'
        ]);
        return;
    }
    
    $result = $clientManager->deleteClient($clientId);
    
    if ($result['success']) {
        $fullName = trim($client['prenom'] . ' ' . $client['nom']);
        $result['message'] = "Client {$fullName} supprimé avec succès";
    }
    
    echo json_encode($result);
}

/**
 * Fonction utilitaire : Valider les données d'entrée
 */
function validateClientData($data, $isUpdate = false) {
    $errors = [];
    
    // Champs obligatoires
    if (empty(trim($data['prenom'] ?? ''))) {
        $errors[] = 'Le prénom est obligatoire';
    }
    
    if (empty(trim($data['nom'] ?? ''))) {
        $errors[] = 'Le nom est obligatoire';
    }
    
    // Validation email
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format d\'email invalide';
    }
    
    // Validation numérique
    if (isset($data['visits'])) {
        $visits = (int)$data['visits'];
        if ($visits < 0) {
            $errors[] = 'Le nombre de visites ne peut pas être négatif';
        }
        if ($visits > 10000) {
            $errors[] = 'Le nombre de visites semble irréaliste (max 10000)';
        }
    }
    
    if (isset($data['spent'])) {
        $spent = (float)$data['spent'];
        if ($spent < 0) {
            $errors[] = 'Le montant dépensé ne peut pas être négatif';
        }
        if ($spent > 1000000) {
            $errors[] = 'Le montant dépensé semble irréaliste (max 1M€)';
        }
    }
    
    // Validation téléphone (format français basique)
    if (!empty($data['phone'])) {
        $phone = preg_replace('/[^0-9+]/', '', $data['phone']);
        if (strlen($phone) < 10 || strlen($phone) > 15) {
            $errors[] = 'Format de téléphone invalide';
        }
    }
    
    return $errors;
}

/**
 * Fonction utilitaire : Logger les actions API
 */
function logApiAction($action, $clientId = null, $details = '') {
    $logFile = '../logs/api_actions.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $userId = $_SESSION['user_id'] ?? 'unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $timestamp = date('Y-m-d H:i:s');
    $clientInfo = $clientId ? " | Client ID: {$clientId}" : '';
    
    $logEntry = "[{$timestamp}] API Action: {$action} | User: {$userId} | IP: {$ip}{$clientInfo} | Details: {$details}" . PHP_EOL;
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Fonction utilitaire : Nettoyer les données de sortie
 */
function sanitizeOutput($data) {
    if (is_array($data)) {
        return array_map('sanitizeOutput', $data);
    }
    
    if (is_string($data)) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    
    return $data;
}
?>