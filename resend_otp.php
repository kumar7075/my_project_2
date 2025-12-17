<?php
session_start();
include 'includes/db_connect.php';
include 'includes/mailer.php';

if (!isset($_SESSION['temp_email'])) {
    header("Location: register.php");
    exit();
}

$email = $_SESSION['temp_email'];
$new_otp = rand(100000, 999999);

// Update DB
$conn->query("UPDATE users SET otp_code='$new_otp' WHERE email='$email'");

// Resend Email
$body = getEmailTemplate("Resend OTP", "Your new code is: <h1 style='color:#F37021'>$new_otp</h1>");
if(sendEmail($email, "Verify Account", $body)) {
    header("Location: verify_otp.php?msg=resent");
} else {
    header("Location: verify_otp.php?error=failed");
}
?>