<?php
/**
 * Komerce API Configuration
 * Get your API key from: https://dashboard.komerce.id
 * 
 * Shipping Cost API Documentation:
 * https://api.komerce.id/api/documentation
 */

return [
    // API Keys from Komerce dashboard
    'shipping_cost_api_key' => '5GQpiH8A32c6d41fcbc71829xbJ3TBmO',
    'shipping_delivery_api_key' => 'NSXCZ5gb32c6d41fcbc7182949U6btu3',
    
    // API Base URLs
    'base_url' => 'https://rajaongkir.komerce.id/api/v1',
    
    // Use sandbox mode for testing (set to false for production)
    'sandbox_mode' => false,
    
    // Supported couriers (can be extended)
    'couriers' => [
        'jne' => 'JNE',
        'jnt' => 'J&T Express',
        'sicepat' => 'SiCepat',
        'pos' => 'POS Indonesia',
        'tiki' => 'TIKI',
        'anteraja' => 'AnterAja',
        'ninja' => 'Ninja Express',
    ]
];
