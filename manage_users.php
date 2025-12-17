<?php
session_start();
include '../includes/db_connect.php';

// Security
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit(); }

// Handle Role Update
if (isset($_POST['update_role'])) {
    $uid = $_POST['user_id'];
    $new_role = $_POST['new_role'];
    $conn->query("UPDATE users SET role='$new_role' WHERE id='$uid'");
    $msg = "User role updated successfully!";
}

// Fetch All Users
$sql = "SELECT * FROM users ORDER BY id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Users | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="d-flex justify-content-between mb-4">
        <h2>User Role Manager</h2>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if(isset($msg)) echo "<div class='alert alert-success'>$msg</div>"; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Name / Email</th>
                        <th>Current Role</th>
                        <th>Change Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $row['id']; ?></td>
                        <td>
                            <strong><?php echo $row['full_name']; ?></strong><br>
                            <small class="text-muted"><?php echo $row['email']; ?></small>
                        </td>
                        <td>
                            <span class="badge bg-secondary"><?php echo strtoupper($row['role']); ?></span>
                        </td>
                        <form method="POST">
                            <td>
                                <select name="new_role" class="form-select form-select-sm">
                                    <option value="buyer" <?php if($row['role']=='buyer') echo 'selected'; ?>>Buyer</option>
                                    <option value="seller" <?php if($row['role']=='seller') echo 'selected'; ?>>Seller</option>
                                    <option value="manager" <?php if($row['role']=='manager') echo 'selected'; ?>>Property Manager</option>
                                    <option value="admin" <?php if($row['role']=='admin') echo 'selected'; ?>>Admin</option>
                                </select>
                                <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                            </td>
                            <td>
                                <button type="submit" name="update_role" class="btn btn-primary btn-sm">Update</button>
                            </td>
                        </form>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>