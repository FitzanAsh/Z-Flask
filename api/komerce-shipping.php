<?php
/**
 * Komerce Shipping Cost API Integration
 * Calculate real-time shipping cost based on origin, destination, and weight
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Get API key from store settings
$conn = getDBConnection();
$api_key_result = $conn->query("SELECT setting_value FROM store_settings WHERE setting_key = 'komerce_api_key'");
$api_key_row = $api_key_result->fetch_assoc();
$komerce_api_key = $api_key_row['setting_value'] ?? '';

// Get request data
$destination_city = $_POST['destination_city'] ?? '';
$destination_kelurahan = $_POST['destination_kelurahan'] ?? '';
$weight = (int)($_POST['weight'] ?? 1000); // Default 1kg in grams
$courier = $_POST['courier'] ?? '';

// Validate
if (empty($destination_city)) {
    echo json_encode(['success' => false, 'message' => 'Kota tujuan wajib diisi']);
    exit;
}

// If no API key, return static pricing
if (empty($komerce_api_key)) {
    $static_costs = [
        'jne' => 18000,
        'jnt' => 15000,
        'sicepat' => 16000,
        'anteraja' => 14000,
        'cod' => 0
    ];
    
    $cost = $static_costs[$courier] ?? 15000;
    
    echo json_encode([
        'success' => true,
        'fallback' => true,
        'courier' => $courier,
        'cost' => $cost,
        'service' => 'REG',
        'estimate' => '3-5 hari'
    ]);
    exit;
}

// Call Komerce API
try {
    $ch = curl_init();
    
    // Komerce Shipping Cost API endpoint
    $url = 'https://api.komerce.id/v1/shipping/cost';
    
    $postData = [
        'origin' => 'Medan', // Your store location
        'destination' => $destination_city,
        'weight' => $weight, // in grams
        'courier' => $courier
    ];
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($postData),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $komerce_api_key,
            'Content-Type: application/x-www-form-urlencoded'
        ],
        CURLOPT_TIMEOUT => 10
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        throw new Exception('CURL Error: ' . $curlError);
    }
    
    if ($httpCode !== 200) {
        throw new Exception('API Error: HTTP ' . $httpCode);
    }
    
    $data = json_decode($response, true);
    
    if (!$data || !isset($data['results'])) {
        throw new Exception('Invalid API response');
    }
    
    // Get first available service and price
    $services = [];
    if (!empty($data['results'][0]['costs'])) {
        foreach ($data['results'][0]['costs'] as $service) {
            $services[] = [
                'service' => $service['service'],
                'description' => $service['description'] ?? '',
                'cost' => $service['cost'][0]['value'] ?? 0,
                'estimate' => $service['cost'][0]['etd'] ?? ''
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'courier' => $courier,
        'services' => $services
    ]);
    
} catch (Exception $e) {
    // Fallback to static pricing on error
    $static_costs = [
        'jne' => 18000,
        'jnt' => 15000,
        'sicepat' => 16000,
        'anteraja' => 14000,
        'cod' => 0
    ];
    
    $cost = $static_costs[$courier] ?? 15000;
    
    echo json_encode([
        'success' => true,
        'fallback' => true,
        'error_message' => $e->getMessage(),
        'courier' => $courier,
        'cost' => $cost,
        'service' => 'REG',
        'estimate' => '3-5 hari'
    ]);
}
