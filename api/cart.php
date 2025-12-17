<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(['error' => 'Not logged in', 'items' => [], 'total' => 0, 'count' => 0]);
    exit;
}

$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

// Helper function: Get or create cart for user
function getOrCreateCart($conn, $user_id) {
    $stmt = $conn->prepare("SELECT cart_id FROM carts WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result) {
        return $result['cart_id'];
    }
    
    // Create new cart
    $insert = $conn->prepare("INSERT INTO carts (user_id) VALUES (?)");
    $insert->bind_param("i", $user_id);
    $insert->execute();
    return $conn->insert_id;
}

// Just get count?
if ($method === 'GET' && isset($_GET['count'])) {
    $cart_id = getOrCreateCart($conn, $user_id);
    $stmt = $conn->prepare("SELECT SUM(qty) as count FROM cart_items WHERE cart_id = ?");
    $stmt->bind_param("i", $cart_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    echo json_encode(['count' => (int)($result['count'] ?? 0)]);
    $conn->close();
    exit;
}

switch ($method) {
    case 'GET':
        // Get cart items
        $cart_id = getOrCreateCart($conn, $user_id);
        
        $sql = "SELECT ci.item_id, ci.product_id, ci.variant_id, ci.qty, ci.subtotal,
                       p.nama_produk, p.harga, p.harga_diskon, 
                       pv.nama_varian as variant_name, 
                       COALESCE(pv.image_url, (SELECT image_url FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1)) as image_url,
                       COALESCE(pv.harga_override, p.harga) as price,
                       p.harga as original_price
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.product_id
                LEFT JOIN product_variants pv ON ci.variant_id = pv.variant_id
                WHERE ci.cart_id = ?
                ORDER BY ci.created_at DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $cart_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $items = [];
        $total = 0;
        
        while ($row = $result->fetch_assoc()) {
            // Calculate actual price (with discount)
            $price = $row['price'];
            if ($row['harga_diskon'] && $row['harga_diskon'] > 0) {
                $price = $row['original_price'] * (1 - $row['harga_diskon'] / 100);
            }
            
            $row['price'] = $price;
            $total += $price * $row['qty'];
            $items[] = $row;
        }
        
        echo json_encode(['items' => $items, 'total' => $total]);
        break;

    case 'POST':
        // Add to cart
        $data = json_decode(file_get_contents('php://input'), true);
        $product_id = (int)($data['product_id'] ?? 0);
        $variant_id = !empty($data['variant_id']) ? (int)$data['variant_id'] : null;
        $qty = (int)($data['qty'] ?? 1);
        
        if ($product_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid product']);
            break;
        }
        
        $cart_id = getOrCreateCart($conn, $user_id);
        
        // Get product price for subtotal
        if ($variant_id) {
            $price_sql = "SELECT COALESCE(pv.harga_override, p.harga) as price, p.harga, p.harga_diskon
                          FROM products p
                          LEFT JOIN product_variants pv ON pv.variant_id = ?
                          WHERE p.product_id = ?";
            $price_stmt = $conn->prepare($price_sql);
            $price_stmt->bind_param("ii", $variant_id, $product_id);
        } else {
            $price_sql = "SELECT harga as price, harga, harga_diskon FROM products WHERE product_id = ?";
            $price_stmt = $conn->prepare($price_sql);
            $price_stmt->bind_param("i", $product_id);
        }
        $price_stmt->execute();
        $price_row = $price_stmt->get_result()->fetch_assoc();
        
        if (!$price_row) {
            echo json_encode(['success' => false, 'error' => 'Product not found']);
            break;
        }
        
        $price = $price_row['price'];
        if ($price_row['harga_diskon'] && $price_row['harga_diskon'] > 0) {
            $price = $price_row['harga'] * (1 - $price_row['harga_diskon'] / 100);
        }
        $subtotal = $price * $qty;
        
        // Check if item already in cart
        if ($variant_id) {
            $check_sql = "SELECT item_id, qty FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("iii", $cart_id, $product_id, $variant_id);
        } else {
            $check_sql = "SELECT item_id, qty FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_id IS NULL";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("ii", $cart_id, $product_id);
        }
        $check_stmt->execute();
        $existing = $check_stmt->get_result()->fetch_assoc();
        
        if ($existing) {
            // Update quantity
            $new_qty = $existing['qty'] + $qty;
            $new_subtotal = $price * $new_qty;
            $update_stmt = $conn->prepare("UPDATE cart_items SET qty = ?, subtotal = ? WHERE item_id = ?");
            $update_stmt->bind_param("idi", $new_qty, $new_subtotal, $existing['item_id']);
            if (!$update_stmt->execute()) {
                echo json_encode(['success' => false, 'error' => 'Update failed: ' . $update_stmt->error]);
                break;
            }
        } else {
            // Insert new item
            $insert_stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, variant_id, qty, subtotal) VALUES (?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("iiiid", $cart_id, $product_id, $variant_id, $qty, $subtotal);
            if (!$insert_stmt->execute()) {
                echo json_encode(['success' => false, 'error' => 'Insert failed: ' . $insert_stmt->error]);
                break;
            }
        }
        
        echo json_encode(['success' => true]);
        break;

    case 'PUT':
        // Update quantity
        $data = json_decode(file_get_contents('php://input'), true);
        $item_id = (int)($data['item_id'] ?? 0);
        $delta = (int)($data['delta'] ?? 0);
        
        $cart_id = getOrCreateCart($conn, $user_id);
        
        // Get current item
        $stmt = $conn->prepare("SELECT ci.qty, COALESCE(pv.harga_override, p.harga) as price, p.harga, p.harga_diskon
                                FROM cart_items ci
                                JOIN products p ON ci.product_id = p.product_id
                                LEFT JOIN product_variants pv ON ci.variant_id = pv.variant_id
                                WHERE ci.item_id = ? AND ci.cart_id = ?");
        $stmt->bind_param("ii", $item_id, $cart_id);
        $stmt->execute();
        $current = $stmt->get_result()->fetch_assoc();
        
        if ($current) {
            $new_qty = max(1, $current['qty'] + $delta);
            
            $price = $current['price'];
            if ($current['harga_diskon'] && $current['harga_diskon'] > 0) {
                $price = $current['harga'] * (1 - $current['harga_diskon'] / 100);
            }
            $new_subtotal = $price * $new_qty;
            
            $update = $conn->prepare("UPDATE cart_items SET qty = ?, subtotal = ? WHERE item_id = ?");
            $update->bind_param("idi", $new_qty, $new_subtotal, $item_id);
            $update->execute();
            echo json_encode(['success' => true, 'qty' => $new_qty]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Item not found']);
        }
        break;

    case 'DELETE':
        // Remove item(s)
        $data = json_decode(file_get_contents('php://input'), true);
        $cart_id = getOrCreateCart($conn, $user_id);
        
        if (isset($data['item_ids']) && is_array($data['item_ids'])) {
            // Delete multiple
            $ids = array_map('intval', $data['item_ids']);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $types = str_repeat('i', count($ids)) . 'i';
            $params = array_merge($ids, [$cart_id]);
            
            $stmt = $conn->prepare("DELETE FROM cart_items WHERE item_id IN ($placeholders) AND cart_id = ?");
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
        } elseif (isset($data['item_id'])) {
            // Delete single
            $item_id = (int)$data['item_id'];
            $stmt = $conn->prepare("DELETE FROM cart_items WHERE item_id = ? AND cart_id = ?");
            $stmt->bind_param("ii", $item_id, $cart_id);
            $stmt->execute();
        }
        
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Method not allowed']);
}

$conn->close();
