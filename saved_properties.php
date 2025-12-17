<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

// Security
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='login.php';</script>";
    exit();
}
$user_id = $_SESSION['user_id'];
?>

<div class="bg-primary-custom py-5 text-white mb-5">
    <div class="container">
        <h1 class="fw-bold display-5">My Shortlist</h1>
        <p class="lead opacity-75">Properties you have liked and saved for later.</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row">
        <div class="col-lg-3 mb-4">
            <div class="card shadow-sm border-0">
                <div class="list-group list-group-flush">
                    <a href="profile.php" class="list-group-item list-group-item-action py-3">
                        <i class="bi bi-person-circle me-2"></i> My Profile
                    </a>
                    <a href="saved_properties.php" class="list-group-item list-group-item-action py-3 active fw-bold">
                        <i class="bi bi-heart-fill me-2"></i> Saved Properties
                    </a>
                    <a href="logout.php" class="list-group-item list-group-item-action py-3 text-danger">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="row g-4">
                <?php
                $sql = "SELECT p.* FROM favorites f 
                        JOIN properties p ON f.property_id = p.id 
                        WHERE f.user_id = '$user_id' ORDER BY f.saved_at DESC";
                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while($prop = $result->fetch_assoc()) {
                        include 'includes/property_card.php';
                    }
                } else {
                    echo "
                    <div class='col-12'>
                        <div class='text-center py-5 bg-white rounded shadow-sm'>
                            <i class='bi bi-heart text-muted display-1 opacity-25'></i>
                            <h3 class='mt-3'>No favorites yet</h3>
                            <p class='text-muted'>Start browsing and heart the homes you love.</p>
                            <a href='index.php' class='btn btn-primary mt-2'>Browse Properties</a>
                        </div>
                    </div>";
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>