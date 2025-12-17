<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php'; // Header includes functions.php now

if (!isset($_SESSION['user_id'])) { echo "<script>window.location.href='login.php';</script>"; exit(); }

$uid = $_SESSION['user_id'];

// Mark all as read when visiting this page
$conn->query("UPDATE notifications SET is_read=1 WHERE user_id='$uid'");

// Fetch Notifications
$sql = "SELECT * FROM notifications WHERE user_id='$uid' ORDER BY id DESC LIMIT 50";
$result = $conn->query($sql);
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h3 class="fw-bold mb-4">Notifications</h3>

            <?php if ($result->num_rows > 0): ?>
                <div class="list-group shadow-sm">
                    <?php while($row = $result->fetch_assoc()): ?>
                        <div class="list-group-item list-group-item-action p-4 border-0 border-bottom">
                            <div class="d-flex w-100 justify-content-between mb-2">
                                <h5 class="mb-1 fw-bold text-<?php echo $row['type']; ?>">
                                    <?php echo $row['title']; ?>
                                </h5>
                                <small class="text-muted"><?php echo date('d M, h:i A', strtotime($row['created_at'])); ?></small>
                            </div>
                            <p class="mb-1 text-secondary"><?php echo $row['message']; ?></p>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-muted bg-light rounded">
                    <i class="bi bi-bell-slash display-4"></i>
                    <p class="mt-3">No notifications yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>