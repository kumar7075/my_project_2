<?php
session_start();
include '../includes/db_connect.php';

// Security: Admin & Manager Only
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'manager'])) { 
    header("Location: ../login.php"); exit(); 
}

$page = 'verify_sellers';

// Fetch Pending Requests
$sql = "SELECT k.*, u.full_name, u.email, u.phone 
        FROM seller_kyc k 
        JOIN users u ON k.user_id = u.id 
        WHERE k.status = 'pending'";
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
            
            <?php if($result->num_rows > 0): ?>
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Seller Details</th>
                                    <th>Document Type</th>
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
                                        <span class="badge bg-info text-dark text-uppercase"><?php echo $row['document_type']; ?></span>
                                        <br>
                                        <small class="text-muted">Uploaded: <?php echo date('d M Y', strtotime($row['uploaded_at'])); ?></small>
                                    </td>
                                    <td>
                                        <a href="../uploads/kyc/<?php echo $row['document_image']; ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                                            <i class="bi bi-eye"></i> View Document
                                        </a>
                                    </td>
                                    <td>
                                        <form action="process_kyc.php" method="POST" class="d-flex gap-2">
                                            <input type="hidden" name="kyc_id" value="<?php echo $row['id']; ?>">
                                            <button name="action" value="approve" class="btn btn-success btn-sm">
                                                <i class="bi bi-check-lg"></i> Approve
                                            </button>
                                            <button name="action" value="reject" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-x-lg"></i> Reject
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-5 bg-white rounded shadow-sm">
                    <i class="bi bi-check-circle display-1 text-success opacity-25"></i>
                    <h4 class="mt-3 text-muted">All Caught Up!</h4>
                    <p class="text-muted">No pending seller verifications.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>