<?php
require_once '../config/database.php';

// Destroy session and redirect to main login
session_destroy();
header('Location: ../login');
exit;
?>
