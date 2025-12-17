-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               10.4.32-MariaDB - mariadb.org binary distribution
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for z_flask
CREATE DATABASE IF NOT EXISTS `z_flask` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;
USE `z_flask`;

-- Dumping structure for table z_flask.admin_logs
CREATE TABLE IF NOT EXISTS `admin_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL COMMENT 'Contoh: create_product, update_order, delete_user',
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_admin_id` (`admin_id`),
  KEY `idx_timestamp` (`timestamp`),
  KEY `idx_action` (`action`),
  CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.admin_logs: ~0 rows (approximately)
DELETE FROM `admin_logs`;

-- Dumping structure for table z_flask.bank_accounts
CREATE TABLE IF NOT EXISTS `bank_accounts` (
  `account_id` int(11) NOT NULL AUTO_INCREMENT,
  `bank_code` varchar(20) NOT NULL,
  `bank_name` varchar(100) NOT NULL,
  `account_number` varchar(50) NOT NULL,
  `account_holder` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`account_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.bank_accounts: ~5 rows (approximately)
DELETE FROM `bank_accounts`;
INSERT INTO `bank_accounts` (`account_id`, `bank_code`, `bank_name`, `account_number`, `account_holder`, `is_active`, `display_order`, `created_at`, `updated_at`) VALUES
	(1, 'BSI', 'Bank Syariah Indonesia', '7123456789', 'Z-Flask Indonesia', 1, 1, '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(2, 'BCA', 'Bank BCA', '1234567890', 'Z-Flask Indonesia', 0, 2, '2025-12-16 22:40:38', '2025-12-17 11:04:12'),
	(3, 'MANDIRI', 'Bank Mandiri', '0987654321', 'Z-Flask Indonesia', 0, 3, '2025-12-16 22:40:38', '2025-12-17 11:04:14'),
	(4, 'BNI', 'Bank BNI', '5678901234', 'Z-Flask Indonesia', 0, 4, '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(5, 'BRI', 'Bank BRI', '4321098765', 'Z-Flask Indonesia', 0, 5, '2025-12-16 22:40:38', '2025-12-16 22:40:38');

-- Dumping structure for table z_flask.blog_posts
CREATE TABLE IF NOT EXISTS `blog_posts` (
  `post_id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `konten` text NOT NULL,
  `thumbnail` varchar(500) DEFAULT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `author_id` int(11) NOT NULL,
  `views` int(11) DEFAULT 0,
  `published` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`post_id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_slug` (`slug`),
  KEY `idx_kategori` (`kategori`),
  KEY `idx_author_id` (`author_id`),
  KEY `idx_published` (`published`),
  CONSTRAINT `blog_posts_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.blog_posts: ~0 rows (approximately)
DELETE FROM `blog_posts`;

-- Dumping structure for table z_flask.carts
CREATE TABLE IF NOT EXISTS `carts` (
  `cart_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`cart_id`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.carts: ~3 rows (approximately)
DELETE FROM `carts`;
INSERT INTO `carts` (`cart_id`, `user_id`, `created_at`, `updated_at`) VALUES
	(1, 2, '2025-12-10 00:28:14', '2025-12-10 00:28:14'),
	(2, 3, '2025-12-13 20:02:05', '2025-12-13 20:02:05'),
	(3, 4, '2025-12-14 22:09:30', '2025-12-14 22:09:30');

-- Dumping structure for table z_flask.cart_items
CREATE TABLE IF NOT EXISTS `cart_items` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `subtotal` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`item_id`),
  KEY `variant_id` (`variant_id`),
  KEY `idx_cart_id` (`cart_id`),
  KEY `idx_product_id` (`product_id`),
  CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_ibfk_3` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.cart_items: ~0 rows (approximately)
DELETE FROM `cart_items`;

-- Dumping structure for table z_flask.community_gallery
CREATE TABLE IF NOT EXISTS `community_gallery` (
  `gallery_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `image_url` varchar(500) NOT NULL,
  `caption` text DEFAULT NULL,
  `status` enum('approved','pending','rejected') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`gallery_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `community_gallery_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.community_gallery: ~0 rows (approximately)
DELETE FROM `community_gallery`;

-- Dumping structure for table z_flask.ewallet_accounts
CREATE TABLE IF NOT EXISTS `ewallet_accounts` (
  `ewallet_id` int(11) NOT NULL AUTO_INCREMENT,
  `ewallet_code` varchar(20) NOT NULL,
  `ewallet_name` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ewallet_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.ewallet_accounts: ~4 rows (approximately)
DELETE FROM `ewallet_accounts`;
INSERT INTO `ewallet_accounts` (`ewallet_id`, `ewallet_code`, `ewallet_name`, `phone_number`, `account_name`, `is_active`, `display_order`, `created_at`, `updated_at`) VALUES
	(1, 'DANA', 'DANA', '081234567890', 'Z-Flask Indonesia', 1, 1, '2025-12-16 22:40:38', '2025-12-17 11:04:06'),
	(2, 'OVO', 'OVO', '081234567890', 'Z-Flask Indonesia', 1, 2, '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(3, 'GOPAY', 'GoPay', '081234567890', 'Z-Flask Indonesia', 1, 3, '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(4, 'SHOPEEPAY', 'ShopeePay', '081234567890', 'Z-Flask Indonesia', 0, 4, '2025-12-16 22:40:38', '2025-12-16 22:40:38');

-- Dumping structure for table z_flask.orders
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `kode_order` varchar(50) NOT NULL COMMENT 'Contoh: ZF-2025-00192',
  `total_belanja` int(11) NOT NULL,
  `ongkir` int(11) DEFAULT 0,
  `diskon` int(11) DEFAULT 0 COMMENT 'Nilai diskon dari promo code',
  `promo_code_id` int(11) DEFAULT NULL,
  `total_akhir` int(11) NOT NULL,
  `metode_pengiriman` varchar(100) DEFAULT NULL COMMENT 'JNE, J&T, SiCepat, dll',
  `metode_pembayaran` varchar(100) DEFAULT NULL COMMENT 'Transfer Bank, E-wallet, QRIS',
  `payment_reference` varchar(100) DEFAULT NULL,
  `payment_proof` varchar(500) DEFAULT NULL,
  `payment_confirmed_at` datetime DEFAULT NULL,
  `payment_confirmed_by` int(11) DEFAULT NULL,
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `order_status` enum('diproses','dikemas','dikirim','selesai','dibatalkan') DEFAULT 'diproses',
  `resi` varchar(100) DEFAULT NULL,
  `kurir` varchar(50) DEFAULT NULL,
  `alamat_pengiriman` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `kode_order` (`kode_order`),
  KEY `promo_code_id` (`promo_code_id`),
  KEY `alamat_pengiriman` (`alamat_pengiriman`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_kode_order` (`kode_order`),
  KEY `idx_payment_status` (`payment_status`),
  KEY `idx_order_status` (`order_status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`promo_code_id`) REFERENCES `promo_codes` (`promo_id`) ON DELETE SET NULL,
  CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`alamat_pengiriman`) REFERENCES `user_addresses` (`address_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.orders: ~1 rows (approximately)
DELETE FROM `orders`;
INSERT INTO `orders` (`order_id`, `user_id`, `kode_order`, `total_belanja`, `ongkir`, `diskon`, `promo_code_id`, `total_akhir`, `metode_pengiriman`, `metode_pembayaran`, `payment_reference`, `payment_proof`, `payment_confirmed_at`, `payment_confirmed_by`, `payment_status`, `order_status`, `resi`, `kurir`, `alamat_pengiriman`, `created_at`, `updated_at`) VALUES
	(1, 2, 'ZF-20251214-4CB336', 245400, 15000, 0, NULL, 260400, 'reguler', 'E-Wallet (Dana/GoPay/OVO)', NULL, NULL, NULL, NULL, 'failed', 'dibatalkan', NULL, NULL, NULL, '2025-12-14 09:02:22', '2025-12-17 18:40:49'),
	(2, 2, 'ZF-20251217-7C1374', 245400, 15000, 0, NULL, 260400, 'jnt', 'Transfer Bank', NULL, NULL, NULL, NULL, 'pending', 'diproses', NULL, NULL, 1, '2025-12-17 18:22:38', '2025-12-17 18:22:38'),
	(3, 2, 'ZF-20251217-C398DE', 245400, 15000, 0, NULL, 260400, 'jne', 'E-Wallet (Dana/GoPay/OVO)', NULL, 'uploads/payment_proofs/proof_ZF-20251217-C398DE_1765974075.jpeg', NULL, NULL, 'paid', 'dikemas', NULL, NULL, 1, '2025-12-17 18:23:51', '2025-12-17 19:23:02');

-- Dumping structure for table z_flask.order_items
CREATE TABLE IF NOT EXISTS `order_items` (
  `order_item_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `qty` int(11) NOT NULL,
  `harga` int(11) NOT NULL COMMENT 'Harga saat pembelian (snapshot)',
  `subtotal` int(11) NOT NULL,
  PRIMARY KEY (`order_item_id`),
  KEY `product_id` (`product_id`),
  KEY `variant_id` (`variant_id`),
  KEY `idx_order_id` (`order_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `order_items_ibfk_3` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.order_items: ~1 rows (approximately)
DELETE FROM `order_items`;
INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `variant_id`, `qty`, `harga`, `subtotal`) VALUES
	(1, 1, 1, 7, 1, 245400, 245400),
	(2, 2, 1, 7, 1, 245400, 245400),
	(3, 3, 1, 7, 1, 245400, 245400);

-- Dumping structure for table z_flask.payment_settings
CREATE TABLE IF NOT EXISTS `payment_settings` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_type` varchar(50) NOT NULL COMMENT 'bank_transfer, ewallet, qris, cod',
  `is_enabled` tinyint(1) DEFAULT 1,
  `settings_json` text DEFAULT NULL COMMENT 'JSON additional settings',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`payment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.payment_settings: ~4 rows (approximately)
DELETE FROM `payment_settings`;
INSERT INTO `payment_settings` (`payment_id`, `payment_type`, `is_enabled`, `settings_json`, `created_at`, `updated_at`) VALUES
	(1, 'bank_transfer', 1, '{"auto_verify": false}', '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(2, 'ewallet', 1, '{"auto_verify": false}', '2025-12-16 22:40:38', '2025-12-17 07:53:55'),
	(3, 'qris', 1, '{"qris_image": ""}', '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(4, 'cod', 1, '{"max_amount": 5000000}', '2025-12-16 22:40:38', '2025-12-16 22:40:38');

-- Dumping structure for table z_flask.products
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_produk` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` int(11) NOT NULL,
  `harga_diskon` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT 0,
  `kategori` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_slug` (`slug`),
  KEY `idx_kategori` (`kategori`),
  KEY `idx_harga` (`harga`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.products: ~1 rows (approximately)
DELETE FROM `products`;
INSERT INTO `products` (`product_id`, `nama_produk`, `slug`, `deskripsi`, `harga`, `harga_diskon`, `stok`, `kategori`, `created_at`, `updated_at`) VALUES
	(1, 'Z-Flask Crimson Rage', 'z-flask-crimson-rage', 'Z-Flask Crimson Rage adalah tumbler gaming premium yang dirancang untuk performa maksimal dan gaya futuristik. Hadir dengan desain agresif bernuansa tech-gaming, tumbler ini diciptakan untuk para gamer yang menginginkan kombinasi antara ketahanan, fungsi, dan estetika.\r\nMenggunakan material stainless steel berkualitas tinggi dengan teknologi vacuum insulation, Z-Flask Crimson Rage mampu menjaga suhu minuman tetap dingin hingga 8 jam dan panas hingga 6 jam. Dilengkapi dengan anti-leak system yang mencegah tumpahan saat dibawa ke mana saja.\r\nLapisan finishing matte dengan efek glow memberikan tampilan modern dan bold cocok untuk melengkapi setup gaming kamu.', 409000, 40, 20, 'Panas & Dingin,Sport', '2025-12-09 16:45:31', '2025-12-18 03:03:02'),
	(2, 'Z-Flask Titan Core', 'z-flask-titan-core', 'Tumbler paling tangguh di lini Z-Flask. Cocok untuk gamer hardcore, outdoor activity, dan penggunaan ekstrem.', 200000, NULL, 37, 'Sport', '2025-12-18 02:38:26', '2025-12-18 02:41:37'),
	(3, 'Z-Flask Phantom Lite', 'z-flask-phantom-lite', 'Minimalis, stealth, dan elegan. Cocok untuk gamer dan profesional yang menyukai tampilan clean namun tetap fungsional.', 197000, NULL, 90, 'Panas & Dingin,Mini', '2025-12-18 02:53:54', '2025-12-18 03:02:43'),
	(4, 'Z-Flask Vortex RGB', 'z-flask-vortex-rgb', 'Tumbler futuristik dengan RGB base light yang menyala mengikuti suasana gaming. Memberikan sensasi visual premium tanpa mengorbankan fungsi utama menjaga suhu minuman.', 210000, NULL, 40, 'Panas & Dingin,Mini,Aksesoris', '2025-12-18 03:02:33', '2025-12-18 03:02:33'),
	(5, 'Z-Flask Phantom Black', 'z-flask-phantom-black', 'Z-Flask Phantom Black adalah tumbler dengan desain stealth hitam matte yang menyatu sempurna dengan setup gaming profesional. Tanpa distraksi visual, fokus penuh pada performa. Tutup anti tumpah dan bodi ergonomis membuatnya ideal untuk sesi bermain panjang, dari ranked match hingga turnamen.', 150000, NULL, 32, 'Panas & Dingin,Mini', '2025-12-18 04:31:52', '2025-12-18 04:31:52');

-- Dumping structure for table z_flask.product_images
CREATE TABLE IF NOT EXISTS `product_images` (
  `image_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `image_url` varchar(500) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `display_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`image_id`),
  KEY `idx_product_id` (`product_id`),
  CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.product_images: ~3 rows (approximately)
DELETE FROM `product_images`;
INSERT INTO `product_images` (`image_id`, `product_id`, `image_url`, `is_primary`, `display_order`, `created_at`) VALUES
	(1, 1, 'uploads/products/product_1_1765273531_0.png', 1, 0, '2025-12-09 16:45:31'),
	(2, 1, 'uploads/products/product_1_1765273531_1.png', 0, 1, '2025-12-09 16:45:31'),
	(3, 1, 'uploads/products/product_1_1765273531_2.png', 0, 2, '2025-12-09 16:45:31'),
	(4, 2, 'uploads/products/product_2_1766000306_0.png', 1, 0, '2025-12-18 02:38:26'),
	(5, 3, 'uploads/products/product_3_1766001234_0.png', 1, 0, '2025-12-18 02:53:54'),
	(6, 4, 'uploads/products/product_4_1766001753_0.png', 1, 0, '2025-12-18 03:02:33'),
	(7, 4, 'uploads/products/product_4_1766001753_1.png', 0, 1, '2025-12-18 03:02:33'),
	(8, 5, 'uploads/products/product_5_1766007112_0.png', 1, 0, '2025-12-18 04:31:52');

-- Dumping structure for table z_flask.product_specifications
CREATE TABLE IF NOT EXISTS `product_specifications` (
  `spec_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `spec_type` varchar(50) NOT NULL COMMENT 'Contoh: durability, material, capacity, feature',
  `spec_label` varchar(100) NOT NULL COMMENT 'Contoh: Ultra Durable, Steel Body, 600ml',
  `spec_value` varchar(100) DEFAULT NULL COMMENT 'Nilai opsional jika perlu detail lebih',
  `icon_url` varchar(500) DEFAULT NULL COMMENT 'Path ke icon SVG/PNG',
  `display_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`spec_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_display_order` (`display_order`),
  CONSTRAINT `product_specifications_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.product_specifications: ~21 rows (approximately)
DELETE FROM `product_specifications`;
INSERT INTO `product_specifications` (`spec_id`, `product_id`, `spec_type`, `spec_label`, `spec_value`, `icon_url`, `display_order`, `created_at`) VALUES
	(46, 2, 'general', 'Material', 'Steel Body', NULL, 0, '2025-12-18 02:41:37'),
	(47, 2, 'general', 'Kapasitas', '600ml', NULL, 1, '2025-12-18 02:41:37'),
	(48, 2, 'general', 'Insulasi', 'Extreme Lock Vacuum', NULL, 2, '2025-12-18 02:41:37'),
	(49, 2, 'general', 'feature', 'Ultra Durable', NULL, 3, '2025-12-18 02:41:37'),
	(60, 4, 'general', 'Material', 'Stainless Steel 304', NULL, 0, '2025-12-18 03:02:33'),
	(61, 4, 'general', 'Kapasitas', '520', NULL, 1, '2025-12-18 03:02:33'),
	(62, 4, 'general', 'RGB', 'LED Base', NULL, 2, '2025-12-18 03:02:33'),
	(63, 4, 'general', 'Tahan Suhu', 'Panas 10 jam & Dingin 8 jam', NULL, 3, '2025-12-18 03:02:33'),
	(64, 3, 'general', 'Material', 'Stainless Steel 304', NULL, 0, '2025-12-18 03:02:43'),
	(65, 3, 'general', 'Kapasitas', '600ml', NULL, 1, '2025-12-18 03:02:43'),
	(66, 3, 'general', 'Insulasi', 'Double Wall Vacuum', NULL, 2, '2025-12-18 03:02:43'),
	(67, 3, 'general', 'feature', 'Silent Open', NULL, 3, '2025-12-18 03:02:43'),
	(68, 3, 'general', 'feature', 'Anti Tumpah', NULL, 4, '2025-12-18 03:02:43'),
	(69, 1, 'general', 'Material', 'Stainless Steel 304', NULL, 0, '2025-12-18 03:03:02'),
	(70, 1, 'general', 'Kapasitas', '600 ml', NULL, 1, '2025-12-18 03:03:02'),
	(71, 1, 'general', 'Insulasi', 'Double Wall Vacuum', NULL, 2, '2025-12-18 03:03:02'),
	(72, 1, 'general', 'Tutup', 'Screw Lid dengan Lock System', NULL, 3, '2025-12-18 03:03:02'),
	(73, 1, 'general', 'Daya Tahan Suhu', 'Panas hingga 12 jam & Dingin hingga 24 jam', NULL, 4, '2025-12-18 03:03:02'),
	(74, 1, 'general', 'Ketahanan', 'Ultra Durable', NULL, 5, '2025-12-18 03:03:02'),
	(75, 1, 'general', 'Proteksi', 'Anti Benturan', NULL, 6, '2025-12-18 03:03:02'),
	(76, 1, 'general', 'Grip', 'Anti Slip', NULL, 7, '2025-12-18 03:03:02');

-- Dumping structure for table z_flask.product_variants
CREATE TABLE IF NOT EXISTS `product_variants` (
  `variant_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `nama_varian` varchar(100) NOT NULL COMMENT 'Contoh: Crimson Rage, Vortex RGB, Arctic',
  `warna` varchar(50) DEFAULT NULL COMMENT 'Contoh: Red/Black, Blue, White',
  `image_url` varchar(500) DEFAULT NULL,
  `stok` int(11) DEFAULT 0,
  `harga_override` int(11) DEFAULT NULL COMMENT 'Override harga jika varian punya harga berbeda',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`variant_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_stok` (`stok`),
  CONSTRAINT `product_variants_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.product_variants: ~3 rows (approximately)
DELETE FROM `product_variants`;
INSERT INTO `product_variants` (`variant_id`, `product_id`, `nama_varian`, `warna`, `image_url`, `stok`, `harga_override`, `created_at`) VALUES
	(7, 1, 'Hijau', '', 'uploads/products/product_1_1765273531_1.png', 32, 409000, '2025-12-09 18:00:54'),
	(8, 1, 'Biru', '', 'uploads/products/product_1_1765273531_0.png', 13, 409000, '2025-12-09 18:00:54'),
	(9, 1, 'Merah', '', 'uploads/products/product_1_1765273531_2.png', 29, 409000, '2025-12-09 18:00:54'),
	(10, 4, 'Blue RGB', '', 'uploads/products/product_4_1766001753_0.png', 18, 210000, '2025-12-18 03:02:33'),
	(11, 4, 'Red RGB', '', 'uploads/products/product_4_1766001753_1.png', 16, 210000, '2025-12-18 03:02:33');

-- Dumping structure for table z_flask.promos
CREATE TABLE IF NOT EXISTS `promos` (
  `promo_id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `min_order` int(11) DEFAULT 0,
  `max_discount` int(11) DEFAULT NULL,
  `max_usage` int(11) DEFAULT NULL,
  `usage_count` int(11) DEFAULT 0,
  `per_user_limit` int(11) DEFAULT 1,
  `is_auto` tinyint(1) DEFAULT 0,
  `valid_from` date DEFAULT NULL,
  `valid_until` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`promo_id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.promos: ~1 rows (approximately)
DELETE FROM `promos`;
INSERT INTO `promos` (`promo_id`, `code`, `description`, `discount_type`, `discount_value`, `min_order`, `max_discount`, `max_usage`, `usage_count`, `per_user_limit`, `is_auto`, `valid_from`, `valid_until`, `is_active`, `created_at`) VALUES
	(1, 'ZFLASK20', 'Diskon 20% untuk semua produk Z-Flask. Berlaku 1x per akun, minimum pembelian Rp300.000. Tidak bisa digabung dengan promo lain.', 'percentage', 20.00, 300000, NULL, NULL, 0, 1, 0, '2025-12-14', '2025-12-31', 1, '2025-12-14 01:23:43');

-- Dumping structure for table z_flask.promo_categories
CREATE TABLE IF NOT EXISTS `promo_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `promo_id` int(11) NOT NULL,
  `kategori` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_promo_category` (`promo_id`,`kategori`),
  KEY `idx_promo_id` (`promo_id`),
  CONSTRAINT `promo_categories_ibfk_1` FOREIGN KEY (`promo_id`) REFERENCES `promos` (`promo_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.promo_categories: ~0 rows (approximately)
DELETE FROM `promo_categories`;

-- Dumping structure for table z_flask.promo_codes
CREATE TABLE IF NOT EXISTS `promo_codes` (
  `promo_id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) NOT NULL COMMENT 'Contoh: ZFLASH20',
  `deskripsi` varchar(255) DEFAULT NULL,
  `tipe` enum('percentage','fixed') NOT NULL COMMENT 'percentage = persen, fixed = nominal tetap',
  `value` int(11) NOT NULL COMMENT 'Nilai diskon: jika percentage maka 20 = 20%, jika fixed maka 50000 = Rp50.000',
  `min_order` int(11) DEFAULT 0 COMMENT 'Minimal belanja untuk gunakan promo',
  `berlaku_mulai` date DEFAULT NULL,
  `berlaku_sampai` date DEFAULT NULL,
  `max_usage` int(11) DEFAULT NULL COMMENT 'Maksimal penggunaan, NULL = unlimited',
  `usage_count` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`promo_id`),
  UNIQUE KEY `kode` (`kode`),
  KEY `idx_kode` (`kode`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.promo_codes: ~0 rows (approximately)
DELETE FROM `promo_codes`;

-- Dumping structure for table z_flask.promo_products
CREATE TABLE IF NOT EXISTS `promo_products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `promo_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_promo_product` (`promo_id`,`product_id`),
  KEY `product_id` (`product_id`),
  KEY `idx_promo_id` (`promo_id`),
  CONSTRAINT `promo_products_ibfk_1` FOREIGN KEY (`promo_id`) REFERENCES `promos` (`promo_id`) ON DELETE CASCADE,
  CONSTRAINT `promo_products_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.promo_products: ~0 rows (approximately)
DELETE FROM `promo_products`;

-- Dumping structure for table z_flask.promo_usage
CREATE TABLE IF NOT EXISTS `promo_usage` (
  `usage_id` int(11) NOT NULL AUTO_INCREMENT,
  `promo_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `discount_amount` int(11) DEFAULT 0 COMMENT 'Jumlah diskon yang didapat',
  `used_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`usage_id`),
  KEY `order_id` (`order_id`),
  KEY `idx_promo_user` (`promo_id`,`user_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_used_at` (`used_at`),
  CONSTRAINT `promo_usage_ibfk_1` FOREIGN KEY (`promo_id`) REFERENCES `promos` (`promo_id`) ON DELETE CASCADE,
  CONSTRAINT `promo_usage_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `promo_usage_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.promo_usage: ~0 rows (approximately)
DELETE FROM `promo_usage`;

-- Dumping structure for table z_flask.shipping_methods
CREATE TABLE IF NOT EXISTS `shipping_methods` (
  `shipping_id` int(11) NOT NULL AUTO_INCREMENT,
  `courier_code` varchar(20) NOT NULL,
  `courier_name` varchar(100) NOT NULL,
  `services` text DEFAULT NULL COMMENT 'JSON array of enabled services',
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`shipping_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.shipping_methods: ~5 rows (approximately)
DELETE FROM `shipping_methods`;
INSERT INTO `shipping_methods` (`shipping_id`, `courier_code`, `courier_name`, `services`, `is_active`, `display_order`, `created_at`, `updated_at`) VALUES
	(1, 'jne', 'JNE', '["REG", "YES", "OKE"]', 1, 1, '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(2, 'jnt', 'J&T Express', '["EZ", "REG"]', 1, 2, '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(3, 'sicepat', 'SiCepat', '["REG", "BEST"]', 1, 3, '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(4, 'anteraja', 'AnterAja', '["REG"]', 0, 4, '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(5, 'cod', 'COD (Bayar di Tempat)', '["COD"]', 1, 5, '2025-12-16 22:40:38', '2025-12-16 22:40:38');

-- Dumping structure for table z_flask.shipping_updates
CREATE TABLE IF NOT EXISTS `shipping_updates` (
  `update_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `status` varchar(255) NOT NULL COMMENT 'Contoh: Kurir mengambil paket, Paket dalam perjalanan',
  `keterangan` text DEFAULT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`update_id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_timestamp` (`timestamp`),
  CONSTRAINT `shipping_updates_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.shipping_updates: ~0 rows (approximately)
DELETE FROM `shipping_updates`;

-- Dumping structure for table z_flask.store_settings
CREATE TABLE IF NOT EXISTS `store_settings` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.store_settings: ~7 rows (approximately)
DELETE FROM `store_settings`;
INSERT INTO `store_settings` (`setting_id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
	(1, 'store_name', 'Z-Flask Indonesia', '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(2, 'store_email', 'support@z-flask.id', '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(3, 'store_phone', '+62 85158925502', '2025-12-16 22:40:38', '2025-12-17 10:52:19'),
	(4, 'store_whatsapp', '+62 85158925502', '2025-12-16 22:40:38', '2025-12-17 10:52:19'),
	(5, 'store_address', 'Jl. Suasa Raya, Mabar Hilir, Kec. Medan Deli, Kota Medan, Sumatera Utara 20241', '2025-12-16 22:40:38', '2025-12-17 10:52:19'),
	(6, 'komerce_api_key', '', '2025-12-16 22:40:38', '2025-12-16 22:40:38'),
	(7, 'komerce_api_secret', '', '2025-12-16 22:40:38', '2025-12-16 22:40:38');

-- Dumping structure for table z_flask.users
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `facebook_id` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `avatar_url` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_google_id` (`google_id`),
  KEY `idx_facebook_id` (`facebook_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.users: ~4 rows (approximately)
DELETE FROM `users`;
INSERT INTO `users` (`user_id`, `nama`, `email`, `google_id`, `facebook_id`, `password`, `phone`, `tanggal_lahir`, `jenis_kelamin`, `role`, `avatar_url`, `created_at`, `updated_at`) VALUES
	(1, 'Fitzan Ashari', 'admin@gmail.com', NULL, NULL, '$2y$10$0iZMuPR3uIwrl0ct8quFv.VcvU4mWFAMXaJQCLQoiqDM8M53xUR1O', NULL, NULL, NULL, 'admin', NULL, '2025-11-26 22:17:34', '2025-11-26 22:17:34'),
	(2, 'Fitzan Art', 'fitzanashari@gmail.com', NULL, NULL, '$2y$10$OTZkbeWlJz.QBQ12OKe6j.B/FLJGlp4KcHKQp85X5U46VZlCVZdxu', '', NULL, 'L', 'user', 'uploads/avatars/avatar_2_1765335117.png', '2025-12-10 00:27:44', '2025-12-10 09:51:57'),
	(3, 'Test User', 'test@test.com', NULL, NULL, '$2y$10$hy0h/ltI0VGOyMY9Lg2n1uSdBqu/EAGoyvGNsf7GlpdtN0tF.wpiK', NULL, NULL, NULL, 'user', NULL, '2025-12-13 20:01:47', '2025-12-13 20:01:47'),
	(4, 'FITZAN ASHARI', 'fitzanashari@students.polmed.ac.id', '101047214704259075698', NULL, NULL, NULL, NULL, NULL, 'user', 'https://lh3.googleusercontent.com/a/ACg8ocLdfMvOigi591n14nxY64LiyPYM6xUtqBa1aTLZ6G6FUW7wfQ=s96-c', '2025-12-14 22:09:29', '2025-12-14 22:09:29');

-- Dumping structure for table z_flask.user_addresses
CREATE TABLE IF NOT EXISTS `user_addresses` (
  `address_id` int(11) NOT NULL AUTO_INCREMENT,
  `label` varchar(50) DEFAULT 'Rumah',
  `nama_penerima` varchar(100) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `alamat` text NOT NULL,
  `provinsi` varchar(100) NOT NULL,
  `kota` varchar(100) NOT NULL,
  `kecamatan` varchar(100) NOT NULL,
  `kelurahan` varchar(100) DEFAULT '',
  `kode_pos` varchar(10) NOT NULL,
  `catatan` text DEFAULT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  PRIMARY KEY (`address_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_is_primary` (`is_primary`),
  CONSTRAINT `user_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.user_addresses: ~2 rows (approximately)
DELETE FROM `user_addresses`;
INSERT INTO `user_addresses` (`address_id`, `label`, `nama_penerima`, `no_telepon`, `user_id`, `alamat`, `provinsi`, `kota`, `kecamatan`, `kelurahan`, `kode_pos`, `catatan`, `is_primary`, `created_at`, `latitude`, `longitude`) VALUES
	(1, 'Rumah', 'Fitzan Art', '+6281280149631', 2, 'Jln. Pancing, Psr 4, Link 6', 'Sumatera Utara', 'Kota Medan', 'Medan Deli', 'Mabar Hilir', '20242', '', 1, '2025-12-17 17:40:26', 3.62780000, 98.69120000),
	(2, 'Test', 'Test User', '08123456', 1, 'Jl Test', 'Sumatera Utara', 'Medan', 'Medan Baru', 'Babura', '20153', '', 1, '2025-12-17 17:46:48', NULL, NULL);

-- Dumping structure for table z_flask.variant_images
CREATE TABLE IF NOT EXISTS `variant_images` (
  `variant_image_id` int(11) NOT NULL AUTO_INCREMENT,
  `variant_id` int(11) NOT NULL,
  `image_url` varchar(500) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `display_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`variant_image_id`),
  KEY `idx_variant_id` (`variant_id`),
  CONSTRAINT `variant_images_ibfk_1` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.variant_images: ~5 rows (approximately)
DELETE FROM `variant_images`;
INSERT INTO `variant_images` (`variant_image_id`, `variant_id`, `image_url`, `is_primary`, `display_order`, `created_at`) VALUES
	(1, 7, 'uploads/products/product_1_1765273531_1.png', 1, 0, '2025-12-09 23:09:34'),
	(2, 8, 'uploads/products/product_1_1765273531_0.png', 1, 0, '2025-12-09 23:09:34'),
	(3, 9, 'uploads/products/product_1_1765273531_2.png', 1, 0, '2025-12-09 23:09:34'),
	(7, 7, 'uploads/products/variant_7_1765326796_0.png', 0, 1, '2025-12-10 07:33:16'),
	(8, 7, 'uploads/products/variant_7_1765326796_1.png', 0, 2, '2025-12-10 07:33:16'),
	(9, 10, 'uploads/products/product_4_1766001753_0.png', 1, 0, '2025-12-18 03:02:33'),
	(10, 11, 'uploads/products/product_4_1766001753_1.png', 1, 0, '2025-12-18 03:02:33');

-- Dumping structure for table z_flask.wishlists
CREATE TABLE IF NOT EXISTS `wishlists` (
  `wishlist_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`wishlist_id`),
  UNIQUE KEY `unique_wishlist` (`user_id`,`product_id`),
  KEY `product_id` (`product_id`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `wishlists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `wishlists_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table z_flask.wishlists: ~0 rows (approximately)
DELETE FROM `wishlists`;

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
