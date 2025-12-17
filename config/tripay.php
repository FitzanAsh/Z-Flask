<?php
/**
 * Tripay Payment Gateway Configuration
 * Get your credentials from: https://tripay.co.id/member/merchant
 * 
 * Documentation: https://tripay.co.id/developer
 */

return [
    // IMPORTANT: Replace with your actual credentials
    'merchant_code' => 'YOUR_MERCHANT_CODE',
    'api_key' => 'YOUR_API_KEY',
    'private_key' => 'YOUR_PRIVATE_KEY',
    
    // Sandbox mode for testing (no real money)
    'sandbox_mode' => true,
    
    // API URLs
    'production_url' => 'https://tripay.co.id/api',
    'sandbox_url' => 'https://tripay.co.id/api-sandbox',
    
    // Default callback URL (update with your domain)
    'callback_url' => 'http://localhost/Z-Flask/api/webhook-tripay.php',
    'return_url' => 'http://localhost/Z-Flask/payment-success.php',
    
    // QRIS & Payment Channels
    'channels' => [
        'QRIS' => 'QRIS (Semua E-Wallet)',
        'QRISC' => 'QRIS (Customizable)',
        'BRIVA' => 'BRI Virtual Account',
        'BNIVA' => 'BNI Virtual Account', 
        'MANDIRIVA' => 'Mandiri Virtual Account',
        'BCAVA' => 'BCA Virtual Account',
        'OVO' => 'OVO',
        'DANA' => 'DANA',
        'SHOPEEPAY' => 'ShopeePay',
    ]
];
