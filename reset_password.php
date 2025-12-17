<?php
session_start();
include 'includes/db_connect.php';

if (!isset($_SESSION['reset_email'])) { header("Location: login.php"); exit(); }
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = $_POST['otp'];
    $pass = $_POST['password'];
    $email = $_SESSION['reset_email'];

    $check = $conn->query("SELECT id FROM users WHERE email='$email' AND otp_code='$otp'");
    
    if ($check->num_rows > 0) {
        $hashed = password_hash($pass, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password='$hashed', otp_code=NULL WHERE email='$email'");
        unset($_SESSION['reset_email']);
        header("Location: login.php?msg=reset_success");
    } else {
        $msg = "<div class='alert alert-danger'>Invalid OTP!</div>";
    }
}
?>

<?php include 'includes/header.php'; ?>
<div class="container py-5 d-flex justify-content-center">
    <div class="card shadow p-4 rounded-4" style="max-width:400px; width:100%;">
        <h3 class="fw-bold text-center mb-3">Set New Password</h3>
        <?php echo $msg; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="fw-bold small">Enter OTP Code</label>
                <input type="text" name="otp" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="fw-bold small">New Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn btn-success w-100 fw-bold">Change Password</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>