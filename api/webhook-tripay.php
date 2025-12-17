<?php
/**
 * Tripay Webhook Handler
 * This endpoint receives payment status callbacks from Tripay
 * 
 * Make sure this URL is registered in your Tripay dashboard callback settings
 */

require_once '../config/database.php';

// Log incoming webhook for debugging
file_put_contents('../logs/tripay_webhook.log', date('Y-m-d H:i:s') . ' - ' . file_get_contents('php://input') . "\n", FILE_APPEND);

$tripay = require '../config/tripay.php';

// Get the JSON callback data
$json = file_get_contents('php://input');
$callback_data = json_decode($json, true);

if (!$callback_data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    exit;
}

// Verify callback signature
$callback_signature = isset($_SERVER['HTTP_X_CALLBACK_SIGNATURE']) ? $_SERVER['HTTP_X_CALLBACK_SIGNATURE'] : '';
$generated_signature = hash_hmac('sha256', $json, $tripay['private_key']);

// For sandbox mode, skip signature verification
if (!$tripay['sandbox_mode'] && $callback_signature !== $generated_signature) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid signature']);
    exit;
}

// Process the callback
$reference = $callback_data['reference'] ?? null;
$merchant_ref = $callback_data['merchant_ref'] ?? null;
$status = $callback_data['status'] ?? null;

if (!$reference || !$merchant_ref) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$conn = getDBConnection();

// Find order by kode_order (merchant_ref)
$stmt = $conn->prepare("SELECT * FROM orders WHERE kode_order = ?");
$stmt->bind_param("s", $merchant_ref);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

// Update order status based on Tripay status
switch ($status) {
    case 'PAID':
        // Payment successful
        $update = $conn->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'dikemas', updated_at = NOW() WHERE order_id = ?");
        $update->bind_param("i", $order['order_id']);
        $update->execute();
        
        // Log successful payment
        file_put_contents('../logs/tripay_webhook.log', date('Y-m-d H:i:s') . ' - PAID: Order ' . $merchant_ref . "\n", FILE_APPEND);
        break;

    case 'EXPIRED':
        // Payment expired
        $update = $conn->prepare("UPDATE orders SET payment_status = 'failed', order_status = 'dibatalkan', updated_at = NOW() WHERE order_id = ?");
        $update->bind_param("i", $order['order_id']);
        $update->execute();
        
        file_put_contents('../logs/tripay_webhook.log', date('Y-m-d H:i:s') . ' - EXPIRED: Order ' . $merchant_ref . "\n", FILE_APPEND);
        break;

    case 'FAILED':
        // Payment failed
        $update = $conn->prepare("UPDATE orders SET payment_status = 'failed', updated_at = NOW() WHERE order_id = ?");
        $update->bind_param("i", $order['order_id']);
        $update->execute();
        
        file_put_contents('../logs/tripay_webhook.log', date('Y-m-d H:i:s') . ' - FAILED: Order ' . $merchant_ref . "\n", FILE_APPEND);
        break;

    case 'UNPAID':
        // Still waiting for payment - no action needed
        break;

    default:
        file_put_contents('../logs/tripay_webhook.log', date('Y-m-d H:i:s') . ' - UNKNOWN STATUS: ' . $status . "\n", FILE_APPEND);
}

$conn->close();

// Return success response
echo json_encode(['success' => true]);
