<?php
session_start();
include '../includes/db_connect.php';

// 1. SECURITY: STRICT ADMIN ONLY
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit(); }
$page = 'users';

// --- HANDLE ADD STAFF ---
if (isset($_POST['add_staff'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $check = $conn->query("SELECT id FROM users WHERE email='$email'");
    if ($check->num_rows > 0) {
        $err = "Email already exists!";
    } else {
        $conn->query("INSERT INTO users (full_name, email, phone, password, role, is_email_verified) VALUES ('$name', '$email', '$phone', '$pass', '$role', 1)");
        $msg = "New Staff Member Added Successfully.";
    }
}

// --- HANDLE UPDATE ROLE (NEW) ---
if (isset($_POST['update_role'])) {
    $uid = $conn->real_escape_string($_POST['user_id']);
    $new_role = $conn->real_escape_string($_POST['new_role']);
    
    if($conn->query("UPDATE users SET role='$new_role' WHERE id='$uid'")) {
        $msg = "Staff role updated successfully.";
    } else {
        $err = "Database Error: " . $conn->error;
    }
}

// --- HANDLE DELETE ---
if (isset($_GET['del'])) {
    $id = $conn->real_escape_string($_GET['del']);
    $conn->query("DELETE FROM users WHERE id='$id'");
    header("Location: users.php?view=" . $_GET['view']); exit();
}

// --- FILTER LOGIC ---
$view = isset($_GET['view']) ? $_GET['view'] : 'sellers';
$query_role = "";
$title = "";

if ($view == 'sellers') {
    $query_role = "role = 'seller'"; $title = "Seller & Broker Partners";
} elseif ($view == 'buyers') {
    $query_role = "role = 'buyer'"; $title = "Registered Buyers";
} elseif ($view == 'staff') {
    $query_role = "role IN ('manager', 'field_agent', 'marketing_agent')"; $title = "Internal Staff Team";
}

$sql = "SELECT * FROM users WHERE $query_role ORDER BY id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>User Management | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold text-dark mb-1"><?php echo $title; ?></h4>
                    <p class="text-muted small mb-0">Manage accounts, permissions, and staff roles.</p>
                </div>
                
                <?php if($view == 'staff'): ?>
                    <button class="btn text-white shadow-sm fw-bold" style="background-color: #F37021;" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                        <i class="bi bi-person-plus-fill me-2"></i> Add New Agent
                    </button>
                <?php endif; ?>
            </div>

            <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm d-inline-flex border">
                <li class="nav-item">
                    <a class="nav-link <?php echo ($view=='sellers')?'active bg-dark':'text-secondary'; ?>" href="?view=sellers">Sellers & Brokers</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($view=='buyers')?'active bg-dark':'text-secondary'; ?>" href="?view=buyers">Buyers</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($view=='staff')?'active bg-dark':'text-secondary'; ?>" href="?view=staff">Staff Members</a>
                </li>
            </ul>

            <?php if(isset($msg)) echo "<div class='alert alert-success border-0 shadow-sm'><i class='bi bi-check-circle me-2'></i>$msg</div>"; ?>
            <?php if(isset($err)) echo "<div class='alert alert-danger border-0 shadow-sm'><i class='bi bi-exclamation-triangle me-2'></i>$err</div>"; ?>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-secondary small text-uppercase">
                            <tr>
                                <th class="ps-4">User Identity</th>
                                <th>Assigned Role</th>
                                <th>Contact Details</th>
                                <th>Joined Date</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($result->num_rows > 0): while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold me-3 border" style="width: 40px; height: 40px;">
                                            <?php echo strtoupper(substr($row['full_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo $row['full_name']; ?></div>
                                            <div class="small text-muted">ID: #<?php echo $row['id']; ?></div>
                                        </div>
                                    </div>
                                </td>
                                
                                <td>
                                    <?php if($view == 'sellers'): ?>
                                        <span class="badge bg-info text-dark border border-info-subtle"><?php echo ucfirst($row['seller_type'] ?? 'Owner'); ?></span>
                                    <?php elseif($view == 'staff'): ?>
                                        <?php if($row['role']=='marketing_agent'): ?>
                                            <span class="badge bg-purple text-white shadow-sm" style="background-color: #6f42c1;">Marketing Desk</span>
                                        <?php elseif($row['role']=='manager'): ?>
                                            <span class="badge bg-dark text-white shadow-sm">Manager</span>
                                        <?php else: ?>
                                            <span class="badge bg-success text-white shadow-sm">Field Agent</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Buyer</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="small text-dark mb-1"><i class="bi bi-envelope me-2 text-muted"></i> <?php echo $row['email']; ?></div>
                                    <div class="small text-dark"><i class="bi bi-telephone me-2 text-muted"></i> <?php echo $row['phone']; ?></div>
                                </td>

                                <td class="text-muted small">
                                    <?php echo date('d M Y', strtotime($row['created_at'])); ?>
                                </td>

                                <td class="text-end pe-4">
                                    <?php if($view == 'staff' && $row['role'] !== 'admin'): ?>
                                        <button class="btn btn-sm btn-light border me-1" title="Change Role" 
                                                onclick="openEditModal('<?php echo $row['id']; ?>', '<?php echo $row['full_name']; ?>', '<?php echo $row['role']; ?>')">
                                            <i class="bi bi-pencil-square text-primary"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if($row['role'] !== 'admin'): ?>
                                        <a href="?view=<?php echo $view; ?>&del=<?php echo $row['id']; ?>" class="btn btn-sm btn-light border hover-danger" onclick="return confirm('Delete this user permanently?')" title="Delete">
                                            <i class="bi bi-trash text-danger"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="5" class="text-center py-5 text-muted">No records found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Staff Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <div class="mb-3"><label class="small fw-bold">Full Name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label class="small fw-bold">Email</label><input type="email" name="email" class="form-control" required></div>
                    <div class="mb-3"><label class="small fw-bold">Phone</label><input type="text" name="phone" class="form-control" required></div>
                    <div class="mb-3">
                        <label class="small fw-bold">Role Assignment</label>
                        <select name="role" class="form-select">
                            <option value="field_agent">Field Agent (Ground Staff)</option>
                            <option value="marketing_agent">Marketing Agent (Desk)</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="small fw-bold">Password</label><input type="text" name="password" class="form-control" value="Sonthillu@123" required></div>
                    <div class="d-grid"><button type="submit" name="add_staff" class="btn btn-primary fw-bold" style="background-color: #0F2C59;">Create Account</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Change User Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    
                    <div class="mb-3">
                        <label class="small fw-bold text-muted">Staff Member</label>
                        <input type="text" id="edit_user_name" class="form-control bg-light" readonly>
                    </div>

                    <div class="mb-4">
                        <label class="small fw-bold text-dark">Select New Role</label>
                        <select name="new_role" id="edit_user_role" class="form-select border-primary">
                            <option value="field_agent">Field Agent (Ground Staff)</option>
                            <option value="marketing_agent">Marketing Agent (Desk)</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>

                    <div class="d-grid">
                        <button type="submit" name="update_role" class="btn btn-warning fw-bold text-dark">
                            Update Permission
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function openEditModal(id, name, role) {
        document.getElementById('edit_user_id').value = id;
        document.getElementById('edit_user_name').value = name;
        document.getElementById('edit_user_role').value = role;
        
        // Open Bootstrap Modal via JS
        var myModal = new bootstrap.Modal(document.getElementById('editRoleModal'));
        myModal.show();
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>