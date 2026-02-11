<?php
/**
 * En-tête commun - Salon MD COLOR
 * Fonctions utilitaires et vérifications globales
 */

// Démarrer la session si pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Définir le fuseau horaire
date_default_timezone_set('Europe/Paris');

// Configuration globale
define('APP_NAME', 'Salon MD COLOR');
define('APP_VERSION', '2.0.0');
define('APP_AUTHOR', 'Jean-Claude Lugo');

/**
 * Fonctions utilitaires globales
 */

/**
 * Nettoyer et sécuriser une chaîne
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Valider un email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valider un numéro de téléphone français
 */
function isValidPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return preg_match('/^(?:(?:\+|00)33|0)\s*[1-9](?:[\s.-]*\d{2}){4}$/', $phone);
}

/**
 * Générer un token CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifier un token CSRF
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Logger une action utilisateur
 */
function logUserAction($action, $details = '') {
    $logFile = __DIR__ . '/../logs/user_actions.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $userId = $_SESSION['user_id'] ?? 'anonymous';
    $username = $_SESSION['username'] ?? 'anonymous';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $timestamp = date('Y-m-d H:i:s');
    
    $logEntry = "[{$timestamp}] User: {$username} (ID: {$userId}) | IP: {$ip} | Action: {$action} | Details: {$details} | UserAgent: {$userAgent}" . PHP_EOL;
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Formater un montant en euros
 */
function formatEuros($amount) {
    return number_format((float)$amount, 2, ',', ' ') . ' €';
}

/**
 * Formater une date en français
 */
function formatDateFrench($date, $format = 'd/m/Y H:i:s') {
    if (empty($date)) {
        return '—';
    }
    
    try {
        $dt = new DateTime($date);
        return $dt->format($format);
    } catch (Exception $e) {
        return '—';
    }
}

/**
 * Calculer l'âge à partir d'une date de naissance
 */
function calculateAge($birthdate) {
    try {
        $birth = new DateTime($birthdate);
        $today = new DateTime();
        $age = $birth->diff($today);
        return $age->y;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Générer un slug à partir d'une chaîne
 */
function generateSlug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[àáâãäå]/', 'a', $string);
    $string = preg_replace('/[èéêë]/', 'e', $string);
    $string = preg_replace('/[ìíîï]/', 'i', $string);
    $string = preg_replace('/[òóôõö]/', 'o', $string);
    $string = preg_replace('/[ùúûü]/', 'u', $string);
    $string = preg_replace('/[ç]/', 'c', $string);
    $string = preg_replace('/[^a-z0-9\s-]/', '', $string);
    $string = preg_replace('/[\s-]+/', '-', $string);
    return trim($string, '-');
}

/**
 * Vérifier si une requête est AJAX
 */
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Obtenir l'IP réelle du client
 */
function getRealIpAddress() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * Vérifier si l'utilisateur utilise un appareil mobile
 */
function isMobileDevice() {
    return preg_match("/(android|avantgo|blackberry|bolt|boost|cricket|docomo|fone|hiptop|mini|mobi|palm|phone|pie|tablet|up\.browser|up\.link|webos|wos)/i", $_SERVER["HTTP_USER_AGENT"]);
}

/**
 * Générer une couleur hexadécimale aléatoire
 */
function randomHexColor() {
    return sprintf("#%06x", mt_rand(0, 0xFFFFFF));
}

/**
 * Convertir une taille de fichier en format lisible
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

/**
 * Tronquer un texte avec des points de suspension
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Vérifier la force d'un mot de passe
 */
function checkPasswordStrength($password) {
    $score = 0;
    $feedback = [];
    
    // Longueur
    if (strlen($password) >= 8) {
        $score += 1;
    } else {
        $feedback[] = 'Au moins 8 caractères';
    }
    
    // Minuscules
    if (preg_match('/[a-z]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = 'Au moins une minuscule';
    }
    
    // Majuscules
    if (preg_match('/[A-Z]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = 'Au moins une majuscule';
    }
    
    // Chiffres
    if (preg_match('/[0-9]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = 'Au moins un chiffre';
    }
    
    // Caractères spéciaux
    if (preg_match('/[^a-zA-Z0-9]/', $password)) {
        $score += 1;
    } else {
        $feedback[] = 'Au moins un caractère spécial';
    }
    
    $strength = 'Très faible';
    if ($score >= 4) $strength = 'Fort';
    elseif ($score >= 3) $strength = 'Moyen';
    elseif ($score >= 2) $strength = 'Faible';
    
    return [
        'score' => $score,
        'strength' => $strength,
        'feedback' => $feedback
    ];
}

/**
 * Obtenir les informations sur le navigateur
 */
function getBrowserInfo() {
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    $browser = 'Inconnu';
    $version = 'Inconnue';
    
    if (preg_match('/Firefox\/([0-9\.]+)/', $userAgent, $matches)) {
        $browser = 'Firefox';
        $version = $matches[1];
    } elseif (preg_match('/Chrome\/([0-9\.]+)/', $userAgent, $matches)) {
        $browser = 'Chrome';
        $version = $matches[1];
    } elseif (preg_match('/Safari\/([0-9\.]+)/', $userAgent, $matches)) {
        $browser = 'Safari';
        $version = $matches[1];
    } elseif (preg_match('/Edge\/([0-9\.]+)/', $userAgent, $matches)) {
        $browser = 'Edge';
        $version = $matches[1];
    }
    
    return [
        'browser' => $browser,
        'version' => $version,
        'user_agent' => $userAgent
    ];
}

/**
 * Headers de sécurité communs
 */
function setSecurityHeaders() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

/**
 * Vérification de l'environnement
 */
function checkEnvironment() {
    $errors = [];
    
    // Vérifier PHP
    if (version_compare(PHP_VERSION, '7.4.0', '<')) {
        $errors[] = 'PHP 7.4 ou supérieur requis. Version actuelle: ' . PHP_VERSION;
    }
    
    // Vérifier les extensions
    $requiredExtensions = ['pdo', 'pdo_mysql', 'curl', 'json', 'mbstring'];
    foreach ($requiredExtensions as $ext) {
        if (!extension_loaded($ext)) {
            $errors[] = "Extension PHP requise: {$ext}";
        }
    }
    
    // Vérifier les permissions
    $writableDirs = ['logs'];
    foreach ($writableDirs as $dir) {
        $dirPath = __DIR__ . '/../' . $dir;
        if (!is_dir($dirPath)) {
            if (!mkdir($dirPath, 0755, true)) {
                $errors[] = "Impossible de créer le dossier: {$dir}";
            }
        } elseif (!is_writable($dirPath)) {
            $errors[] = "Dossier non accessible en écriture: {$dir}";
        }
    }
    
    return $errors;
}

// Vérification automatique de l'environnement en mode développement
if (defined('DEBUG') && DEBUG === true) {
    $envErrors = checkEnvironment();
    if (!empty($envErrors)) {
        error_log('Erreurs d\'environnement MD COLOR: ' . implode(', ', $envErrors));
    }
}

// Définir les headers de sécurité par défaut
if (!headers_sent()) {
    setSecurityHeaders();
}
?>