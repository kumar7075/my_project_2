<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

// 1. SECURITY CHECK
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];

// Only allow Staff
if (!in_array($role, ['field_agent', 'marketing_agent'])) {
    // If Admin/Seller tries to access, send them to their respective dashboards
    if($role == 'admin') header("Location: admin/dashboard.php");
    else header("Location: my_listings.php");
    exit();
}

$uid = $_SESSION['user_id'];
?>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold text-dark">Staff Dashboard</h2>
            <p class="text-muted mb-0">
                Logged in as: <strong class="text-primary"><?php echo $_SESSION['full_name']; ?></strong> 
                <span class="badge bg-secondary ms-2"><?php echo ucfirst(str_replace('_', ' ', $role)); ?></span>
            </p>
        </div>
        
        <?php if($role == 'field_agent'): ?>
            <a href="add_property.php" class="btn btn-primary fw-bold shadow-sm px-4">
                <i class="bi bi-plus-lg me-2"></i> List New Property
            </a>
        <?php endif; ?>
    </div>

    <?php if($role == 'field_agent'): ?>
        
        <?php
        // Stats
        $active = $conn->query("SELECT count(*) FROM properties WHERE seller_id='$uid' AND status='active'")->fetch_row()[0];
        $sold = $conn->query("SELECT count(*) FROM properties WHERE seller_id='$uid' AND status='sold'")->fetch_row()[0];
        $pending = $conn->query("SELECT count(*) FROM properties WHERE seller_id='$uid' AND admin_approval='pending'")->fetch_row()[0];
        ?>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-4 border-success p-3">
                    <h3 class="fw-bold mb-0"><?php echo $active; ?></h3>
                    <small class="text-muted text-uppercase fw-bold">Active Listings</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-4 border-warning p-3">
                    <h3 class="fw-bold mb-0"><?php echo $pending; ?></h3>
                    <small class="text-muted text-uppercase fw-bold">Pending Approval</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-4 border-dark p-3">
                    <h3 class="fw-bold mb-0"><?php echo $sold; ?></h3>
                    <small class="text-muted text-uppercase fw-bold">Properties Sold</small>
                </div>
            </div>
        </div>

        <h5 class="fw-bold text-secondary mb-3">My Recent Submissions</h5>
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Property</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $res = $conn->query("SELECT * FROM properties WHERE seller_id='$uid' ORDER BY id DESC LIMIT 10");
                        if($res->num_rows > 0):
                            while($row = $res->fetch_assoc()):
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <img src="uploads/properties/<?php echo $row['image_main']; ?>" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                    <div class="ms-3">
                                        <span class="d-block fw-bold text-dark text-truncate" style="max-width: 200px;"><?php echo $row['title']; ?></span>
                                        <small class="text-muted">ID: <?php echo $row['id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="fw-bold text-primary">₹ <?php echo number_format($row['price']); ?></td>
                            <td>
                                <?php if($row['admin_approval'] == 'pending'): ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php elseif($row['admin_approval'] == 'rejected'): ?>
                                    <span class="badge bg-danger">Rejected</span>
                                <?php elseif($row['status'] == 'sold'): ?>
                                    <span class="badge bg-dark">Sold Out</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Live</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="property_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-light border" target="_blank"><i class="bi bi-eye"></i></a>
                                <a href="edit_property.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-light border text-primary"><i class="bi bi-pencil"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No properties listed yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white border-0 py-3 text-center">
                <a href="my_listings.php" class="text-decoration-none fw-bold small">View All My Listings <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>

    <?php endif; ?>


    <?php if($role == 'marketing_agent'): ?>
        
        <div class="row g-4">
            
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100 rounded-4">
                    <div class="card-header bg-primary text-white py-3 fw-bold d-flex justify-content-between">
                        <span><i class="bi bi-people-fill me-2"></i> New Users (To Call)</span>
                        <span class="badge bg-white text-primary">Last 10</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover align-middle mb-0">
                            <tbody>
                                <?php
                                $users = $conn->query("SELECT * FROM users WHERE role IN ('buyer', 'seller') ORDER BY id DESC LIMIT 10");
                                while($u = $users->fetch_assoc()):
                                ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark"><?php echo $u['full_name']; ?></div>
                                        <small class="text-muted"><?php echo ucfirst($u['role']); ?> • <?php echo ucfirst($u['seller_type'] ?? ''); ?></small>
                                    </td>
                                    <td>
                                        <a href="tel:<?php echo $u['phone']; ?>" class="btn btn-sm btn-outline-success fw-bold rounded-pill">
                                            <i class="bi bi-telephone-fill me-1"></i> Call
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100 rounded-4">
                    <div class="card-header bg-dark text-white py-3 fw-bold d-flex justify-content-between">
                        <span><i class="bi bi-house-door-fill me-2"></i> Recent Listings</span>
                        <span class="badge bg-white text-dark">Live Feed</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover align-middle mb-0">
                            <tbody>
                                <?php
                                $props = $conn->query("SELECT id, title, city, price FROM properties ORDER BY id DESC LIMIT 10");
                                while($p = $props->fetch_assoc()):
                                ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-truncate" style="max-width: 200px;"><?php echo $p['title']; ?></div>
                                        <small class="text-muted"><?php echo $p['city']; ?></small>
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="d-block fw-bold text-primary">₹ <?php echo number_format($p['price']); ?></span>
                                        <a href="property_details.php?id=<?php echo $p['id']; ?>" target="_blank" class="small text-decoration-none">View</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>