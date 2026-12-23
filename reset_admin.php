<?php
require_once 'config/db.php';

$username = 'admin';
$newPassword = 'admin123';
$hash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = ?");
$stmt->execute([$hash, $username]);

if ($stmt->rowCount() > 0) {
    echo "Success! Login with <b>admin</b> / <b>admin123</b>. Delete this file now.";
} else {
    // If admin user doesn't exist yet, insert it
    $ins = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, 'Owner', 'Admin')");
    $ins->execute([$username, $hash]);
    echo "Admin user created! Login with <b>admin</b> / <b>admin123</b>. Delete this file now.";
}
?>