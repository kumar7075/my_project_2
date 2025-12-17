<?php
session_start();
include '../includes/db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit(); }
$page = 'pricing';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($_POST['rules'] as $key => $value) {
        $val = $conn->real_escape_string($value); $key = $conn->real_escape_string($key);
        $conn->query("UPDATE pricing_rules SET rule_value='$val' WHERE rule_key='$key'");
    }
    $msg = "Rules updated successfully.";
}
$rules = []; $res = $conn->query("SELECT * FROM pricing_rules");
while($row = $res->fetch_assoc()) { $rules[$row['rule_key']] = $row; }
?>
<!DOCTYPE html><html lang="en"><head><title>Pricing | Admin</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet"></head>
<body><div class="container-fluid"><div class="row"><?php include 'sidebar.php'; ?>
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <h4 class="fw-bold text-dark mb-4">Pricing Engine Configuration</h4>
    <?php if(isset($msg)) echo "<div class='alert alert-success'>$msg</div>"; ?>
    <form method="POST">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card h-100 shadow-sm"><div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold text-primary">Percentage Premiums</h6></div><div class="card-body">
                    <div class="mb-3"><label class="small fw-bold">East Facing Extra (%)</label><input type="number" step="0.01" name="rules[east_facing_premium]" class="form-control" value="<?php echo $rules['east_facing_premium']['rule_value']; ?>"></div>
                    <div class="mb-3"><label class="small fw-bold">Corner Plot Extra (%)</label><input type="number" step="0.01" name="rules[corner_premium]" class="form-control" value="<?php echo $rules['corner_premium']['rule_value']; ?>"></div>
                </div></div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 shadow-sm"><div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold text-success">Fixed Costs</h6></div><div class="card-body">
                    <div class="mb-3"><label class="small fw-bold">Floor Rise Rate (₹/sft)</label><input type="number" step="0.01" name="rules[floor_rise_rate]" class="form-control" value="<?php echo $rules['floor_rise_rate']['rule_value']; ?>"></div>
                    <div class="mb-3"><label class="small fw-bold">Standard Amenities (₹)</label><input type="number" step="0.01" name="rules[amenity_standard]" class="form-control" value="<?php echo $rules['amenity_standard']['rule_value']; ?>"></div>
                </div></div>
            </div>
        </div>
        <div class="mt-4 text-end"><button type="submit" class="btn btn-lg text-white shadow-sm" style="background-color: var(--son-orange);">Save Configuration</button></div>
    </form>
</main></div></div></body></html>