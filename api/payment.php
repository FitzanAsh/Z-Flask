<?php
/**
 * Tripay Payment API
 * 
 * Endpoints:
 * GET  /api/payment.php?action=channels     - Get available payment channels
 * POST /api/payment.php?action=create       - Create payment transaction
 * GET  /api/payment.php?action=detail&ref=X - Get transaction detail
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$tripay = require '../config/tripay.php';
$action = $_GET['action'] ?? 'channels';

// Determine URL based on mode
$base_url = $tripay['sandbox_mode'] ? $tripay['sandbox_url'] : $tripay['production_url'];

// Helper function for Tripay API calls
function callTripayAPI($url, $api_key, $method = 'GET', $data = null) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $api_key,
        'Content-Type: application/json'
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

// Generate signature for transaction
function generateSignature($merchant_code, $merchant_ref, $amount, $private_key) {
    return hash_hmac('sha256', $merchant_code . $merchant_ref . $amount, $private_key);
}

switch ($action) {
    case 'channels':
        // Get available payment channels
        $result = callTripayAPI($base_url . '/merchant/payment-channel', $tripay['api_key']);
        
        if ($result['code'] === 200 && $result['data']['success']) {
            // Filter active channels only
            $active_channels = array_filter($result['data']['data'], function($ch) {
                return $ch['active'] === true;
            });
            
            echo json_encode([
                'success' => true,
                'channels' => array_values($active_channels)
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal mengambil payment channels',
                'debug' => $result
            ]);
        }
        break;

    case 'create':
        // Create payment transaction
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'POST method required']);
            exit;
        }
        
        // Check authentication
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        $conn = getDBConnection();
        $user_id = $_SESSION['user_id'];
        $input = json_decode(file_get_contents('php://input'), true);
        
        $order_id = $input['order_id'] ?? null;
        $method = $input['method'] ?? 'QRIS'; // Default to QRIS
        
        if (!$order_id) {
            echo json_encode(['success' => false, 'message' => 'order_id required']);
            exit;
        }
        
        // Fetch order details
        $stmt = $conn->prepare("SELECT o.*, u.email, u.nama FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ? AND o.user_id = ?");
        $stmt->bind_param("ii", $order_id, $user_id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        
        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        
        // Generate merchant reference
        $merchant_ref = $order['kode_order'];
        $amount = (int) $order['total_akhir'];
        
        // Create signature
        $signature = generateSignature(
            $tripay['merchant_code'],
            $merchant_ref,
            $amount,
            $tripay['private_key']
        );
        
        // Fetch order items for transaction details
        $items_stmt = $conn->prepare("SELECT oi.*, p.nama_produk FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        $order_items = [];
        foreach ($items as $item) {
            $order_items[] = [
                'sku' => 'PROD-' . $item['product_id'],
                'name' => $item['nama_produk'],
                'price' => (int) $item['harga'],
                'quantity' => (int) $item['qty']
            ];
        }
        
        // Add shipping as item if exists
        if ($order['ongkir'] > 0) {
            $order_items[] = [
                'sku' => 'SHIPPING',
                'name' => 'Ongkos Kirim',
                'price' => (int) $order['ongkir'],
                'quantity' => 1
            ];
        }
        
        // Create transaction request
        $payload = [
            'method' => $method,
            'merchant_ref' => $merchant_ref,
            'amount' => $amount,
            'customer_name' => $order['nama'],
            'customer_email' => $order['email'],
            'customer_phone' => $order['phone'] ?? '',
            'order_items' => $order_items,
            'callback_url' => $tripay['callback_url'],
            'return_url' => $tripay['return_url'] . '?order_id=' . $order_id,
            'expired_time' => (time() + (24 * 60 * 60)), // 24 hours
            'signature' => $signature
        ];
        
        $result = callTripayAPI(
            $base_url . '/transaction/create',
            $tripay['api_key'],
            'POST',
            $payload
        );
        
        if ($result['code'] === 200 && $result['data']['success']) {
            $transaction = $result['data']['data'];
            
            // Store payment reference in order
            $update = $conn->prepare("UPDATE orders SET payment_reference = ?, metode_pembayaran = ? WHERE order_id = ?");
            $payment_ref = $transaction['reference'];
            $update->bind_param("ssi", $payment_ref, $method, $order_id);
            $update->execute();
            
            echo json_encode([
                'success' => true,
                'reference' => $transaction['reference'],
                'payment_url' => $transaction['checkout_url'],
                'qr_url' => $transaction['qr_url'] ?? null,
                'qr_string' => $transaction['qr_string'] ?? null,
                'pay_code' => $transaction['pay_code'] ?? null,
                'amount' => $transaction['amount'],
                'expired_time' => $transaction['expired_time'],
                'instructions' => $transaction['instructions'] ?? []
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal membuat transaksi',
                'debug' => $result
            ]);
        }
        
        $conn->close();
        break;

    case 'detail':
        // Get transaction detail
        $reference = $_GET['ref'] ?? null;
        
        if (!$reference) {
            echo json_encode(['success' => false, 'message' => 'reference required']);
            exit;
        }
        
        $result = callTripayAPI(
            $base_url . '/transaction/detail?reference=' . urlencode($reference),
            $tripay['api_key']
        );
        
        if ($result['code'] === 200 && $result['data']['success']) {
            echo json_encode([
                'success' => true,
                'transaction' => $result['data']['data']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Transaction not found'
            ]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
