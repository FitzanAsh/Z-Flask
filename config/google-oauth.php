<?php
/**
 * Google OAuth 2.0 Configuration
 * 
 * IMPORTANT: Do not commit this file to public repositories!
 */

return [
    'client_id' => '899936575923-qj3a9vv3taj6n2psv8tgrk82vtb0fn1p.apps.googleusercontent.com',
    'client_secret' => 'YOUR_CLIENT_SECRET_HERE',
    'redirect_uri' => 'http://localhost/Z-Flask/auth/google-callback.php',
    'auth_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
    'token_url' => 'https://oauth2.googleapis.com/token',
    'userinfo_url' => 'https://www.googleapis.com/oauth2/v2/userinfo',
    'scopes' => 'email profile'
];
