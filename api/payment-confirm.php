<?php
/**
 * Payment Confirmation API
 * Handles payment proof upload
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check auth
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required']);
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? null;

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Order ID required']);
    exit;
}

$conn = getDBConnection();

// Verify order belongs to user
$check_stmt = $conn->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
$check_stmt->bind_param("ii", $order_id, $user_id);
$check_stmt->execute();
$order = $check_stmt->get_result()->fetch_assoc();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

// Check if file uploaded
if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Silakan upload bukti pembayaran']);
    exit;
}

$file = $_FILES['payment_proof'];

// Validate file type
$allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Format file tidak didukung. Gunakan JPG atau PNG']);
    exit;
}

// Validate file size (max 5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'Ukuran file maksimal 5MB']);
    exit;
}

// Create upload directory if not exists
$upload_dir = '../uploads/payment_proofs/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Generate filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'proof_' . $order['kode_order'] . '_' . time() . '.' . $extension;
$filepath = $upload_dir . $filename;
$db_path = 'uploads/payment_proofs/' . $filename;

// Move file
if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    echo json_encode(['success' => false, 'message' => 'Gagal mengupload file']);
    exit;
}

// Update order with payment proof
$update_stmt = $conn->prepare("UPDATE orders SET payment_proof = ?, updated_at = NOW() WHERE order_id = ?");
$update_stmt->bind_param("si", $db_path, $order_id);

if ($update_stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'message' => 'Bukti pembayaran berhasil diupload',
        'proof_url' => $db_path
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data']);
}

$conn->close();
