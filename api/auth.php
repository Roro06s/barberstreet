<?php
/**
 * API d'authentification - MD COLOR
 * Gestion des sessions utilisateur
 */

require_once '../config/database.php';
require_once '../includes/auth.php';

setApiHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($method) {
        case 'POST':
            handleAuthPost($input);
            break;
        case 'GET':
            handleAuthGet();
            break;
        case 'DELETE':
            handleAuthDelete();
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
 * POST - Connexion
 */
function handleAuthPost($input) {
    global $auth;
    
    $action = $input['action'] ?? 'login';
    
    switch ($action) {
        case 'login':
            $username = trim($input['username'] ?? '');
            $password = $input['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Veuillez renseigner l\'identifiant et le mot de passe'
                ]);
                return;
            }
            
            $result = $auth->login($username, $password);
            echo json_encode($result);
            break;
            
        case 'reset':
            $result = $auth->resetAccess();
            echo json_encode($result);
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
 * GET - Vérifier le statut de connexion
 */
function handleAuthGet() {
    global $auth;
    
    $isLoggedIn = $auth->checkSession();
    $user = $auth->getUser();
    
    echo json_encode([
        'success' => true,
        'logged_in' => $isLoggedIn,
        'user' => $user
    ]);
}

/**
 * DELETE - Déconnexion
 */
function handleAuthDelete() {
    global $auth;
    
    $result = $auth->logout();
    echo json_encode($result);
}
?>