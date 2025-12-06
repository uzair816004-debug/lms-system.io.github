<?php
session_start();
require_once 'config.php';

// Log the logout activity
if(isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'User Logout', 'IP: ' . $_SERVER['REMOTE_ADDR']);
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: ../index.php');
exit();
?>