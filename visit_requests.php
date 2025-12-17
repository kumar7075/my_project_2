<?php
session_start();
include '../includes/db_connect.php';

// 1. SECURITY: Allow Admin & Marketing Agent
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
if (!in_array($_SESSION['role'], ['admin', 'marketing_agent'])) { header("Location: unauthorized.php"); exit(); }

$msg = "";

// 2. HANDLE STATUS UPDATES
if (isset($_GET['action']) && isset($_GET['id'])) {
    $vid = $conn->real_escape_string($_GET['id']);
    $status = $conn->real_escape_string($_GET['action']); // 'confirmed', 'completed', 'cancelled'
    
    if($conn->query("UPDATE visit_requests SET status='$status' WHERE id='$vid'")) {
        $msg = "Visit marked as <strong>" . ucfirst($status) . "</strong>.";
    }
}

// 3. FETCH DATA (Join with Users & Properties)
$sql = "SELECT v.*, u.full_name, u.phone, u.email, p.title, p.project_name, p.city 
        FROM visit_requests v 
        JOIN users u ON v.user_id = u.id 
        JOIN properties p ON v.property_id = p.id 
        ORDER BY v.visit_date DESC, v.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Site Visit Manager | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold text-dark">Site Visit Requests</h3>
                    <p class="text-muted mb-0">Manage customer appointments for property viewing.</p>
                </div>
                <span class="badge bg-primary fs-6"><?php echo $result->num_rows; ?> Total Requests</span>
            </div>

            <?php if($msg): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm">
                    <i class="bi bi-check-circle-fill me-2"></i> <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="ps-4">Status</th>
                                    <th>Customer Details</th>
                                    <th>Property Interest</th>
                                    <th>Scheduled For</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): 
                                        // Status Color Logic
                                        $badge = 'warning text-dark';
                                        if($row['status']=='confirmed') $badge = 'info text-dark';
                                        if($row['status']=='completed') $badge = 'success';
                                        if($row['status']=='cancelled') $badge = 'danger';
                                    ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="badge bg-<?php echo $badge; ?> text-uppercase"><?php echo $row['status']; ?></span>
                                            <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                                                Req: <?php echo date('d M', strtotime($row['created_at'])); ?>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo $row['full_name']; ?></div>
                                            <a href="tel:<?php echo $row['phone']; ?>" class="text-decoration-none small fw-bold text-primary">
                                                <i class="bi bi-telephone-fill me-1"></i> <?php echo $row['phone']; ?>
                                            </a>
                                        </td>

                                        <td>
                                            <div class="fw-bold text-dark text-truncate" style="max-width: 200px;">
                                                <?php echo $row['project_name']; ?>
                                            </div>
                                            <div class="small text-muted"><?php echo $row['city']; ?></div>
                                            <a href="../property_details.php?id=<?php echo $row['property_id']; ?>" target="_blank" class="small text-decoration-none">
                                                View Property <i class="bi bi-box-arrow-up-right"></i>
                                            </a>
                                        </td>

                                        <td>
                                            <div class="fw-bold text-dark">
                                                <?php echo date('d M Y', strtotime($row['visit_date'])); ?>
                                            </div>
                                            <div class="small text-muted text-uppercase">
                                                <i class="bi bi-clock me-1"></i> <?php echo $row['visit_slot']; ?> Slot
                                            </div>
                                        </td>

                                        <td class="text-end pe-4">
                                            <?php if($row['status'] == 'pending'): ?>
                                                <a href="visit_requests.php?id=<?php echo $row['id']; ?>&action=confirmed" class="btn btn-sm btn-success fw-bold me-1" title="Confirm Visit">
                                                    <i class="bi bi-check-lg"></i> Confirm
                                                </a>
                                                <a href="visit_requests.php?id=<?php echo $row['id']; ?>&action=cancelled" class="btn btn-sm btn-outline-danger" title="Cancel">
                                                    <i class="bi bi-x-lg"></i>
                                                </a>
                                            <?php elseif($row['status'] == 'confirmed'): ?>
                                                <a href="visit_requests.php?id=<?php echo $row['id']; ?>&action=completed" class="btn btn-sm btn-dark fw-bold" title="Mark Completed">
                                                    <i class="bi bi-flag-fill me-1"></i> Mark Done
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small italic">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted">No visit requests found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>