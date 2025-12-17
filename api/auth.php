<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

$conn = getDBConnection();

switch ($action) {
    case 'login':
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'error' => 'Email dan password harus diisi']);
            exit;
        }
        
        $stmt = $conn->prepare("SELECT user_id, nama, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                if ($user['role'] === 'admin') {
                    $_SESSION['is_admin'] = true;
                    $_SESSION['admin_id'] = $user['user_id'];
                    $_SESSION['admin_name'] = $user['nama'];
                    $_SESSION['admin_email'] = $user['email'];
                } else {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_name'] = $user['nama'];
                    $_SESSION['user_email'] = $user['email'];
                }
                echo json_encode(['success' => true, 'user' => ['name' => $user['nama']]]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Password salah']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Email tidak terdaftar']);
        }
        break;
        
    case 'register':
        $nama = trim($data['nama'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        
        if (empty($nama) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'error' => 'Semua field harus diisi']);
            exit;
        }
        
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'error' => 'Password minimal 6 karakter']);
            exit;
        }
        
        // Check if email already exists
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'error' => 'Email sudah terdaftar']);
            exit;
        }
        
        // Create user
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'user')");
        $stmt->bind_param("sss", $nama, $email, $hashed);
        
        if ($stmt->execute()) {
            // Auto login after register
            $user_id = $conn->insert_id;
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $nama;
            $_SESSION['user_email'] = $email;
            
            echo json_encode(['success' => true, 'user' => ['name' => $nama]]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Gagal membuat akun']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}

$conn->close();
