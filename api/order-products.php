<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Fetch products in this order
$sql = "SELECT p.product_id, p.nama_produk, oi.variant_id, pv.nama_varian 
        FROM order_items oi 
        JOIN orders o ON oi.order_id = o.order_id
        JOIN products p ON oi.product_id = p.product_id
        LEFT JOIN product_variants pv ON oi.variant_id = pv.variant_id
        WHERE o.order_id = ? AND o.user_id = ?";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    $name = $row['nama_produk'];
    if ($row['nama_varian']) {
        $name .= ' (' . $row['nama_varian'] . ')';
    }
    $products[] = [
        'product_id' => $row['product_id'],
        'nama_produk' => $name
    ];
}

echo json_encode(['success' => true, 'products' => $products]);

$conn->close();
?>
