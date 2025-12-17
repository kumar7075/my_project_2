<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php'; // Header now contains the Notification Bell logic

// 1. SECURITY CHECK
if (!isset($_SESSION['user_id'])) { 
    echo "<script>window.location.href='login.php';</script>"; 
    exit(); 
}

$seller_id = $_SESSION['user_id'];

// 2. DELETE LISTING (By Seller)
if (isset($_GET['delete_id'])) {
    $del_id = $conn->real_escape_string($_GET['delete_id']);
    // Only allow deletion if the property belongs to this seller
    $conn->query("DELETE FROM properties WHERE id='$del_id' AND seller_id='$seller_id'");
    echo "<script>window.location.href='my_listings.php?msg=deleted';</script>";
}

// 3. FETCH PROPERTIES (Include 'deleted' status so sellers can see history/reasons)
$sql = "SELECT * FROM properties WHERE seller_id = '$seller_id' ORDER BY id DESC";
$result = $conn->query($sql);
?>

<div class="container py-5">
    
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="mb-1 fw-bold text-secondary">My Dashboard</h2>
            <p class="text-muted">Manage your property listings and status.</p>
        </div>
        <a href="add_property.php" class="btn btn-primary px-4 shadow-sm fw-bold">
            <i class="bi bi-plus-lg me-2"></i> List New Property
        </a>
    </div>

    <?php if(isset($_GET['msg'])): ?>
        <?php if($_GET['msg']=='deleted'): ?>
            <div class="alert alert-danger shadow-sm border-0"><i class="bi bi-trash me-2"></i> Property deleted successfully.</div>
        <?php elseif($_GET['msg']=='added'): ?>
            <div class="alert alert-success shadow-sm border-0"><i class="bi bi-check-circle me-2"></i> Property submitted! Admin will verify it shortly.</div>
        <?php elseif($_GET['msg']=='updated'): ?>
            <div class="alert alert-info shadow-sm border-0"><i class="bi bi-pencil-square me-2"></i> Property Updated & Re-Submitted for Review.</div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="row g-4">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm overflow-hidden">
                        
                        <div class="position-relative" style="height: 220px; overflow: hidden;">
                            <img src="uploads/properties/<?php echo $row['image_main']; ?>" class="w-100 h-100 object-fit-cover">
                            
                            <?php if($row['status'] == 'deleted'): ?>
                                <span class="badge bg-danger position-absolute top-0 end-0 m-3 shadow">REMOVED BY ADMIN</span>
                            <?php elseif($row['status'] == 'sold'): ?>
                                <span class="badge bg-dark position-absolute top-0 end-0 m-3 shadow">SOLD OUT</span>
                            <?php elseif($row['admin_approval'] == 'pending'): ?>
                                <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-3 shadow">Pending Review</span>
                            <?php elseif($row['admin_approval'] == 'approved'): ?>
                                <span class="badge bg-success position-absolute top-0 end-0 m-3 shadow">Live</span>
                            <?php elseif($row['admin_approval'] == 'rejected'): ?>
                                <span class="badge bg-danger position-absolute top-0 end-0 m-3 shadow">Rejected</span>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            
                            <?php if(($row['status'] == 'deleted' || $row['admin_approval'] == 'rejected') && !empty($row['admin_remarks'])): ?>
                                <div class="alert alert-danger small p-2 mb-3 bg-opacity-10 border border-danger text-danger">
                                    <strong><i class="bi bi-exclamation-circle-fill me-1"></i> Admin Reason:</strong> 
                                    <?php echo $row['admin_remarks']; ?>
                                </div>
                            <?php endif; ?>

                            <h5 class="card-title text-truncate fw-bold text-primary mb-1" title="<?php echo $row['title']; ?>">
                                <?php echo $row['title']; ?>
                            </h5>
                            <h6 class="text-dark fw-bold mb-3">₹ <?php echo number_format($row['price']); ?></h6>
                            
                            <div class="d-flex justify-content-between text-muted small border-top pt-3">
                                <span><i class="bi bi-geo-alt-fill text-danger"></i> <?php echo $row['city']; ?></span>
                                <span><i class="bi bi-aspect-ratio-fill text-secondary"></i> <?php echo $row['area_size']; ?></span>
                            </div>
                        </div>

                        <div class="card-footer bg-white border-0 pt-0 pb-3 d-flex gap-2">
                            <?php if($row['status'] != 'deleted'): ?>
                                <a href="property_details.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm w-100 fw-bold">
                                    Preview
                                </a>
                            <?php else: ?>
                                <button class="btn btn-light btn-sm w-100 text-muted" disabled>Unavailable</button>
                            <?php endif; ?>

                            <?php if($row['status'] != 'deleted'): ?>
                                <a href="edit_property.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-warning btn-sm px-3" title="Edit & Fix">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>
                            <?php endif; ?>

                            <a href="my_listings.php?delete_id=<?php echo $row['id']; ?>" 
                               onclick="return confirm('Are you sure you want to delete this listing permanently?');" 
                               class="btn btn-outline-danger btn-sm px-3" title="Delete Property">
                                <i class="bi bi-trash-fill"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            
            <div class="col-12 text-center py-5 bg-white rounded shadow-sm">
                <div class="mb-3 text-muted opacity-25">
                    <i class="bi bi-house-door display-1"></i>
                </div>
                <h4 class="text-muted fw-bold">No Properties Listed Yet</h4>
                <p class="text-muted small">Start your selling journey today.</p>
                <a href="add_property.php" class="btn btn-primary mt-3 px-4 fw-bold">Start Selling</a>
            </div>

        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>