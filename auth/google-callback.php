<?php
/**
 * Google OAuth Callback Handler
 * Handles the response from Google after user authorization
 */
session_start();

require_once __DIR__ . '/../config/database.php';
$config = require __DIR__ . '/../config/google-oauth.php';

// Error handling
if (isset($_GET['error'])) {
    header('Location: ../login.php?error=google_denied');
    exit;
}

// Verify state token (CSRF protection)
if (!isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    header('Location: ../login.php?error=invalid_state');
    exit;
}
unset($_SESSION['oauth_state']);

// Check for authorization code
if (!isset($_GET['code'])) {
    header('Location: ../login.php?error=no_code');
    exit;
}

$code = $_GET['code'];

// Exchange authorization code for access token
$token_data = [
    'code' => $code,
    'client_id' => $config['client_id'],
    'client_secret' => $config['client_secret'],
    'redirect_uri' => $config['redirect_uri'],
    'grant_type' => 'authorization_code'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $config['token_url']);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

$token_response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    error_log('Google OAuth token error: ' . $token_response);
    header('Location: ../login.php?error=token_failed');
    exit;
}

$token = json_decode($token_response, true);
$access_token = $token['access_token'] ?? null;

if (!$access_token) {
    header('Location: ../login.php?error=no_token');
    exit;
}

// Get user info from Google
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $config['userinfo_url']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);

$userinfo_response = curl_exec($ch);
curl_close($ch);

$google_user = json_decode($userinfo_response, true);

if (!isset($google_user['id']) || !isset($google_user['email'])) {
    error_log('Google OAuth userinfo error: ' . $userinfo_response);
    header('Location: ../login.php?error=userinfo_failed');
    exit;
}

// Extract user data from Google
$google_id = $google_user['id'];
$email = $google_user['email'];
$name = $google_user['name'] ?? explode('@', $email)[0];
$avatar = $google_user['picture'] ?? null;

// Database connection
$conn = getDBConnection();

// Check if user exists by google_id or email
$stmt = $conn->prepare("SELECT * FROM users WHERE google_id = ? OR email = ? LIMIT 1");
$stmt->bind_param("ss", $google_id, $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($user) {
    // Existing user - update google_id if not set
    if (empty($user['google_id'])) {
        $update_stmt = $conn->prepare("UPDATE users SET google_id = ?, avatar_url = COALESCE(avatar_url, ?) WHERE user_id = ?");
        $update_stmt->bind_param("ssi", $google_id, $avatar, $user['user_id']);
        $update_stmt->execute();
        $update_stmt->close();
    }
    
    $user_id = $user['user_id'];
    $user_name = $user['nama'];
} else {
    // New user - create account
    $insert_stmt = $conn->prepare("INSERT INTO users (nama, email, google_id, avatar_url, created_at) VALUES (?, ?, ?, ?, NOW())");
    $insert_stmt->bind_param("ssss", $name, $email, $google_id, $avatar);
    $insert_stmt->execute();
    $user_id = $conn->insert_id;
    $user_name = $name;
    $insert_stmt->close();
}

$conn->close();

// Set session
$_SESSION['user_id'] = $user_id;
$_SESSION['user_name'] = $user_name;
$_SESSION['is_admin'] = false;

// Redirect to home or intended page
$redirect_to = $_SESSION['redirect_after_login'] ?? '../index.php';
unset($_SESSION['redirect_after_login']);

header('Location: ' . $redirect_to);
exit;
