<?php
session_start();
include 'includes/db_connect.php';

// Only logged-in users can like
if (!isset($_SESSION['user_id'])) {
    echo "login_required";
    exit();
}

if (isset($_POST['property_id'])) {
    $user_id = $_SESSION['user_id'];
    $prop_id = $_POST['property_id'];

    // Check if already favorited
    $check = "SELECT id FROM favorites WHERE user_id = '$user_id' AND property_id = '$prop_id'";
    $result = $conn->query($check);

    if ($result->num_rows > 0) {
        // Already liked? -> UNLIKE IT (Remove)
        $conn->query("DELETE FROM favorites WHERE user_id = '$user_id' AND property_id = '$prop_id'");
        echo "removed";
    } else {
        // Not liked? -> LIKE IT (Add)
        $conn->query("INSERT INTO favorites (user_id, property_id) VALUES ('$user_id', '$prop_id')");
        echo "added";
    }
}
?>