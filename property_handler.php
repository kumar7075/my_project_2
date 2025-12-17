<?php
session_start();
include 'includes/db_connect.php';

// 1. SECURITY CHECK
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    die("Access Denied. You must be a logged-in seller.");
}

// 2. CHECK REQUEST METHOD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $seller_id = $_SESSION['user_id'];
    
    // --- CAPTURE & SANITIZE INPUTS ---
    $title = $conn->real_escape_string($_POST['title']);
    $price = $conn->real_escape_string($_POST['price']);
    $area = $conn->real_escape_string($_POST['area_size']);
    $type = $conn->real_escape_string($_POST['property_type']);
    $city = $conn->real_escape_string($_POST['city']);
    $address = $conn->real_escape_string($_POST['address_full']);
    $desc = $conn->real_escape_string($_POST['description']);
    
    // Optional Fields (Use empty string if not set)
    $project = isset($_POST['project_name']) ? $conn->real_escape_string($_POST['project_name']) : '';
    $unit = isset($_POST['unit_number']) ? $conn->real_escape_string($_POST['unit_number']) : '';
    $facing = isset($_POST['facing']) ? $conn->real_escape_string($_POST['facing']) : '';
    $road = isset($_POST['road_width']) ? $conn->real_escape_string($_POST['road_width']) : '';
    $floor = isset($_POST['floor_details']) ? $conn->real_escape_string($_POST['floor_details']) : '';
    $map_link = isset($_POST['google_map_link']) ? $conn->real_escape_string($_POST['google_map_link']) : '';
    $survey = isset($_POST['survey_number']) ? $conn->real_escape_string($_POST['survey_number']) : '';

    // --- HELPER FUNCTION FOR SAFE UPLOADS ---
    function uploadFile($fileInputName, $folderPath, $prefix) {
        $baseDir = "uploads/";
        $targetDir = $baseDir . $folderPath . "/";

        // Auto-Create Folder if missing
        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true)) {
                die("Error: Could not create folder '$targetDir'. Check server permissions.");
            }
        }

        if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] != 0) {
            return false;
        }

        // Validate File Type
        $ext = strtolower(pathinfo($_FILES[$fileInputName]["name"], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        
        if (!in_array($ext, $allowed)) {
            die("Error: Invalid file format for $fileInputName. Only JPG, PNG, PDF allowed.");
        }

        // Generate Unique Name
        $filename = $prefix . "_" . time() . "_" . rand(1000,9999) . "." . $ext;
        $targetFile = $targetDir . $filename;

        if (move_uploaded_file($_FILES[$fileInputName]["tmp_name"], $targetFile)) {
            return $filename;
        } else {
            return false;
        }
    }

    // --- EXECUTE MANDATORY UPLOADS ---
    
    // 1. Main Public Image -> uploads/properties/
    $img_name = uploadFile("property_image", "properties", "prop");
    if (!$img_name) die("Error: Failed to upload Main Property Image.");

    // 2. Private Passbook -> uploads/property_docs/
    $pass_name = uploadFile("doc_passbook", "property_docs", "pass");
    if (!$pass_name) die("Error: Failed to upload Passbook.");

    // 3. Private Link Doc -> uploads/property_docs/
    $link_name = uploadFile("doc_link_document", "property_docs", "link");
    if (!$link_name) die("Error: Failed to upload Link Document.");

    // --- INSERT MAIN PROPERTY INTO DATABASE ---
    $sql = "INSERT INTO properties (
                seller_id, title, project_name, unit_number, property_type, price, area_size, 
                facing, road_width, floor_details, city, address_full, google_map_link, 
                survey_number, description, image_main, doc_passbook, doc_link_document, 
                admin_approval, status
            ) VALUES (
                '$seller_id', '$title', '$project', '$unit', '$type', '$price', '$area', 
                '$facing', '$road', '$floor', '$city', '$address', '$map_link', 
                '$survey', '$desc', '$img_name', '$pass_name', '$link_name', 
                'pending', 'active'
            )";

    if ($conn->query($sql) === TRUE) {
        
        // GET THE NEW PROPERTY ID
        $prop_id = $conn->insert_id;

        // --- HANDLE GALLERY UPLOADS (MULTIPLE) ---
        if (isset($_FILES['gallery_images'])) {
            $galleryDir = "uploads/properties/gallery/";
            
            // Create gallery folder if missing
            if (!is_dir($galleryDir)) mkdir($galleryDir, 0755, true);

            $count = count($_FILES['gallery_images']['name']);
            
            for ($i = 0; $i < $count; $i++) {
                // Check for errors
                if ($_FILES['gallery_images']['error'][$i] == 0) {
                    $ext = strtolower(pathinfo($_FILES['gallery_images']['name'][$i], PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png'];
                    
                    if (in_array($ext, $allowed)) {
                        // Generate Name: gal_ID_Timestamp_Index.jpg
                        $newName = "gal_" . $prop_id . "_" . time() . "_$i." . $ext;
                        
                        // Move File
                        if (move_uploaded_file($_FILES['gallery_images']['tmp_name'][$i], $galleryDir . $newName)) {
                            // Insert into Gallery Table
                            $conn->query("INSERT INTO property_gallery (property_id, image_name) VALUES ('$prop_id', '$newName')");
                        }
                    }
                }
            }
        }
        // -----------------------------------------

        // --- SMART REDIRECT LOGIC ---
        // Check if seller is already verified
        $check = $conn->query("SELECT is_verified FROM users WHERE id='$seller_id'");
        $row = $check->fetch_assoc();

        if ($row['is_verified'] == 1) {
            // Case A: Verified Seller -> Go to Dashboard
            header("Location: my_listings.php?msg=added");
        } else {
            // Case B: Unverified Seller -> Go to KYC Upload
            header("Location: kyc_upload.php?msg=prop_saved");
        }
        exit();

    } else {
        echo "Database Error: " . $conn->error;
    }

} else {
    // Direct access not allowed
    header("Location: add_property.php");
    exit();
}
?>