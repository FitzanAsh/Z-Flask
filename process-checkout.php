<?php
/**
 * Process Checkout
 * Creates order from cart items and redirects to payment page
 */

session_start();
require_once 'config/database.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout');
    exit;
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get form data
$nama = $_POST['nama'] ?? '';
$phone = $_POST['phone'] ?? '';
$alamat = $_POST['alamat'] ?? '';
$provinsi = $_POST['provinsi'] ?? '';
$kota = $_POST['kota'] ?? '';
$kecamatan = $_POST['kecamatan'] ?? '';
$kode_pos = $_POST['kode_pos'] ?? '';
$catatan = $_POST['catatan'] ?? '';
$shipping_method = $_POST['shipping_method'] ?? 'reguler';
$payment_method = $_POST['payment_method'] ?? 'bank';
$promo_code = $_POST['promo_code'] ?? '';
$address_id = $_POST['address_id'] ?? null;

// Determine shipping cost
$shipping_costs = [
    'reguler' => 15000,
    'express' => 30000
];
$ongkir = $shipping_costs[$shipping_method] ?? 15000;

// Fetch cart items
$cart_stmt = $conn->prepare("SELECT ci.*, p.nama_produk, p.harga, p.harga_diskon, pv.nama_varian, 
                             COALESCE(pv.harga_override, p.harga) as price
                             FROM cart_items ci
                             JOIN carts c ON ci.cart_id = c.cart_id
                             JOIN products p ON ci.product_id = p.product_id
                             LEFT JOIN product_variants pv ON ci.variant_id = pv.variant_id
                             WHERE c.user_id = ?");
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_items = $cart_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($cart_items)) {
    header('Location: cart?error=empty');
    exit;
}

// Calculate subtotal
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item['price'];
    if ($item['harga_diskon']) {
        $price = $item['price'] * (1 - $item['harga_diskon'] / 100);
    }
    $subtotal += $price * $item['qty'];
}

// Apply promo code
$diskon = 0;
$promo_id = null;
$promo_valid = false;

if (!empty($promo_code)) {
    // Check promos table (enhanced)
    $promo_stmt = $conn->prepare("
        SELECT * FROM promos 
        WHERE code = ? 
          AND (is_active = 1 OR is_active IS NULL)
          AND (valid_from IS NULL OR valid_from <= CURDATE())
          AND (valid_until IS NULL OR valid_until >= CURDATE())
    ");
    $promo_stmt->bind_param("s", $promo_code);
    $promo_stmt->execute();
    $promo = $promo_stmt->get_result()->fetch_assoc();
    $promo_stmt->close();
    
    if (!$promo) {
        // Fallback: Check promo_codes table (legacy)
        $promo_stmt2 = $conn->prepare("
            SELECT promo_id, kode as code, tipe as discount_type, value as discount_value,
                   min_order, 1 as per_user_limit, NULL as max_discount
            FROM promo_codes 
            WHERE kode = ? AND status = 'active' 
              AND (berlaku_sampai IS NULL OR berlaku_sampai >= CURDATE())
        ");
        $promo_stmt2->bind_param("s", $promo_code);
        $promo_stmt2->execute();
        $promo = $promo_stmt2->get_result()->fetch_assoc();
        $promo_stmt2->close();
    }
    
    if ($promo) {
        $promo_id = $promo['promo_id'];
        $promo_valid = true;
        
        // Validate minimum order
        $min_order = $promo['min_order'] ?? 0;
        if ($subtotal < $min_order) {
            $promo_valid = false;
        }
        
        // Validate per-user limit
        $per_user_limit = $promo['per_user_limit'] ?? 1;
        $usage_check = $conn->prepare("SELECT COUNT(*) as cnt FROM promo_usage WHERE promo_id = ? AND user_id = ?");
        $usage_check->bind_param("ii", $promo_id, $user_id);
        $usage_check->execute();
        $user_usage = $usage_check->get_result()->fetch_assoc()['cnt'];
        $usage_check->close();
        
        if ($user_usage >= $per_user_limit) {
            $promo_valid = false;
        }
        
        // Calculate discount if valid
        if ($promo_valid) {
            if ($promo['discount_type'] === 'percentage') {
                $diskon = $subtotal * ($promo['discount_value'] / 100);
                // Apply max discount cap if set
                $max_discount = $promo['max_discount'] ?? null;
                if ($max_discount !== null && $diskon > $max_discount) {
                    $diskon = $max_discount;
                }
            } else {
                $diskon = min($promo['discount_value'], $subtotal);
            }
            $diskon = round($diskon);
        } else {
            $promo_id = null; // Reset if invalid
        }
    }
}

// Calculate total
$total_akhir = $subtotal + $ongkir - $diskon;

// Check stock availability
foreach ($cart_items as $item) {
    $stock_ok = true;
    $current_stock = 0;
    
    if ($item['variant_id']) {
        // Check variant stock
        $v_stmt = $conn->prepare("SELECT stok FROM product_variants WHERE variant_id = ?");
        $v_stmt->bind_param("i", $item['variant_id']);
        $v_stmt->execute();
        $var_stock = $v_stmt->get_result()->fetch_assoc();
        $v_stmt->close();
        
        if (!$var_stock || $var_stock['stok'] < $item['qty']) {
            $stock_ok = false;
        }
    } else {
        // Check product stock
        $p_stmt = $conn->prepare("SELECT stok FROM products WHERE product_id = ?");
        $p_stmt->bind_param("i", $item['product_id']);
        $p_stmt->execute();
        $prod_stock = $p_stmt->get_result()->fetch_assoc();
        $p_stmt->close();
        
        if (!$prod_stock || $prod_stock['stok'] < $item['qty']) {
            $stock_ok = false;
        }
    }
    
    if (!$stock_ok) {
        $conn->close();
        header("Location: cart?error=stock&product=" . urlencode($item['nama_produk']));
        exit;
    }
}

// Generate order code
$kode_order = 'ZF-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));

// Payment method labels
$payment_labels = [
    'bank' => 'Transfer Bank BSI',
    'ewallet' => 'E-Wallet (Dana/GoPay/OVO)',
    'qris' => 'QRIS'
];
$metode_pembayaran = $payment_labels[$payment_method] ?? 'Transfer Bank';

// Insert order
$order_stmt = $conn->prepare("INSERT INTO orders (user_id, kode_order, total_belanja, ongkir, diskon, promo_code_id, 
                              total_akhir, metode_pengiriman, metode_pembayaran, alamat_pengiriman, 
                              payment_status, order_status)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'diproses')");
$order_stmt->bind_param("isiiidissi", 
    $user_id, $kode_order, $subtotal, $ongkir, $diskon, $promo_id, 
    $total_akhir, $shipping_method, $metode_pembayaran, $address_id);
$order_stmt->execute();
$order_id = $conn->insert_id;

// Insert order items and Reduce Stock
foreach ($cart_items as $item) {
    $price = $item['price'];
    if ($item['harga_diskon']) {
        $price = $item['price'] * (1 - $item['harga_diskon'] / 100);
    }
    $item_subtotal = $price * $item['qty'];
    
    // Insert item
    $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, variant_id, qty, harga, subtotal) 
                                 VALUES (?, ?, ?, ?, ?, ?)");
    $item_stmt->bind_param("iiiiii", $order_id, $item['product_id'], $item['variant_id'], $item['qty'], $price, $item_subtotal);
    $item_stmt->execute();
    
    // Reduce Stock
    if ($item['variant_id']) {
        $update_var = $conn->prepare("UPDATE product_variants SET stok = stok - ? WHERE variant_id = ?");
        $update_var->bind_param("ii", $item['qty'], $item['variant_id']);
        $update_var->execute();
    }
    
    // Always reduce main product stock (as an aggregate or standalone)
    // If using variants, main stock might be sum of variants or separate. 
    // Assuming simple logic: reduce main stock too if it tracks total inventory.
    $update_prod = $conn->prepare("UPDATE products SET stok = stok - ? WHERE product_id = ?");
    $update_prod->bind_param("ii", $item['qty'], $item['product_id']);
    $update_prod->execute();
}

// Clear cart
$cart_id_stmt = $conn->prepare("SELECT cart_id FROM carts WHERE user_id = ?");
$cart_id_stmt->bind_param("i", $user_id);
$cart_id_stmt->execute();
$cart = $cart_id_stmt->get_result()->fetch_assoc();
if ($cart) {
    $clear_stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
    $clear_stmt->bind_param("i", $cart['cart_id']);
    $clear_stmt->execute();
}

// Record promo usage
if ($promo_id && $promo_valid) {
    // Insert into promo_usage table for per-user tracking
    $usage_stmt = $conn->prepare("INSERT INTO promo_usage (promo_id, user_id, order_id, discount_amount) VALUES (?, ?, ?, ?)");
    $usage_stmt->bind_param("iiii", $promo_id, $user_id, $order_id, $diskon);
    $usage_stmt->execute();
    $usage_stmt->close();
    
    // Update usage_count in promos table
    $conn->query("UPDATE promos SET usage_count = usage_count + 1 WHERE promo_id = $promo_id");
    
    // Also update promo_codes table (legacy support)
    $conn->query("UPDATE promo_codes SET usage_count = usage_count + 1 WHERE promo_id = $promo_id");
}

$conn->close();

// Redirect to payment page
header("Location: payment.php?order_id=$order_id");
exit;
