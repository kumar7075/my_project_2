<?php
session_start();
include '../includes/db_connect.php';
include '../includes/mailer.php'; // INCLUDE MAILER

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'manager'])) { die("Access Denied"); }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kyc_id = $_POST['kyc_id'];
    $action = $_POST['action'];
    $remarks = isset($_POST['remarks']) ? $conn->real_escape_string($_POST['remarks']) : '';

    // Get User Details
    $row = $conn->query("SELECT user_id, u.email, u.full_name FROM seller_kyc k JOIN users u ON k.user_id = u.id WHERE k.id = $kyc_id")->fetch_assoc();
    $seller_id = $row['user_id'];
    $to_email = $row['email'];
    $name = $row['full_name'];

    if ($action == 'approve') {
        $conn->query("UPDATE seller_kyc SET status='approved', admin_remarks='Verified' WHERE id='$kyc_id'");
        $conn->query("UPDATE users SET is_verified=1 WHERE id='$seller_id'");
        
        // SEND EMAIL
        $subject = "Your KYC is Approved - Sonthillu";
        $body = getEmailTemplate("Congratulations $name!", "Your identity verification is successful. You can now start listing properties on Sonthillu.");
        sendEmail($to_email, $subject, $body);

        header("Location: verify_sellers.php?msg=approved");
    } 
    elseif ($action == 'reject') {
        $conn->query("UPDATE seller_kyc SET status='rejected', admin_remarks='$remarks' WHERE id='$kyc_id'");
        $conn->query("UPDATE users SET is_verified=0 WHERE id='$seller_id'");
        
        // SEND EMAIL
        $subject = "KYC Verification Rejected - Sonthillu";
        $body = getEmailTemplate("Action Required", "Your KYC verification was rejected. <br><strong>Reason:</strong> $remarks.<br>Please re-upload your documents.");
        sendEmail($to_email, $subject, $body);

        header("Location: verify_sellers.php?msg=rejected");
    }
}
?>