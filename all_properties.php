<?php
session_start();
include '../includes/db_connect.php';
if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$page = 'properties';

// FILTER
$where = "WHERE status != 'deleted'"; 
$title = "Active Inventory";
$header_bg = "bg-primary";

if(isset($_GET['status'])) {
    $s = $_GET['status'];
    if($s == 'pending') { $where = "WHERE admin_approval='pending' AND status != 'deleted'"; $title = "Pending Approvals"; $header_bg = "bg-warning"; }
    if($s == 'rejected') { $where = "WHERE admin_approval='rejected' AND status != 'deleted'"; $title = "Rejected Assets"; $header_bg = "bg-danger"; }
    if($s == 'sold') { $where = "WHERE status='sold'"; $title = "Closed Deals"; $header_bg = "bg-success"; }
    if($s == 'deleted') { $where = "WHERE status='deleted'"; $title = "De-listed Archive"; $header_bg = "bg-secondary"; }
}

// ACTIONS
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id = $conn->real_escape_string($_GET['id']);
    $act = $_GET['action'];
    if($act == 'approve') $conn->query("UPDATE properties SET admin_approval='approved' WHERE id='$id'");
    if($act == 'reject') $conn->query("UPDATE properties SET admin_approval='rejected' WHERE id='$id'");
    if($act == 'delete') $conn->query("UPDATE properties SET status='deleted' WHERE id='$id'"); // Soft Delete
    if($act == 'restore') $conn->query("UPDATE properties SET status='active' WHERE id='$id'"); // Restore
    header("Location: all_properties.php"); exit();
}

$sql = "SELECT p.*, u.full_name, u.phone FROM properties p JOIN users u ON p.seller_id = u.id $where ORDER BY p.id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head><title>Inventory | Admin</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet"></head>
<body>
<div class="container-fluid"><div class="row"><?php include 'sidebar.php'; ?>
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="d-flex align-items-center">
                <span class="badge <?php echo $header_bg; ?> p-2 me-3 rounded"><i class="bi bi-layers-fill fs-5"></i></span>
                <h4 class="fw-bold text-dark mb-0"><?php echo $title; ?></h4>
            </div>
            <span class="text-muted small fw-bold"><?php echo $result->num_rows; ?> Records</span>
        </div>
        <div class="card overflow-hidden shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead class="bg-light text-secondary small text-uppercase"><tr><th class="ps-4 py-3">Asset Details</th><th>Location</th><th>Owner</th><th>Status</th><th class="text-end pe-4">Actions</th></tr></thead>
            <tbody><?php if($result->num_rows > 0): while($row = $result->fetch_assoc()): ?>
            <tr>
                <td class="ps-4"><div class="d-flex align-items-center"><img src="../uploads/properties/<?php echo $row['image_main']; ?>" class="rounded" style="width: 45px; height: 45px; object-fit: cover;"><div class="ms-3"><div class="fw-bold text-dark small"><?php echo $row['unit_type']; ?> <?php echo ucfirst($row['property_type']); ?></div><div class="text-muted" style="font-size: 0.7rem;">ID: <?php echo $row['id']; ?></div></div></div></td>
                <td><div class="text-dark small fw-bold"><?php echo $row['project_name']; ?></div><div class="text-muted" style="font-size: 0.75rem;"><?php echo $row['city']; ?></div></td>
                <td><div class="small"><?php echo $row['owner_name']; ?></div><div class="text-primary small fw-bold"><?php echo $row['phone']; ?></div></td>
                <td><?php if($row['status']=='deleted'): ?><span class="badge bg-secondary">De-listed</span><?php elseif($row['admin_approval']=='pending'): ?><span class="badge bg-warning text-dark">Pending</span><?php elseif($row['admin_approval']=='rejected'): ?><span class="badge bg-danger">Rejected</span><?php else: ?><span class="badge bg-success">Live</span><?php endif; ?></td>
                <td class="text-end pe-4">
                    <a href="../property_details.php?id=<?php echo $row['id']; ?>" target="_blank" class="btn btn-sm btn-light border me-1"><i class="bi bi-eye"></i></a>
                    <?php if($row['status']=='deleted'): ?>
                        <a href="?id=<?php echo $row['id']; ?>&action=restore" class="btn btn-sm btn-success" onclick="return confirm('Restore?')">Restore</a>
                    <?php else: ?>
                        <?php if($row['admin_approval']=='pending'): ?>
                            <a href="?id=<?php echo $row['id']; ?>&action=approve" class="btn btn-sm text-white me-1" style="background-color: var(--son-orange);">Approve</a>
                            <a href="?id=<?php echo $row['id']; ?>&action=reject" class="btn btn-sm btn-outline-danger me-1">Reject</a>
                        <?php endif; ?>
                        <a href="?id=<?php echo $row['id']; ?>&action=delete" class="btn btn-sm btn-link text-secondary" onclick="return confirm('Archive?')"><i class="bi bi-trash"></i></a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; else: ?><tr><td colspan="5" class="text-center py-5 text-muted">No records found.</td></tr><?php endif; ?>
            </tbody></table></div></div>
    </main>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script></body></html>