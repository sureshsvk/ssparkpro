<?php
require_once '../config/db.php';
header('Content-Type: application/json');

$slotId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM parking_slots WHERE id = ?");
$stmt->execute([$slotId]);
$slot = $stmt->fetch();

if (!$slot) {
    echo json_encode(['error' => 'Slot not found']);
    exit;
}

$customer = null;
if ($slot['is_available'] == 0) {
    $cStmt = $pdo->prepare("
        SELECT c.*, rc.name AS rental_type 
        FROM customers c 
        JOIN rental_categories rc ON c.rental_category_id = rc.id
        WHERE c.slot_id = ? AND c.status = 'Active'
        ORDER BY c.id DESC LIMIT 1
    ");
    $cStmt->execute([$slotId]);
    $customer = $cStmt->fetch();
}

echo json_encode(['slot' => $slot, 'customer' => $customer]);