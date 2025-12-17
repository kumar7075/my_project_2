<?php
session_start();
include '../includes/db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$page = 'dashboard';

// STATS (Excluding Deleted)
$pending = $conn->query("SELECT count(*) FROM properties WHERE admin_approval='pending' AND status!='deleted'")->fetch_row()[0];
$visits = $conn->query("SELECT count(*) FROM visit_requests WHERE status='pending'")->fetch_row()[0];
$active = $conn->query("SELECT count(*) FROM properties WHERE status='active' AND admin_approval='approved'")->fetch_row()[0];
$partners = $conn->query("SELECT count(*) FROM users WHERE role IN ('seller', 'broker', 'builder')")->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Dashboard | Sonthillu Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h4 class="fw-bold text-dark mb-4">Command Center</h4>
            <div class="row g-4 mb-5">
                <div class="col-md-3"><a href="all_properties.php?status=pending" class="text-decoration-none">
                    <div class="card h-100 border-start border-4 border-warning"><div class="card-body"><div class="d-flex justify-content-between align-items-center">
                        <div><h6 class="text-secondary text-uppercase small fw-bold">Pending Review</h6><h2 class="fw-bold text-dark mb-0"><?php echo $pending; ?></h2></div>
                        <div class="bg-warning bg-opacity-10 text-warning rounded p-2"><i class="bi bi-hourglass-split fs-4"></i></div>
                    </div></div></div></a>
                </div>
                <div class="col-md-3"><a href="visit_requests.php" class="text-decoration-none">
                    <div class="card h-100 border-start border-4 border-danger"><div class="card-body"><div class="d-flex justify-content-between align-items-center">
                        <div><h6 class="text-secondary text-uppercase small fw-bold">Visit Requests</h6><h2 class="fw-bold text-dark mb-0"><?php echo $visits; ?></h2></div>
                        <div class="bg-danger bg-opacity-10 text-danger rounded p-2"><i class="bi bi-calendar-check fs-4"></i></div>
                    </div></div></div></a>
                </div>
                <div class="col-md-3"><a href="all_properties.php" class="text-decoration-none">
                    <div class="card h-100 border-start border-4 border-primary"><div class="card-body"><div class="d-flex justify-content-between align-items-center">
                        <div><h6 class="text-secondary text-uppercase small fw-bold">Active Inventory</h6><h2 class="fw-bold text-dark mb-0"><?php echo $active; ?></h2></div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded p-2"><i class="bi bi-buildings fs-4"></i></div>
                    </div></div></div></a>
                </div>
                <div class="col-md-3"><a href="users.php" class="text-decoration-none">
                    <div class="card h-100 border-start border-4 border-info"><div class="card-body"><div class="d-flex justify-content-between align-items-center">
                        <div><h6 class="text-secondary text-uppercase small fw-bold">Channel Partners</h6><h2 class="fw-bold text-dark mb-0"><?php echo $partners; ?></h2></div>
                        <div class="bg-info bg-opacity-10 text-info rounded p-2"><i class="bi bi-people-fill fs-4"></i></div>
                    </div></div></div></a>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>