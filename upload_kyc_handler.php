<?php
session_start();
include 'includes/db_connect.php';

$user_id = $_SESSION['user_id']; // From login
$doc_type = $_POST['doc_type'];

// File Handling
$target_dir = "uploads/kyc/";
$file_extension = pathinfo($_FILES["doc_image"]["name"], PATHINFO_EXTENSION);
$new_filename = "kyc_" . $user_id . "_" . time() . "." . $file_extension;
$target_file = $target_dir . $new_filename;

if (move_uploaded_file($_FILES["doc_image"]["tmp_name"], $target_file)) {
    // Insert into Database
    $stmt = $conn->prepare("INSERT INTO seller_kyc (user_id, document_type, document_image) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $doc_type, $new_filename);
    $stmt->execute();
    
    echo "Document uploaded! Admin will verify shortly.";
} else {
    echo "Error uploading file.";
}
?>