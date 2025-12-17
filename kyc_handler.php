<?php
session_start();
include 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) { die("Access Denied"); }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $user_id = $_SESSION['user_id'];
    $type = $conn->real_escape_string($_POST['document_type']);
    $number = $conn->real_escape_string($_POST['document_number']); // NEW FIELD
    
    // File Upload Logic
    $target_dir = "uploads/kyc/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);

    $ext = strtolower(pathinfo($_FILES["document_image"]["name"], PATHINFO_EXTENSION));
    $new_name = "kyc_" . $user_id . "_" . time() . "." . $ext;
    $target_file = $target_dir . $new_name;
    
    if (move_uploaded_file($_FILES["document_image"]["tmp_name"], $target_file)) {
        
        // Insert into Database
        $sql = "INSERT INTO seller_kyc (user_id, document_type, document_number, document_image, status) 
                VALUES ('$user_id', '$type', '$number', '$new_name', 'pending')";
        
        if ($conn->query($sql)) {
            // Redirect back to show the "Pending" card
            header("Location: kyc_upload.php");
        } else {
            echo "Database Error: " . $conn->error;
        }

    } else {
        echo "Error uploading file. Check folder permissions.";
    }
}
?>