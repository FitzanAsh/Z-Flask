<?php
/**
 * Shipping API - Komerce Integration
 * Endpoints:
 *   GET ?action=couriers - Get available couriers
 *   POST ?action=cost - Calculate shipping cost
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$conn = getDBConnection();
$action = $_GET['action'] ?? '';

// Get store Komerce API key from settings
$api_key = '';
$result = $conn->query("SELECT setting_value FROM store_settings WHERE setting_key = 'komerce_api_key'");
if ($row = $result->fetch_assoc()) {
    $api_key = $row['setting_value'];
}

// Get enabled shipping methods
function getEnabledShippingMethods($conn) {
    $methods = [];
    $result = $conn->query("SELECT courier_code, courier_name, services FROM shipping_methods WHERE is_active = 1");
    while ($row = $result->fetch_assoc()) {
        $methods[$row['courier_code']] = [
            'name' => $row['courier_name'],
            'services' => json_decode($row['services'] ?? '[]', true)
        ];
    }
    return $methods;
}

switch ($action) {
    case 'couriers':
        // Return list of enabled couriers
        $couriers = getEnabledShippingMethods($conn);
        echo json_encode([
            'success' => true,
            'couriers' => array_map(function($code, $data) {
                return [
                    'code' => $code,
                    'name' => $data['name'],
                    'services' => $data['services']
                ];
            }, array_keys($couriers), $couriers)
        ]);
        break;
        
    case 'cost':
        // Calculate shipping cost
        $data = json_decode(file_get_contents('php://input'), true);
        
        $origin = $data['origin'] ?? '501'; // Default: Medan
        $destination = $data['destination'] ?? '';
        $weight = $data['weight'] ?? 1000; // Default 1kg
        $courier = $data['courier'] ?? 'jne';
        
        if (empty($destination)) {
            echo json_encode(['success' => false, 'message' => 'Destination required']);
            exit;
        }
        
        // If API key is available, use Komerce API
        if (!empty($api_key)) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => 'https://api.komerce.id/api/v1/shipping/cost',
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode([
                    'origin' => $origin,
                    'destination' => $destination,
                    'weight' => $weight,
                    'courier' => $courier
                ]),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $api_key
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                $result = json_decode($response, true);
                echo json_encode([
                    'success' => true,
                    'costs' => $result['data']['costs'] ?? []
                ]);
                exit;
            }
        }
        
        // Fallback: Return static shipping options
        $enabledMethods = getEnabledShippingMethods($conn);
        $costs = [];
        
        // Generate static costs based on enabled methods
        foreach ($enabledMethods as $code => $data) {
            if ($code === 'cod') continue; // Skip COD
            
            foreach ($data['services'] as $service) {
                $baseCost = 15000;
                $etd = '3-5';
                
                // Adjust based on service type
                switch (strtoupper($service)) {
                    case 'YES':
                    case 'BEST':
                        $baseCost = 30000;
                        $etd = '1-2';
                        break;
                    case 'REG':
                        $baseCost = 15000;
                        $etd = '3-5';
                        break;
                    case 'OKE':
                    case 'EZ':
                        $baseCost = 12000;
                        $etd = '5-7';
                        break;
                }
                
                // Adjust cost based on weight
                $weightCost = floor($weight / 1000) * $baseCost;
                if ($weightCost < $baseCost) $weightCost = $baseCost;
                
                $costs[] = [
                    'courier' => $code,
                    'courier_name' => $data['name'],
                    'service' => $service,
                    'cost' => $weightCost,
                    'etd' => $etd . ' hari'
                ];
            }
        }
        
        echo json_encode([
            'success' => true,
            'costs' => $costs,
            'note' => 'Static pricing (no API key configured)'
        ]);
        break;
        
    case 'methods':
        // Return all shipping methods with their enabled status
        $methods = [];
        $result = $conn->query("SELECT * FROM shipping_methods ORDER BY display_order");
        while ($row = $result->fetch_assoc()) {
            $methods[] = [
                'id' => $row['shipping_id'],
                'code' => $row['courier_code'],
                'name' => $row['courier_name'],
                'services' => json_decode($row['services'] ?? '[]', true),
                'is_active' => (bool)$row['is_active']
            ];
        }
        echo json_encode(['success' => true, 'methods' => $methods]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

$conn->close();
