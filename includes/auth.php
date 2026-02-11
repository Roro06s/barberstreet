<?php
/**
 * Gestion de l'authentification - MD COLOR
 * Sessions et vérification des droits
 */

session_start();

class Auth {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Connexion utilisateur
     */
    public function login($username, $password) {
        try {
            $stmt = $this->db->query(
                "SELECT id, username, password FROM users WHERE username = ?", 
                [$username]
            );
            
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['logged_in'] = true;
                $_SESSION['login_time'] = time();
                
                return [
                    'success' => true,
                    'message' => 'Connexion réussie'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Identifiants invalides'
                ];
            }
        } catch (Exception $e) {
            error_log("Erreur de connexion: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur lors de la connexion'
            ];
        }
    }
    
    /**
     * Déconnexion
     */
    public function logout() {
        session_destroy();
        return [
            'success' => true,
            'message' => 'Déconnexion réussie'
        ];
    }
    
    /**
     * Vérification si l'utilisateur est connecté
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Vérification de la session (expiration après 8h)
     */
    public function checkSession() {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        // Vérification de l'expiration (8 heures)
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 28800) {
            $this->logout();
            return false;
        }
        
        return true;
    }
    
    /**
     * Middleware pour protéger les pages
     */
    public function requireAuth() {
        if (!$this->checkSession()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Authentification requise'
            ]);
            exit;
        }
    }
    
    /**
     * Obtenir les informations utilisateur
     */
    public function getUser() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username']
            ];
        }
        return null;
    }
    
    /**
     * Réinitialisation d'accès (pour développement)
     */
    public function resetAccess() {
        session_destroy();
        return [
            'success' => true,
            'message' => 'Accès réinitialisé'
        ];
    }
}

// Instance globale d'authentification
$auth = new Auth($database);

/**
 * Fonction helper pour vérifier l'auth dans les API
 */
function checkApiAuth() {
    global $auth;
    
    if (!$auth->checkSession()) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Session expirée ou non authentifié'
        ]);
        exit;
    }
}

/**
 * Headers CORS et sécurité pour les API
 */
function setApiHeaders() {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
}
?>