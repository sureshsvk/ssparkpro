<?php
require_once __DIR__ . '/../config/auth.php';
requireLogin();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParkPro - Car Parking Management</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- DataTables Bootstrap 5 CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background: #1e293b; color: #fff; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 4px 10px; font-weight: 500; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #3b82f6; color: #fff; }
        .sidebar .nav-link i { margin-right: 10px; font-size: 1.1rem; }
        .stat-card { border: none; border-radius: 14px; transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-3px); }
        .slot-box {
            border-radius: 12px; padding: 16px 10px; text-align: center; cursor: pointer;
            transition: all 0.2s; border: 2px solid transparent; font-weight: 700;
        }
        .slot-box:hover { transform: scale(1.05); box-shadow: 0 6px 15px rgba(0,0,0,0.12); }
        .slot-available { background: #dcfce7; color: #166534; border-color: #86efac; }
        .slot-occupied { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .badge-monthly { background-color: #6366f1; }
        .badge-weekly { background-color: #0ea5e9; }
        .badge-daily { background-color: #f59e0b; color: #000; }
        @media (max-width: 767.98px) {
            .sidebar { min-height: auto; }
        }
    </style>
</head>
<body>

<!-- Mobile Navbar -->
<nav class="navbar navbar-dark bg-dark d-md-none sticky-top shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-car-front-fill text-primary me-2"></i>ParkPro</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
            <span class="navbar-toggler-icon"></span>
        </button>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <!-- Desktop Sidebar -->
        <nav class="col-md-3 col-lg-2 d-none d-md-block sidebar p-0 pt-3 shadow">
            <div class="px-3 mb-4">
                <h4 class="fw-bold mb-0"><i class="bi bi-car-front-fill text-primary me-2"></i>ParkPro</h4>
                <small class="text-secondary">Parking Management</small>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link <?= $currentPage=='index.php'?'active':'' ?>" href="index.php"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage=='slots.php'?'active':'' ?>" href="slots.php"><i class="bi bi-grid-3x3-gap-fill"></i>Parking Slots</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage=='categories.php'?'active':'' ?>" href="categories.php"><i class="bi bi-tags-fill"></i>Rental Categories</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage=='customers.php'?'active':'' ?>" href="customers.php"><i class="bi bi-people-fill"></i>Customer Entry</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage=='expense_categories.php'?'active':'' ?>" href="expense_categories.php"><i class="bi bi-list-ul"></i>Expense Categories</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage=='expenses.php'?'active':'' ?>" href="expenses.php"><i class="bi bi-wallet2"></i>Expenses Entry</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentPage=='reports.php'?'active':'' ?>" href="reports.php"><i class="bi bi-bar-chart-fill"></i>Reports</a></li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage=='enquiries.php'?'active':'' ?>" href="enquiries.php">
                        <i class="bi bi-telephone-inbound-fill"></i>Enquiries
                    </a>
                </li>                
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage=='payments.php'?'active':'' ?>" href="payments.php">
                        <i class="bi bi-cash-coin"></i>Payments
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage=='ledger.php'?'active':'' ?>" href="ledger.php">
                        <i class="bi bi-journal-text"></i>Customer Ledger
                    </a>
                </li>
                <li class="nav-item mt-3 border-top border-secondary pt-2">
                    <a class="nav-link text-danger" href="logout.php">
                        <i class="bi bi-box-arrow-right"></i>Logout
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Mobile Offcanvas Sidebar -->
        <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="mobileSidebar">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title fw-bold"><i class="bi bi-car-front-fill text-primary me-2"></i>ParkPro</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-0">
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link text-white py-3 px-4" href="index.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link text-white py-3 px-4" href="slots.php"><i class="bi bi-grid-3x3-gap-fill me-2"></i>Parking Slots</a></li>
                    <li class="nav-item"><a class="nav-link text-white py-3 px-4" href="categories.php"><i class="bi bi-tags-fill me-2"></i>Rental Categories</a></li>
                    <li class="nav-item"><a class="nav-link text-white py-3 px-4" href="customers.php"><i class="bi bi-people-fill me-2"></i>Customer Entry</a></li>
                    <li class="nav-item"><a class="nav-link text-white py-3 px-4" href="expense_categories.php"><i class="bi bi-list-ul me-2"></i>Expense Categories</a></li>
                    <li class="nav-item"><a class="nav-link text-white py-3 px-4" href="expenses.php"><i class="bi bi-wallet2 me-2"></i>Expenses Entry</a></li>
                    <li class="nav-item"><a class="nav-link text-white py-3 px-4" href="reports.php"><i class="bi bi-bar-chart-fill me-2"></i>Reports</a></li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage=='enquiries.php'?'active':'' ?>" href="enquiries.php">
                            <i class="bi bi-telephone-inbound-fill"></i>Enquiries
                        </a>
                    </li>                   
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage=='payments.php'?'active':'' ?>" href="payments.php">
                            <i class="bi bi-cash-coin"></i>Payments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage=='ledger.php'?'active':'' ?>" href="ledger.php">
                            <i class="bi bi-journal-text"></i>Customer Ledger
                        </a>
                    </li>
                     <li class="nav-item mt-3 border-top border-secondary pt-2">
                        <a class="nav-link text-danger" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Main Content Area -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">