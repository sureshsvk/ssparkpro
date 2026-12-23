<?php
$host = 'localhost';
$dbname = 'car_parking_db';
$username = 'root';
$password = ''; // Default XAMPP password is empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper for secure file uploads
function uploadDoc($fileInputName) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    $filename = $_FILES[$fileInputName]['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return null;
    }
    $newName = uniqid($fileInputName . '_') . '.' . $ext;
    $target = __DIR__ . '/../uploads/' . $newName;
    if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $target)) {
        return $newName;
    }
    return null;
}
?>