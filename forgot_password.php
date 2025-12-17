<?php
session_start();
include 'includes/db_connect.php';
include 'includes/mailer.php';

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    
    $check = $conn->query("SELECT id FROM users WHERE email='$email'");
    if ($check->num_rows > 0) {
        $otp = rand(100000, 999999);
        $conn->query("UPDATE users SET otp_code='$otp' WHERE email='$email'");
        
        $body = getEmailTemplate("Reset Password", "Use this code to reset your password: <h1>$otp</h1>");
        sendEmail($email, "Reset Password Request", $body);
        
        $_SESSION['reset_email'] = $email;
        header("Location: reset_password.php");
        exit();
    } else {
        $msg = "<div class='alert alert-danger'>Email not found!</div>";
    }
}
?>

<?php include 'includes/header.php'; ?>
<div class="container py-5 d-flex justify-content-center">
    <div class="card shadow p-4 rounded-4" style="max-width:400px; width:100%;">
        <h3 class="fw-bold text-center mb-3">Forgot Password</h3>
        <?php echo $msg; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="fw-bold small">Enter Registered Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100 fw-bold">Send Reset Code</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>