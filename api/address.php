<?php
/**
 * Address API
 * GET    - Fetch user's addresses
 * POST   - Add new address
 * PUT    - Update address
 * DELETE - Remove address
 */

// CRITICAL: Suppress all errors to browser - log only
error_reporting(0);
ini_set('display_errors', 0);
ini_set('html_errors', 0);
ob_start(); // Start output buffering immediately

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

header('Content-Type: application/json');

// Debug logging
error_log("Address API called - Method: " . $_SERVER['REQUEST_METHOD']);
error_log("Session ID: " . session_id());
error_log("User ID in session: " . ($_SESSION['user_id'] ?? 'NOT SET'));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    error_log("Address API - Unauthorized: No user_id in session");
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Silakan login terlebih dahulu']);
    exit;
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Fetch all addresses for user
        $sql = "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_primary DESC, created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $addresses = [];
        while ($row = $result->fetch_assoc()) {
            $addresses[] = $row;
        }
        
        ob_end_clean();
        echo json_encode(['success' => true, 'addresses' => $addresses, 'count' => count($addresses)]);
        break;

    case 'POST':
        // Add new address
        $data = json_decode(file_get_contents('php://input'), true);
        
        $label = $data['label'] ?? 'Rumah';
        $nama_penerima = $data['nama_penerima'] ?? '';
        $no_telepon = $data['no_telepon'] ?? '';
        $alamat = $data['alamat'] ?? '';
        $provinsi = $data['provinsi'] ?? '';
        $kota = $data['kota'] ?? '';
        $kecamatan = $data['kecamatan'] ?? '';
        $kelurahan = $data['kelurahan'] ?? '';
        $kode_pos = $data['kode_pos'] ?? '';
        $catatan = $data['catatan'] ?? '';
        $is_primary = $data['is_primary'] ?? false;
        $latitude = $data['latitude'] ?? null;
        $longitude = $data['longitude'] ?? null;
        
        // Validation
        if (empty($alamat) || empty($nama_penerima)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Alamat dan nama penerima wajib diisi']);
            exit;
        }
        
        // If setting as primary, unset other primaries first
        if ($is_primary) {
            $conn->query("UPDATE user_addresses SET is_primary = 0 WHERE user_id = $user_id");
        }
        
        error_log("Attempting to insert address for user_id: $user_id");
        error_log("Data: label=$label, nama=$nama_penerima, phone=$no_telepon, kelurahan=$kelurahan");
        
        $stmt = $conn->prepare("INSERT INTO user_addresses 
            (user_id, label, nama_penerima, no_telepon, alamat, provinsi, kota, kecamatan, kelurahan, kode_pos, catatan, is_primary, latitude, longitude) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssssssidd", $user_id, $label, $nama_penerima, $no_telepon, $alamat, $provinsi, $kota, $kecamatan, $kelurahan, $kode_pos, $catatan, $is_primary, $latitude, $longitude);
        
        if ($stmt->execute()) {
            error_log("Address inserted successfully with ID: " . $conn->insert_id);
            ob_end_clean(); // Clear any output
            echo json_encode(['success' => true, 'message' => 'Alamat berhasil ditambahkan', 'address_id' => $conn->insert_id]);
        } else {
            error_log("Database error: " . $stmt->error . " | MySQL error: " . $conn->error);
            http_response_code(500);
            ob_end_clean(); // Clear any output
            echo json_encode(['success' => false, 'message' => 'Gagal menambahkan alamat: ' . $conn->error]);
        }
        break;

    case 'PUT':
        // Update address
        $data = json_decode(file_get_contents('php://input'), true);
        $address_id = $data['address_id'] ?? null;
        
        if (!$address_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Address ID required']);
            exit;
        }
        
        // Check ownership
        $check = $conn->prepare("SELECT address_id FROM user_addresses WHERE address_id = ? AND user_id = ?");
        $check->bind_param("ii", $address_id, $user_id);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit;
        }
        
        $label = $data['label'] ?? 'Rumah';
        $nama_penerima = $data['nama_penerima'] ?? '';
        $no_telepon = $data['no_telepon'] ?? '';
        $alamat = $data['alamat'] ?? '';
        $provinsi = $data['provinsi'] ?? '';
        $kota = $data['kota'] ?? '';
        $kecamatan = $data['kecamatan'] ?? '';
        $kode_pos = $data['kode_pos'] ?? '';
        $catatan = $data['catatan'] ?? '';
        $is_primary = $data['is_primary'] ?? false;
        $latitude = $data['latitude'] ?? null;
        $longitude = $data['longitude'] ?? null;
        
        // If setting as primary, unset other primaries first
        if ($is_primary) {
            $conn->query("UPDATE user_addresses SET is_primary = 0 WHERE user_id = $user_id");
        }
        
        $stmt = $conn->prepare("UPDATE user_addresses SET 
            label = ?, nama_penerima = ?, no_telepon = ?, alamat = ?, provinsi = ?, kota = ?, kecamatan = ?, kode_pos = ?, catatan = ?, is_primary = ?, latitude = ?, longitude = ?
            WHERE address_id = ? AND user_id = ?");
        $stmt->bind_param("sssssssssiindii", $label, $nama_penerima, $no_telepon, $alamat, $provinsi, $kota, $kecamatan, $kode_pos, $catatan, $is_primary, $latitude, $longitude, $address_id, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Alamat berhasil diperbarui']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui alamat']);
        }
        break;

    case 'DELETE':
        // Delete address
        $data = json_decode(file_get_contents('php://input'), true);
        $address_id = $data['address_id'] ?? null;
        
        if (!$address_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Address ID required']);
            exit;
        }
        
        $stmt = $conn->prepare("DELETE FROM user_addresses WHERE address_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $address_id, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Alamat berhasil dihapus']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus alamat']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

$conn->close();
