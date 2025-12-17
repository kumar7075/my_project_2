<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'manager'])) { header("Location: ../login.php"); exit(); }
$page = 'analytics';

// --- DATA COLLECTION ---

// 1. Property Status Distribution
$status_data = [];
$s_res = $conn->query("SELECT status, COUNT(*) as count FROM properties GROUP BY status");
while($row = $s_res->fetch_assoc()) { $status_data[$row['status']] = $row['count']; }

// 2. Property Type Distribution
$type_labels = []; $type_counts = [];
$t_res = $conn->query("SELECT property_type, COUNT(*) as count FROM properties WHERE status != 'deleted' GROUP BY property_type");
while($row = $t_res->fetch_assoc()) { 
    $type_labels[] = ucfirst(str_replace('_', ' ', $row['property_type'])); 
    $type_counts[] = $row['count']; 
}

// 3. Top Cities
$city_labels = []; $city_counts = [];
$c_res = $conn->query("SELECT city, COUNT(*) as count FROM properties WHERE status != 'deleted' GROUP BY city ORDER BY count DESC LIMIT 5");
while($row = $c_res->fetch_assoc()) { 
    $city_labels[] = $row['city']; 
    $city_counts[] = $row['count']; 
}

// 4. User Roles
$u_res = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$user_data = [];
while($row = $u_res->fetch_assoc()) { $user_data[$row['role']] = $row['count']; }

// 5. Sidebar Stats (Needed for sidebar)
$stats['pending_props'] = $conn->query("SELECT count(*) FROM properties WHERE admin_approval='pending'")->fetch_row()[0];
$stats['pending_kyc'] = $conn->query("SELECT count(*) FROM seller_kyc WHERE status='pending'")->fetch_row()[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Analytics | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold">Platform Analytics</h2>
                    <p class="text-muted">Real-time data insights.</p>
                </div>
                <button class="btn btn-light border shadow-sm" onclick="window.print()"><i class="bi bi-printer me-2"></i> Print Report</button>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 text-center h-100">
                        <h1 class="fw-bold text-success mb-0"><?php echo $status_data['sold'] ?? 0; ?></h1>
                        <small class="text-muted fw-bold text-uppercase">Properties Sold</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 text-center h-100">
                        <h1 class="fw-bold text-primary mb-0"><?php echo $status_data['active'] ?? 0; ?></h1>
                        <small class="text-muted fw-bold text-uppercase">Active Inventory</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 text-center h-100">
                        <h1 class="fw-bold text-dark mb-0"><?php echo $user_data['seller'] ?? 0; ?></h1>
                        <small class="text-muted fw-bold text-uppercase">Registered Sellers</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 text-center h-100">
                        <h1 class="fw-bold text-secondary mb-0"><?php echo $user_data['buyer'] ?? 0; ?></h1>
                        <small class="text-muted fw-bold text-uppercase">Potential Buyers</small>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0">Top Performing Cities</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="cityChart" height="120"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0">Inventory Health</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="statusChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0">Property Types</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="typeChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0">User Demographics</h6>
                        </div>
                        <div class="card-body d-flex align-items-center justify-content-center">
                            <div style="width: 70%;">
                                <canvas id="userChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>

<script>
    // 1. CITIES CHART
    new Chart(document.getElementById('cityChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($city_labels); ?>,
            datasets: [{
                label: 'Properties Listed',
                data: <?php echo json_encode($city_counts); ?>,
                backgroundColor: '#0F2C59',
                borderRadius: 5
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    // 2. STATUS CHART
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Active', 'Sold', 'Deleted', 'Pending'],
            datasets: [{
                data: [
                    <?php echo $status_data['active'] ?? 0; ?>,
                    <?php echo $status_data['sold'] ?? 0; ?>,
                    <?php echo $status_data['deleted'] ?? 0; ?>,
                    <?php echo $stats['pending_props'] ?? 0; ?>
                ],
                backgroundColor: ['#198754', '#212529', '#dc3545', '#ffc107']
            }]
        },
        options: { cutout: '70%' }
    });

    // 3. TYPES CHART
    new Chart(document.getElementById('typeChart'), {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($type_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($type_counts); ?>,
                backgroundColor: ['#F37021', '#0F2C59', '#198754', '#0dcaf0']
            }]
        }
    });

    // 4. USERS CHART
    new Chart(document.getElementById('userChart'), {
        type: 'polarArea',
        data: {
            labels: ['Sellers', 'Buyers', 'Admins'],
            datasets: [{
                data: [
                    <?php echo $user_data['seller'] ?? 0; ?>,
                    <?php echo $user_data['buyer'] ?? 0; ?>,
                    <?php echo $user_data['admin'] ?? 0; ?>
                ],
                backgroundColor: ['#6610f2', '#0d6efd', '#20c997']
            }]
        }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>