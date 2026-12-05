<?php
// Both superadmin pages run this check before loading their page data.
session_start();

if (!isset($_SESSION['loggedin'], $_SESSION['user_id']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.html');
    exit;
}

require 'db.php';

// Check the signed-in account before showing or changing admin data.
$admin_id = (int) $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT IsSuperAdmin FROM users WHERE UserID = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();

// Read the role from the database so changes to access apply on the next request.
if (!$account || (int) $account['IsSuperAdmin'] !== 1) {
    http_response_code(403);
    exit('This page is only for superadmins.');
}
