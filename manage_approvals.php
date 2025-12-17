<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit(); }

// Add Authority
if (isset($_POST['add_auth'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $city = $conn->real_escape_string($_POST['city']);
    $conn->query("INSERT INTO property_approvals (authority_name, linked_city) VALUES ('$name', '$city')");
}

// Delete Authority
if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $conn->query("DELETE FROM property_approvals WHERE id=$id");
    header("Location: manage_approvals.php"); exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Approvals Manager | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h2 class="fw-bold mb-4">Regulatory Authorities</h2>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-dark text-white fw-bold">Add New Authority</div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="small fw-bold">Authority Name</label>
                                    <input type="text" name="name" class="form-control" placeholder="e.g. YTDA" required>
                                </div>
                                <div class="mb-3">
                                    <label class="small fw-bold">Linked City/Region</label>
                                    <input type="text" name="city" class="form-control" placeholder="e.g. Hyderabad" required>
                                </div>
                                <button type="submit" name="add_auth" class="btn btn-primary w-100 fw-bold">Add to List</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Authority</th>
                                        <th>Region</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $res = $conn->query("SELECT * FROM property_approvals ORDER BY linked_city");
                                    while($row = $res->fetch_assoc()):
                                    ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary"><?php echo $row['authority_name']; ?></td>
                                        <td><span class="badge bg-secondary"><?php echo $row['linked_city']; ?></span></td>
                                        <td class="text-end pe-4">
                                            <a href="manage_approvals.php?del=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>