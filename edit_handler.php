<?php
session_start();
include 'includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    
    $pid = $conn->real_escape_string($_POST['prop_id']);
    $title = $conn->real_escape_string($_POST['title']);
    $price = $conn->real_escape_string($_POST['price']);
    $area = $conn->real_escape_string($_POST['area_size']);
    $desc = $conn->real_escape_string($_POST['description']);
    $project = $conn->real_escape_string($_POST['project_name']);
    $unit = $conn->real_escape_string($_POST['unit_number']);
    $road = $conn->real_escape_string($_POST['road_width']);
    $map = $conn->real_escape_string($_POST['google_map_link']);

    // 1. Base Query
    $sql = "UPDATE properties SET 
            title='$title', price='$price', area_size='$area', description='$desc', 
            project_name='$project', unit_number='$unit', road_width='$road', google_map_link='$map',
            admin_approval='pending',  -- Reset status to Pending
            status='active',           -- Ensure it's not 'deleted'
            submission_attempts = submission_attempts + 1 -- Increment Attempt Count
            WHERE id='$pid' AND seller_id='{$_SESSION['user_id']}'";

    if ($conn->query($sql)) {
        
        // 2. Handle New Image (If uploaded)
        if (!empty($_FILES['property_image']['name'])) {
            $ext = pathinfo($_FILES['property_image']['name'], PATHINFO_EXTENSION);
            $new_name = "prop_" . time() . rand(100,999) . "." . $ext;
            
            if(move_uploaded_file($_FILES['property_image']['tmp_name'], "uploads/properties/" . $new_name)) {
                $conn->query("UPDATE properties SET image_main='$new_name' WHERE id='$pid'");
            }
        }

        header("Location: my_listings.php?msg=updated");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>