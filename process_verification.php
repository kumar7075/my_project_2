if ($_POST['action'] == 'approve') {
    // 1. Mark KYC as approved
    $stmt = $conn->prepare("UPDATE seller_kyc SET status='approved' WHERE id=?");
    $stmt->bind_param("i", $_POST['kyc_id']);
    $stmt->execute();

    // 2. Mark User as Verified (Blue Tick)
    $stmt2 = $conn->prepare("UPDATE users SET is_verified=1 WHERE id=?");
    $stmt2->bind_param("i", $_POST['user_id']);
    $stmt2->execute();
    
    header("Location: verify_seller.php?msg=SellerApproved");
}