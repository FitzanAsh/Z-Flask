<?php
/**
 * Google OAuth Login - Redirect to Google
 */
session_start();

$config = require_once __DIR__ . '/../config/google-oauth.php';

// Generate state token for CSRF protection
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

// Build authorization URL
$params = [
    'client_id' => $config['client_id'],
    'redirect_uri' => $config['redirect_uri'],
    'response_type' => 'code',
    'scope' => $config['scopes'],
    'state' => $state,
    'access_type' => 'online',
    'prompt' => 'select_account'
];

$auth_url = $config['auth_url'] . '?' . http_build_query($params);

// Redirect to Google
header('Location: ' . $auth_url);
exit;
