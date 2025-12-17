<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$msg = "";
$user_id = $_SESSION['user_id'];

// Handle Updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $conn->real_escape_string($_POST['full_name']);
    $phone = $conn->real_escape_string($_POST['phone']);
    
    $conn->query("UPDATE users SET full_name='$name', phone='$phone' WHERE id='$user_id'");
    $msg = "<div class='alert alert-success'>Profile updated successfully!</div>";
    
    // Update Session Name
    $_SESSION['name'] = $name;
}

// Fetch Current Data
$row = $conn->query("SELECT * FROM users WHERE id='$user_id'")->fetch_assoc();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-white border-0 text-center pt-4">
                    <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <span class="fs-1 text-primary fw-bold"><?php echo substr($row['full_name'], 0, 1); ?></span>
                    </div>
                    <h4>My Profile</h4>
                </div>
                <div class="card-body p-4">
                    <?php echo $msg; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo $row['full_name']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Email (Cannot change)</label>
                            <input type="email" class="form-control bg-light" value="<?php echo $row['email']; ?>" readonly>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo $row['phone']; ?>" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Update Profile</button>
                        </div>
                    </form>
                    
                    <hr class="my-4">
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <?php if($_SESSION['role'] == 'seller'): ?>
                            <a href="my_listings.php" class="text-decoration-none"><i class="bi bi-list-ul"></i> My Listings</a>
                        <?php else: ?>
                            <a href="saved_properties.php" class="text-decoration-none"><i class="bi bi-heart"></i> My Shortlist</a>
                        <?php endif; ?>
                        
                        <a href="logout.php" class="text-danger small fw-bold">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>