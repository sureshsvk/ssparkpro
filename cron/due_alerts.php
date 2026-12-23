<?php
// cron/due_alerts.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/notify.php';

// 1. Find all active customers with pending dues
$dueCustomers = $pdo->query("
    SELECT c.vehicle_no, c.contact_no, c.in_date, ps.slot_code, rc.name AS rental_type,
           (c.rent_amount - c.discount_amount - c.paid_amount) AS due_amount
    FROM customers c
    JOIN parking_slots ps ON c.slot_id = ps.id
    JOIN rental_categories rc ON c.rental_category_id = rc.id
    WHERE c.status = 'Active'
      AND (c.rent_amount - c.discount_amount - c.paid_amount) > 0
    ORDER BY c.in_date ASC
")->fetchAll();

if (count($dueCustomers) > 0) {
    $totalDue = 0;
    $lines = [];
    foreach ($dueCustomers as $c) {
        $totalDue += $c['due_amount'];
        $lines[] = "• {$c['slot_code']} | {$c['vehicle_no']} | ₹" . number_format($c['due_amount']) . " ({$c['contact_no']})";
    }

    $message = "Total Pending: ₹" . number_format($totalDue) . "\n\n" . implode("\n", $lines);
    sendOwnerAlert(
        "Due Date Alert (" . count($dueCustomers) . " Vehicles)",
        $message,
        'high',
        'bell,rupee'
    );
}

// 2. Daily Occupancy & Profit Snapshot
$occupied  = $pdo->query("SELECT COUNT(*) FROM parking_slots WHERE is_available = 0")->fetchColumn();
$available = $pdo->query("SELECT COUNT(*) FROM parking_slots WHERE is_available = 1")->fetchColumn();
$todayCol  = $pdo->query("SELECT COALESCE(SUM(paid_amount), 0) FROM customers WHERE in_date = CURDATE()")->fetchColumn();
$todayExp  = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_date = CURDATE()")->fetchColumn();

$summary = "Occupied: {$occupied} | Free: {$available}\n"
         . "Today's Collection: ₹" . number_format($todayCol) . "\n"
         . "Today's Expenses: ₹" . number_format($todayExp);

sendOwnerAlert("Daily Parking Summary", $summary, 'low', 'bar_chart');

echo "Notifications sent successfully.";
?>