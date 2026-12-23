<?php
require_once 'config/db.php';
require_once 'config/notify.php';

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_enquiry'])) {
    $name         = trim($_POST['customer_name'] ?? '');
    $phone        = preg_replace('/[^0-9+]/', '', trim($_POST['contact_no'] ?? ''));
    $vehicle_no   = strtoupper(trim($_POST['vehicle_no'] ?? ''));
    $vehicle_type = trim($_POST['vehicle_type'] ?? 'Car / SUV');
    $rental_type  = trim($_POST['rental_type'] ?? 'Monthly');
    $pref_date    = !empty($_POST['preferred_date']) ? $_POST['preferred_date'] : date('Y-m-d');
    $message      = trim($_POST['message'] ?? '');

    if ($name && $phone) {
        $stmt = $pdo->prepare("
            INSERT INTO enquiries (customer_name, contact_no, vehicle_no, vehicle_type, rental_type, preferred_date, message)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $phone, $vehicle_no, $vehicle_type, $rental_type, $pref_date, $message]);

        // Clean phone number for tel: and WhatsApp links
        $telNumber = $phone;
        $waNumber  = (strlen($phone) === 10) ? '91' . $phone : ltrim($phone, '+');

        $alertBody = "Name: {$name}\n"
                   . "Phone: {$phone}\n"
                   . "Vehicle: {$vehicle_type}" . ($vehicle_no ? " ({$vehicle_no})" : "") . "\n"
                   . "Plan: {$rental_type} | From: {$pref_date}\n"
                   . ($message ? "Note: {$message}" : "");

        // One-tap Call & WhatsApp buttons directly on the notification
        $actions = "view, Call Now, tel:{$telNumber}; view, WhatsApp, https://wa.me/{$waNumber}";

        sendOwnerAlert(
            "New Parking Enquiry: {$name}",
            $alertBody,
            'high',
            'incoming_envelope,telephone_receiver',
            $actions
        );

        $success = true;
    } else {
        $error = 'Please enter your name and mobile number.';
    }
}

$availableCount = $pdo->query("SELECT COUNT(*) FROM parking_slots WHERE is_available = 1")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parking Enquiry - ParkPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); min-height: 100vh; }
        .enquiry-card { max-width: 520px; border: none; border-radius: 18px; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">

<div class="card enquiry-card shadow-lg w-100 bg-white overflow-hidden">
    <div class="bg-primary text-white p-4 text-center">
        <i class="bi bi-car-front-fill display-5"></i>
        <h3 class="fw-bold mt-2 mb-1">ParkPro Parking Enquiry</h3>
        <p class="mb-2 opacity-75 small">Book your safe car parking slot in seconds</p>
        <span class="badge bg-light text-primary rounded-pill px-3 py-2">
            <i class="bi bi-check-circle-fill text-success me-1"></i><?= $availableCount ?> Slots Currently Available
        </span>
    </div>

    <div class="card-body p-4">
        <?php if ($success): ?>
            <div class="text-center py-4">
                <i class="bi bi-check-circle-fill text-success display-3"></i>
                <h4 class="fw-bold mt-3">Enquiry Sent!</h4>
                <p class="text-muted">Thank you. Our team has received your alert and will call you shortly.</p>
                <a href="enquiry.php" class="btn btn-outline-primary rounded-pill px-4 mt-2">Submit Another Enquiry</a>
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Full Name *</label>
                    <input type="text" name="customer_name" class="form-control form-control-lg" placeholder="Enter your name" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Mobile Number *</label>
                    <input type="tel" name="contact_no" class="form-control form-control-lg" placeholder="10-digit mobile number" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Vehicle Type</label>
                        <select name="vehicle_type" class="form-select">
                            <option value="Car / Hatchback">Car / Hatchback</option>
                            <option value="Sedan">Sedan</option>
                            <option value="SUV / MUV">SUV / MUV</option>
                            <option value="Van / Other">Van / Other</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Rental Plan</label>
                        <select name="rental_type" class="form-select">
                            <option value="Monthly">Monthly</option>
                            <option value="Weekly">Weekly</option>
                            <option value="Daily">Daily</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Vehicle No (Optional)</label>
                        <input type="text" name="vehicle_no" class="form-control text-uppercase" placeholder="TN-67-AB-1234">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Start Date</label>
                        <input type="date" name="preferred_date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Message / Requirement</label>
                    <textarea name="message" class="form-control" rows="2" placeholder="Covered slot, EV charging, timing, etc."></textarea>
                </div>

                <button type="submit" name="submit_enquiry" class="btn btn-primary btn-lg w-100 fw-semibold rounded-3">
                    <i class="bi bi-send-fill me-2"></i>Send Enquiry
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>