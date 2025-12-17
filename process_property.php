<?php
session_start();
include '../includes/db_connect.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $prop_id = $_POST['property_id'];
    $action = $_POST['action'];

    if ($action == 'approve') {
        $sql = "UPDATE properties SET admin_approval='approved' WHERE id='$prop_id'";
        $msg = "Property Approved";
    } else {
        $sql = "UPDATE properties SET admin_approval='rejected' WHERE id='$prop_id'";
        $msg = "Property Rejected";
    }

    if ($conn->query($sql) === TRUE) {
        header("Location: dashboard.php?msg=" . $msg);
    } else {
        echo "Error: " . $conn->error;
    }
}
?>