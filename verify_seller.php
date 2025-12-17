<?php
session_start();
include '../includes/db_connect.php';

// Security
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'manager'])) { header("Location: ../login.php"); exit(); }

$page = 'verify_sellers';
$msg = "";

// FETCH STATS FOR SIDEBAR
$stats['pending_props'] = $conn->query("SELECT count(*) FROM properties WHERE admin_approval='pending'")->fetch_row()[0];
$stats['pending_kyc'] = $conn->query("SELECT count(*) FROM seller_kyc WHERE status='pending'")->fetch_row()[0];

// FETCH DATA
$sql = "SELECT k.*, u.full_name, u.email, u.phone FROM seller_kyc k JOIN users u ON k.user_id = u.id WHERE k.status = 'pending'";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Verify Sellers | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 bg-light">
            <h2 class="fw-bold mb-4">Seller Verification Queue</h2>
            
            <?php if(isset($_GET['msg'])) echo "<div class='alert alert-info'>Action Completed.</div>"; ?>

            <?php if($result->num_rows > 0): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Seller Details</th>
                                <th>Doc Type & No</th>
                                <th>Proof</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php echo $row['full_name']; ?></strong><br>
                                    <small class="text-muted"><?php echo $row['email']; ?></small><br>
                                    <small class="text-muted"><?php echo $row['phone']; ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark text-uppercase"><?php echo $row['document_type']; ?></span><br>
                                    <small class="fw-bold"><?php echo $row['document_number']; ?></small>
                                </td>
                                <td>
                                    <a href="../uploads/kyc/<?php echo $row['document_image']; ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                                        <i class="bi bi-eye"></i> View Doc
                                    </a>
                                </td>
                                <td>
                                    <form action="process_kyc.php" method="POST" class="d-inline">
                                        <input type="hidden" name="kyc_id" value="<?php echo $row['id']; ?>">
                                        <button name="action" value="approve" class="btn btn-success btn-sm"><i class="bi bi-check-lg"></i> Approve</button>
                                    </form>
                                    <button class="btn btn-outline-danger btn-sm" onclick="openRejectModal(<?php echo $row['id']; ?>)">
                                        <i class="bi bi-x-lg"></i> Reject
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php else: ?>
                <div class="text-center py-5 bg-white rounded shadow-sm">
                    <h4 class="text-muted">No pending verifications.</h4>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="process_kyc.php" method="POST" class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Reject Seller</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="kyc_id" id="reject_kyc_id">
                <input type="hidden" name="action" value="reject">
                <div class="mb-3">
                    <label class="fw-bold">Reason <span class="text-danger">*</span></label>
                    <textarea name="remarks" class="form-control" rows="3" required placeholder="e.g. Blurry photo, Name mismatch..."></textarea>
                </div>
                <button type="submit" class="btn btn-danger w-100">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(id) {
        document.getElementById('reject_kyc_id').value = id;
        new bootstrap.Modal(document.getElementById('rejectModal')).show();
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>