<?php
/**
 * API Météo - MD COLOR
 * Récupération météo Draguignan
 */

require_once '../config/database.php';
require_once '../includes/auth.php';

// Vérification de l'authentification
checkApiAuth();
setApiHeaders();

try {
    $apiKey = "a98b748d666d3943fe39fb54ad882d9e"; // Remplacez par votre clé API
    $city = "Draguignan,FR";
    $url = "https://api.openweathermap.org/data/2.5/weather?q={$city}&appid={$apiKey}&units=metric&lang=fr";
    
    // Configuration cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'SalonMDColor/1.0');
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        throw new Exception("Erreur cURL: " . $curlError);
    }
    
    if ($httpCode !== 200) {
        throw new Exception("Erreur API météo: HTTP " . $httpCode);
    }
    
    $data = json_decode($response, true);
    
    if (!$data || !isset($data['main'], $data['weather'][0])) {
        throw new Exception("Données météo invalides");
    }
    
    $weather = [
        'temperature' => round($data['main']['temp']),
        'description' => ucfirst($data['weather'][0]['description']),
        'icon_url' => "https://openweathermap.org/img/wn/{$data['weather'][0]['icon']}.png",
        'icon_alt' => $data['weather'][0]['description'],
        'city' => $data['name'] ?? 'Draguignan'
    ];
    
    echo json_encode([
        'success' => true,
        'weather' => $weather
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Météo indisponible',
        'error' => $e->getMessage()
    ]);
}
?>