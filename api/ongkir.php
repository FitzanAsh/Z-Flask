<?php
/**
 * Shipping Cost API (Komerce/RajaOngkir)
 * 
 * Endpoints:
 * GET /api/ongkir.php?action=provinces         - Get all provinces
 * GET /api/ongkir.php?action=cities&province_id=X  - Get cities by province
 * POST /api/ongkir.php?action=cost             - Calculate shipping cost
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$komerce = require '../config/komerce.php';
$action = $_GET['action'] ?? 'cost';
$api_key = $komerce['shipping_cost_api_key'];
$base_url = $komerce['base_url'];

// Helper function for API calls
function callKomerceAPI($url, $api_key, $method = 'GET', $data = null) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Content-Type: application/json',
        'key: ' . $api_key
    ]);
    
    if ($method === 'POST' && $data) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $http_code,
        'data' => json_decode($response, true)
    ];
}

switch ($action) {
    case 'provinces':
        $result = callKomerceAPI($base_url . '/destination/province', $api_key);
        
        if ($result['code'] === 200 && isset($result['data']['data'])) {
            echo json_encode([
                'success' => true,
                'provinces' => $result['data']['data']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal mengambil data provinsi',
                'debug' => $result
            ]);
        }
        break;

    case 'cities':
        // Get cities by province
        $province_id = $_GET['province_id'] ?? null;
        
        if (!$province_id) {
            echo json_encode(['success' => false, 'message' => 'province_id required']);
            exit;
        }
        
        $result = callKomerceAPI($base_url . '/destination/city?province=' . $province_id, $api_key);
        
        if ($result['code'] === 200 && isset($result['data']['data'])) {
            echo json_encode([
                'success' => true,
                'cities' => $result['data']['data']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal mengambil data kota',
                'debug' => $result
            ]);
        }
        break;

    case 'cost':
        // Calculate shipping cost
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'POST method required']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        $origin = $input['origin'] ?? null;          // City ID origin
        $destination = $input['destination'] ?? null; // City ID destination  
        $weight = $input['weight'] ?? 1000;           // Weight in grams
        $courier = $input['courier'] ?? 'jne';        // Courier code
        
        if (!$origin || !$destination) {
            echo json_encode(['success' => false, 'message' => 'origin and destination required']);
            exit;
        }
        
        $result = callKomerceAPI(
            $base_url . '/calculate/domestic-cost',
            $api_key,
            'POST',
            [
                'origin' => $origin,
                'destination' => $destination,
                'weight' => $weight,
                'courier' => $courier
            ]
        );
        
        if ($result['code'] === 200 && isset($result['data']['rajaongkir']['results'])) {
            $costs = $result['data']['rajaongkir']['results'];
            echo json_encode([
                'success' => true,
                'origin' => $origin,
                'destination' => $destination,
                'weight' => $weight,
                'costs' => $costs
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal menghitung ongkir',
                'debug' => $result
            ]);
        }
        break;

    case 'all_couriers':
        // Get cost from multiple couriers at once
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'POST method required']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $origin = $input['origin'] ?? null;
        $destination = $input['destination'] ?? null;
        $weight = $input['weight'] ?? 1000;
        $couriers = ['jne', 'tiki', 'pos']; // Default couriers for starter
        
        if (!$origin || !$destination) {
            echo json_encode(['success' => false, 'message' => 'origin and destination required']);
            exit;
        }
        
        $all_costs = [];
        foreach ($couriers as $courier) {
            $result = callKomerceAPI(
                $base_url . '/calculate/domestic-cost',
                $api_key,
                'POST',
                [
                    'origin' => $origin,
                    'destination' => $destination,
                    'weight' => $weight,
                    'courier' => $courier
                ]
            );
            
            if ($result['code'] === 200 && isset($result['data']['rajaongkir']['results'])) {
                $all_costs = array_merge($all_costs, $result['data']['rajaongkir']['results']);
            }
        }
        
        echo json_encode([
            'success' => true,
            'costs' => $all_costs
        ]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
