<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$order_id = $data['order_id'] ?? 0;
$action = $data['action'] ?? '';

if (!$order_id || $action !== 'complete') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Verify order belongs to user and is currently 'dikirim'
$check = $conn->prepare("SELECT order_id FROM orders WHERE order_id = ? AND user_id = ? AND order_status = 'dikirim'");
$check->bind_param("ii", $order_id, $user_id);
$check->execute();
if ($check->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found or status invalid']);
    exit;
}

// Update status to 'selesai'
$update = $conn->prepare("UPDATE orders SET order_status = 'selesai', updated_at = NOW() WHERE order_id = ?");
$update->bind_param("i", $order_id);

if ($update->execute()) {
    // Add shipping update log
    $log = $conn->prepare("INSERT INTO shipping_updates (order_id, status, keterangan) VALUES (?, 'Pesanan Selesai', 'Pesanan telah diterima oleh pelanggan')");
    $log->bind_param("i", $order_id);
    $log->execute();
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$conn->close();
?>
