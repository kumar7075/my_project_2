<?php
session_start();
include 'includes/db_connect.php';

// Security: User shouldn't be here if not in flow
if (!isset($_SESSION['temp_email'])) { header("Location: register.php"); exit(); }

$email = $_SESSION['temp_email'];
$msg = "";

if (isset($_POST['verify'])) {
    $otp = $conn->real_escape_string($_POST['otp']);
    
    // Check Database
    $sql = "SELECT * FROM users WHERE email='$email' AND otp_code='$otp'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // 1. UPDATE USER AS VERIFIED
        $conn->query("UPDATE users SET is_email_verified=1, otp_code=NULL WHERE email='$email'");
        
        // 2. AUTO-LOGIN THE USER (Set Session Variables)
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['is_verified'] = $row['is_verified']; // Seller status
        
        // Cleanup temp session
        unset($_SESSION['temp_email']);
        
        // 3. SMART REDIRECT
        // If they had a specific destination (like Add Property), go there.
        // Otherwise, go to Dashboard/Home.
        if (isset($_SESSION['redirect_url'])) {
            $target = $_SESSION['redirect_url'];
            unset($_SESSION['redirect_url']);
            header("Location: $target");
        } else {
            // Default destinations
            if(in_array($row['role'], ['admin', 'manager'])) {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: index.php");
            }
        }
        exit();

    } else {
        $msg = "<div class='alert alert-danger text-center'>Invalid OTP Code.</div>";
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="d-flex align-items-center justify-content-center" style="min-height: 80vh; background-color: #f8f9fa;">
    <div class="card shadow border-0 rounded-4 text-center p-5" style="max-width: 450px; width: 100%;">
        
        <div class="mb-4">
            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                <i class="bi bi-envelope-paper-fill fs-1"></i>
            </div>
        </div>

        <h2 class="fw-bold text-dark">Verify Email</h2>
        <p class="text-muted mb-4">
            We sent a 6-digit code to <br><span class="fw-bold text-dark"><?php echo $email; ?></span>
        </p>
        
        <?php echo $msg; ?>

        <form method="POST">
            <div class="mb-4">
                <input type="text" name="otp" class="form-control form-control-lg text-center fw-bold fs-2" maxlength="6" placeholder="000000" style="letter-spacing: 10px; border: 2px solid #eee;">
            </div>
            <button type="submit" name="verify" class="btn btn-primary w-100 py-3 fw-bold fs-5 shadow-sm">Verify & Login</button>
        </form>
        
        <div class="mt-4 border-top pt-3">
            <p class="small text-muted mb-1">Didn't receive the code?</p>
            <a href="resend_otp.php" class="btn btn-link text-decoration-none fw-bold">Resend Code</a>
            <br>
            <a href="register.php" class="small text-muted text-decoration-none">Change Email</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>