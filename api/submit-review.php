<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

if (!$order_id || !$product_id || !$rating || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Verify purchase
$check = $conn->prepare("SELECT order_id FROM orders WHERE order_id = ? AND user_id = ? AND order_status = 'selesai'");
$check->bind_param("ii", $order_id, $user_id);
$check->execute();
if ($check->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order invalid or not completed']);
    exit;
}

// Check if already reviewed (optional, but good practice)
$check_review = $conn->prepare("SELECT review_id FROM reviews WHERE order_id = ? AND product_id = ? AND user_id = ?");
$check_review->bind_param("iii", $order_id, $product_id, $user_id);
$check_review->execute();
if ($check_review->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Anda sudah mengulas produk ini untuk pesanan ini']);
    exit;
}

// Insert review
$stmt = $conn->prepare("INSERT INTO reviews (user_id, product_id, order_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iiiis", $user_id, $product_id, $order_id, $rating, $comment);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}

$conn->close();
?>
