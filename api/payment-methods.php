<?php
/**
 * Payment Methods API
 * Returns available payment methods based on admin settings
 */

require_once '../config/database.php';

header('Content-Type: application/json');

$conn = getDBConnection();

// Get enabled payment types
$enabledPayments = [];
$result = $conn->query("SELECT * FROM payment_settings WHERE is_enabled = 1");
while ($row = $result->fetch_assoc()) {
    $enabledPayments[$row['payment_type']] = json_decode($row['settings_json'] ?? '{}', true);
}

$response = [
    'success' => true,
    'payment_methods' => []
];

// Bank Transfer
if (isset($enabledPayments['bank_transfer'])) {
    $banks = [];
    $result = $conn->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY display_order");
    while ($row = $result->fetch_assoc()) {
        $banks[] = [
            'id' => $row['account_id'],
            'code' => $row['bank_code'],
            'name' => $row['bank_name'],
            'account_number' => $row['account_number'],
            'account_holder' => $row['account_holder']
        ];
    }
    if (!empty($banks)) {
        $response['payment_methods'][] = [
            'type' => 'bank_transfer',
            'label' => 'Transfer Bank',
            'icon' => 'fa-university',
            'banks' => $banks
        ];
    }
}

// E-Wallet
if (isset($enabledPayments['ewallet'])) {
    $ewallets = [];
    $result = $conn->query("SELECT * FROM ewallet_accounts WHERE is_active = 1 ORDER BY display_order");
    while ($row = $result->fetch_assoc()) {
        $ewallets[] = [
            'id' => $row['ewallet_id'],
            'code' => $row['ewallet_code'],
            'name' => $row['ewallet_name'],
            'phone_number' => $row['phone_number'],
            'account_name' => $row['account_name']
        ];
    }
    if (!empty($ewallets)) {
        $response['payment_methods'][] = [
            'type' => 'ewallet',
            'label' => 'E-Wallet',
            'icon' => 'fa-wallet',
            'ewallets' => $ewallets
        ];
    }
}

// QRIS
if (isset($enabledPayments['qris'])) {
    $qrisImage = $enabledPayments['qris']['qris_image'] ?? '';
    $response['payment_methods'][] = [
        'type' => 'qris',
        'label' => 'QRIS',
        'icon' => 'fa-qrcode',
        'qris_image' => $qrisImage
    ];
}

// COD
if (isset($enabledPayments['cod'])) {
    $maxAmount = $enabledPayments['cod']['max_amount'] ?? 5000000;
    $response['payment_methods'][] = [
        'type' => 'cod',
        'label' => 'Bayar di Tempat (COD)',
        'icon' => 'fa-hand-holding-usd',
        'max_amount' => $maxAmount
    ];
}

echo json_encode($response);
$conn->close();
