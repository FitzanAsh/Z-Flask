<?php
/**
 * Wishlist API
 * GET    - Fetch user's wishlist items
 * POST   - Add product to wishlist
 * DELETE - Remove product from wishlist
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Fetch wishlist items with product details
        $sql = "SELECT w.wishlist_id, w.created_at as added_at, 
                       p.product_id, p.nama_produk, p.slug, p.harga, p.harga_diskon,
                       (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.product_id AND pi.is_primary = 1 LIMIT 1) as image_url
                FROM wishlists w
                JOIN products p ON w.product_id = p.product_id
                WHERE w.user_id = ?
                ORDER BY w.created_at DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $items = [];
        while ($row = $result->fetch_assoc()) {
            // Calculate discounted price
            $row['harga_final'] = $row['harga'];
            if ($row['harga_diskon'] > 0) {
                $row['harga_final'] = $row['harga'] * (1 - $row['harga_diskon'] / 100);
            }
            $items[] = $row;
        }
        
        echo json_encode(['success' => true, 'items' => $items, 'count' => count($items)]);
        break;

    case 'POST':
        // Add to wishlist
        $data = json_decode(file_get_contents('php://input'), true);
        $product_id = $data['product_id'] ?? null;
        
        if (!$product_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Product ID required']);
            exit;
        }
        
        // Check if already in wishlist
        $check = $conn->prepare("SELECT wishlist_id FROM wishlists WHERE user_id = ? AND product_id = ?");
        $check->bind_param("ii", $user_id, $product_id);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Already in wishlist', 'action' => 'exists']);
            exit;
        }
        
        // Insert to wishlist
        $stmt = $conn->prepare("INSERT INTO wishlists (user_id, product_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $product_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Added to wishlist', 'action' => 'added']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to add']);
        }
        break;

    case 'DELETE':
        // Remove from wishlist
        $data = json_decode(file_get_contents('php://input'), true);
        $product_id = $data['product_id'] ?? null;
        $wishlist_id = $data['wishlist_id'] ?? null;
        
        if ($wishlist_id) {
            $stmt = $conn->prepare("DELETE FROM wishlists WHERE wishlist_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $wishlist_id, $user_id);
        } elseif ($product_id) {
            $stmt = $conn->prepare("DELETE FROM wishlists WHERE product_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $product_id, $user_id);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Product ID or Wishlist ID required']);
            exit;
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Removed from wishlist', 'action' => 'removed']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to remove']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

$conn->close();
