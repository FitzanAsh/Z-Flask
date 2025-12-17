<?php
/**
 * Payment Configuration
 * Info rekening dan metode pembayaran penjual
 */

return [
    // Informasi Penjual
    'seller_name' => 'Z-Flask Store',
    'seller_whatsapp' => '6285158925502', // Format internasional tanpa +
    
    // Metode Pembayaran
    'methods' => [
        'bank' => [
            'enabled' => true,
            'name' => 'Transfer Bank BSI',
            'bank_name' => 'Bank Syariah Indonesia (BSI)',
            'account_number' => '7300319291',
            'account_name' => 'Z-Flask Store',
            'icon' => 'fas fa-university',
            'instructions' => [
                'Buka aplikasi mobile banking atau ATM',
                'Pilih menu Transfer',
                'Masukkan nomor rekening BSI: 7300319291',
                'Masukkan nominal sesuai total pembayaran',
                'Konfirmasi dan simpan bukti transfer'
            ]
        ],
        'ewallet' => [
            'enabled' => true,
            'name' => 'E-Wallet (Dana/GoPay/OVO)',
            'phone_number' => '081280149631',
            'icon' => 'fas fa-wallet',
            'instructions' => [
                'Buka aplikasi Dana/GoPay/OVO',
                'Pilih menu Transfer/Kirim',
                'Masukkan nomor: 081280149631',
                'Masukkan nominal sesuai total pembayaran',
                'Konfirmasi dan screenshot bukti'
            ]
        ],
        'qris' => [
            'enabled' => true,
            'name' => 'QRIS (Scan QR)',
            'qr_image' => 'assets/images/qris.png', // Upload gambar QRIS Anda
            'icon' => 'fas fa-qrcode',
            'instructions' => [
                'Buka aplikasi e-wallet atau mobile banking',
                'Pilih menu Scan QR / QRIS',
                'Scan kode QR yang ditampilkan',
                'Masukkan nominal sesuai total pembayaran',
                'Konfirmasi dan screenshot bukti'
            ]
        ]
    ],
    
    // WhatsApp Template Message
    'wa_template' => "Halo Z-Flask! 👋\n\nSaya ingin konfirmasi pembayaran:\n\n📦 *Order ID*: {order_id}\n💰 *Total*: Rp {total}\n💳 *Metode*: {method}\n\nBukti transfer sudah saya upload di website.\n\nMohon diproses ya. Terima kasih! 🙏"
];
