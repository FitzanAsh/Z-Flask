<?php
/**
 * Vouchers API - Get available vouchers for cart sidebar
 * 
 * GET /api/vouchers.php?subtotal=100000 - Get all available vouchers
 */

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$conn = getDBConnection();
$subtotal = (float) ($_GET['subtotal'] ?? 0);
$user_id = $_SESSION['user_id'] ?? null;

// Get all active promos
$sql = "SELECT 
            promo_id,
            code,
            description,
            discount_type,
            discount_value,
            min_order,
            max_discount,
            per_user_limit,
            is_auto,
            DATE_FORMAT(valid_until, '%d %M %Y') as valid_until
        FROM promos 
        WHERE (is_active = 1 OR is_active IS NULL)
          AND (valid_from IS NULL OR valid_from <= CURDATE())
          AND (valid_until IS NULL OR valid_until >= CURDATE())
        ORDER BY min_order ASC";

$result = $conn->query($sql);
$vouchers = [];

while ($row = $result->fetch_assoc()) {
    // Calculate discount label
    if ($row['discount_type'] === 'percentage') {
        $discount_label = $row['discount_value'] . '%';
        if ($row['max_discount']) {
            $discount_label .= ' (max Rp' . number_format($row['max_discount'], 0, ',', '.') . ')';
        }
    } else {
        $discount_label = 'Rp ' . number_format($row['discount_value'], 0, ',', '.');
    }
    
    // Generate title - Eiger Style (Short & Punchy)
    // Format: [CODE] Label or Description if short
    if ($row['description'] && strlen($row['description']) < 30) {
        $title = $row['description'];
    } else {
        if ($row['is_auto']) {
            $title = '[AUTO] ' . $discount_label;
        } else {
            // E.g. [ZFLASK20] Diskon 20%
            $title = '[' . $row['code'] . '] Diskon ' . $discount_label;
        }
    }
    
    // Check user usage if logged in
    $can_use = true;
    if ($user_id && $row['per_user_limit']) {
        $usage_check = $conn->prepare("SELECT COUNT(*) as cnt FROM promo_usage WHERE promo_id = ? AND user_id = ?");
        $usage_check->bind_param("ii", $row['promo_id'], $user_id);
        $usage_check->execute();
        $usage = $usage_check->get_result()->fetch_assoc()['cnt'];
        $usage_check->close();
        
        if ($usage >= $row['per_user_limit']) {
            $can_use = false;
        }
    }
    
    if ($can_use) {
        $vouchers[] = [
            'promo_id' => $row['promo_id'],
            'code' => $row['code'],
            'title' => $title,
            'discount_type' => $row['discount_type'],
            'discount_value' => (float) $row['discount_value'],
            'discount_label' => $discount_label,
            'min_order' => (int) $row['min_order'],
            'max_discount' => $row['max_discount'] ? (int) $row['max_discount'] : null,
            'is_auto' => (bool) $row['is_auto'],
            'valid_until' => $row['valid_until'],
            'is_eligible' => $subtotal >= $row['min_order']
        ];
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'subtotal' => $subtotal,
    'vouchers' => $vouchers
]);
