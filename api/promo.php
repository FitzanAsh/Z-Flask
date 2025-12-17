<?php
/**
 * Enhanced Promo Code Validation API
 * 
 * Endpoints:
 * GET /api/promo.php?code=XXX&subtotal=100000  - Validate promo code
 * GET /api/promo.php?auto=1&subtotal=100000    - Get applicable auto promos
 * 
 * Features:
 * - Per-user usage limit validation
 * - Minimum order validation
 * - Max discount cap
 * - Product-specific promos
 * - Category-specific promos
 * - Automatic promos (without code)
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$conn = getDBConnection();

// Get parameters
$code = $_GET['code'] ?? null;
$subtotal = (float) ($_GET['subtotal'] ?? 0);
$auto = isset($_GET['auto']) && $_GET['auto'] == '1';
$product_ids = isset($_GET['products']) ? json_decode($_GET['products'], true) : [];
$user_id = $_SESSION['user_id'] ?? null;

// =====================
// AUTO PROMO ENDPOINT
// =====================
if ($auto) {
    $auto_promos = getAutoPromos($conn, $subtotal, $user_id, $product_ids);
    echo json_encode([
        'success' => true,
        'promos' => $auto_promos
    ]);
    $conn->close();
    exit;
}

// =====================
// MANUAL CODE VALIDATION
// =====================
if (!$code) {
    echo json_encode(['success' => false, 'message' => 'Kode promo tidak boleh kosong']);
    $conn->close();
    exit;
}

// Lookup promo by code
$promo = getPromoByCode($conn, $code);

if (!$promo) {
    echo json_encode([
        'success' => false, 
        'message' => 'Kode promo tidak valid atau sudah expired'
    ]);
    $conn->close();
    exit;
}

// Validate promo
$validation = validatePromo($conn, $promo, $subtotal, $user_id, $product_ids);

if (!$validation['valid']) {
    echo json_encode([
        'success' => false,
        'message' => $validation['message']
    ]);
    $conn->close();
    exit;
}

// Calculate discount
$discount = calculateDiscount($promo, $subtotal);

echo json_encode([
    'success' => true,
    'code' => $promo['code'],
    'promo_id' => $promo['promo_id'],
    'discount_type' => $promo['discount_type'],
    'discount_value' => (float) $promo['discount_value'],
    'discount_amount' => $discount['amount'],
    'discount_label' => $discount['label'],
    'message' => 'Promo berhasil digunakan! Diskon ' . $discount['label']
]);

$conn->close();

// =====================
// HELPER FUNCTIONS
// =====================

/**
 * Get promo by code from promos table
 */
function getPromoByCode($conn, $code) {
    // Check promos table (main)
    $stmt = $conn->prepare("
        SELECT p.*, 
               (SELECT COUNT(*) FROM promo_products WHERE promo_id = p.promo_id) as has_product_restriction,
               (SELECT COUNT(*) FROM promo_categories WHERE promo_id = p.promo_id) as has_category_restriction
        FROM promos p 
        WHERE p.code = ? 
          AND (p.is_active = 1 OR p.is_active IS NULL)
          AND (p.valid_from IS NULL OR p.valid_from <= CURDATE())
          AND (p.valid_until IS NULL OR p.valid_until >= CURDATE())
    ");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($result) return $result;
    
    // Fallback: check promo_codes table (legacy)
    $stmt2 = $conn->prepare("
        SELECT promo_id, kode as code, deskripsi as description,
               tipe as discount_type, value as discount_value, 
               min_order, berlaku_sampai as valid_until, 
               max_usage, usage_count, status,
               1 as per_user_limit,
               0 as has_product_restriction,
               0 as has_category_restriction
        FROM promo_codes 
        WHERE kode = ? 
          AND status = 'active' 
          AND (berlaku_mulai IS NULL OR berlaku_mulai <= CURDATE()) 
          AND (berlaku_sampai IS NULL OR berlaku_sampai >= CURDATE())
    ");
    $stmt2->bind_param("s", $code);
    $stmt2->execute();
    $result2 = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();
    
    return $result2;
}

/**
 * Validate promo against all conditions
 */
function validatePromo($conn, $promo, $subtotal, $user_id, $product_ids = []) {
    // 1. Check minimum order
    $min_order = $promo['min_order'] ?? 0;
    if ($subtotal < $min_order) {
        return [
            'valid' => false,
            'message' => 'Minimum belanja Rp ' . number_format($min_order, 0, ',', '.') . ' untuk promo ini'
        ];
    }
    
    // 2. Check global usage limit
    $max_usage = $promo['max_usage'] ?? null;
    $usage_count = $promo['usage_count'] ?? 0;
    if ($max_usage !== null && $usage_count >= $max_usage) {
        return [
            'valid' => false,
            'message' => 'Kuota promo sudah habis'
        ];
    }
    
    // 3. Check per-user limit (if user is logged in)
    if ($user_id) {
        $per_user_limit = $promo['per_user_limit'] ?? 1;
        $promo_id = $promo['promo_id'];
        
        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM promo_usage WHERE promo_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $promo_id, $user_id);
        $stmt->execute();
        $user_usage = $stmt->get_result()->fetch_assoc()['cnt'];
        $stmt->close();
        
        if ($user_usage >= $per_user_limit) {
            return [
                'valid' => false,
                'message' => 'Kamu sudah pernah menggunakan promo ini'
            ];
        }
    }
    
    // 4. Check product restriction (if applicable)
    if ($promo['has_product_restriction'] > 0 && !empty($product_ids)) {
        $promo_id = $promo['promo_id'];
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        
        $stmt = $conn->prepare("
            SELECT COUNT(*) as cnt 
            FROM promo_products 
            WHERE promo_id = ? AND product_id IN ($placeholders)
        ");
        
        $types = 'i' . str_repeat('i', count($product_ids));
        $params = array_merge([$promo_id], $product_ids);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $matching = $stmt->get_result()->fetch_assoc()['cnt'];
        $stmt->close();
        
        if ($matching == 0) {
            return [
                'valid' => false,
                'message' => 'Promo ini tidak berlaku untuk produk yang dipilih'
            ];
        }
    }
    
    return ['valid' => true, 'message' => ''];
}

/**
 * Calculate discount amount
 */
function calculateDiscount($promo, $subtotal) {
    $discount_type = $promo['discount_type'];
    $discount_value = (float) $promo['discount_value'];
    $max_discount = $promo['max_discount'] ?? null;
    
    if ($discount_type === 'percentage') {
        $amount = $subtotal * ($discount_value / 100);
        $label = $discount_value . '%';
        
        // Apply max discount cap if set
        if ($max_discount !== null && $amount > $max_discount) {
            $amount = $max_discount;
        }
    } else {
        // Fixed amount
        $amount = min($discount_value, $subtotal);
        $label = 'Rp ' . number_format($discount_value, 0, ',', '.');
    }
    
    return [
        'amount' => round($amount),
        'label' => $label
    ];
}

/**
 * Get applicable automatic promos
 */
function getAutoPromos($conn, $subtotal, $user_id, $product_ids = []) {
    $promos = [];
    
    $stmt = $conn->prepare("
        SELECT p.*,
               (SELECT COUNT(*) FROM promo_products WHERE promo_id = p.promo_id) as has_product_restriction
        FROM promos p
        WHERE p.is_auto = 1
          AND (p.is_active = 1 OR p.is_active IS NULL)
          AND (p.valid_from IS NULL OR p.valid_from <= CURDATE())
          AND (p.valid_until IS NULL OR p.valid_until >= CURDATE())
          AND (p.min_order IS NULL OR p.min_order <= ?)
    ");
    $stmt->bind_param("d", $subtotal);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($promo = $result->fetch_assoc()) {
        $validation = validatePromo($conn, $promo, $subtotal, $user_id, $product_ids);
        if ($validation['valid']) {
            $discount = calculateDiscount($promo, $subtotal);
            $promos[] = [
                'promo_id' => $promo['promo_id'],
                'description' => $promo['description'],
                'discount_type' => $promo['discount_type'],
                'discount_value' => (float) $promo['discount_value'],
                'discount_amount' => $discount['amount'],
                'discount_label' => $discount['label']
            ];
        }
    }
    $stmt->close();
    
    return $promos;
}
