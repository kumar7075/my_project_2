<?php
// Enable Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../includes/db_connect.php';

// 1. CHECK IF LOGGED IN
if (!isset($_SESSION['user_id'])) { 
    header("Location: ../login.php"); 
    exit(); 
}

// 2. CHECK ROLE (The New Warning Logic)
if ($_SESSION['role'] !== 'admin') {
    // If user is a Manager (or anyone else), send them to warning page
    header("Location: unauthorized.php"); 
    exit(); 
}

$msg = "";

// --- HELPER FUNCTION TO SAVE SETTINGS ---
function saveSettings($conn, $data) {
    foreach ($data as $key => $val) {
        $val = $conn->real_escape_string($val);
        $check = $conn->query("SELECT setting_key FROM site_settings WHERE setting_key='$key'");
        if($check->num_rows > 0) {
            $conn->query("UPDATE site_settings SET setting_value='$val' WHERE setting_key='$key'");
        } else {
            $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$key', '$val')");
        }
    }
}

// --- 1. HANDLE CONTACT FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_contact'])) {
    $contact_data = [
        'contact_phone' => $_POST['contact_phone'],
        'contact_email' => $_POST['contact_email'],
        'contact_whatsapp' => $_POST['contact_whatsapp'],
        'contact_address' => $_POST['contact_address']
    ];
    saveSettings($conn, $contact_data);
    $msg = "Contact details updated successfully!";
}

// --- 2. HANDLE SMTP FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_smtp'])) {
    $smtp_data = [
        'smtp_host' => $_POST['smtp_host'],
        'smtp_port' => $_POST['smtp_port'],
        'smtp_user' => $_POST['smtp_user'],
        'smtp_pass' => $_POST['smtp_pass']
    ];
    saveSettings($conn, $smtp_data);
    $msg = "SMTP Email settings updated successfully!";
}

// --- FETCH ALL SETTINGS ---
$settings = [];
$res = $conn->query("SELECT * FROM site_settings");
if($res) {
    while($row = $res->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Global Settings | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h2 class="fw-bold mb-4">Global Site Settings</h2>
            
            <?php if($msg) echo "<div class='alert alert-success border-0 shadow-sm mb-4'><i class='bi bi-check-circle-fill me-2'></i> $msg</div>"; ?>

            <div class="row g-4">
                
                <div class="col-lg-6">
                    <form method="POST">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-header bg-white p-3 border-bottom">
                                <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-info-circle-fill me-2"></i> Contact Information</h5>
                            </div>
                            <div class="card-body p-4">
                                <div class="mb-3">
                                    <label class="form-label fw-bold small text-muted">Official Phone Number</label>
                                    <input type="text" name="contact_phone" class="form-control" 
                                           value="<?php echo $settings['contact_phone'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold small text-muted">WhatsApp Number</label>
                                    <input type="text" name="contact_whatsapp" class="form-control" 
                                           value="<?php echo $settings['contact_whatsapp'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold small text-muted">Support Email</label>
                                    <input type="email" name="contact_email" class="form-control" 
                                           value="<?php echo $settings['contact_email'] ?? ''; ?>" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold small text-muted">Office Address</label>
                                    <textarea name="contact_address" class="form-control" rows="3" required><?php echo $settings['contact_address'] ?? ''; ?></textarea>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" name="save_contact" class="btn btn-primary fw-bold">
                                        Save Contact Info
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-lg-6">
                    <div class="accordion shadow-sm border-0" id="smtpAccordion">
                        <div class="accordion-item border-0">
                            
                            <h2 class="accordion-header" id="headingSmtp">
                                <button class="accordion-button collapsed bg-dark text-white fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSmtp" aria-expanded="false" aria-controls="collapseSmtp">
                                    <i class="bi bi-envelope-at-fill me-2"></i> Email Server (SMTP) Settings
                                </button>
                            </h2>
                            
                            <div id="collapseSmtp" class="accordion-collapse collapse" aria-labelledby="headingSmtp" data-bs-parent="#smtpAccordion">
                                <div class="accordion-body p-4">
                                    
                                    <div class="alert alert-warning border small d-flex align-items-center mb-3">
                                        <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
                                        <div><strong>Warning:</strong> Changing these settings will affect OTP and notification emails. Edit only if necessary.</div>
                                    </div>

                                    <form method="POST">
                                        <div class="row g-3 mb-3">
                                            <div class="col-md-8">
                                                <label class="form-label fw-bold small text-muted">SMTP Host</label>
                                                <input type="text" name="smtp_host" class="form-control bg-light" placeholder="smtp.gmail.com" 
                                                       value="<?php echo $settings['smtp_host'] ?? ''; ?>">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold small text-muted">Port</label>
                                                <input type="text" name="smtp_port" class="form-control bg-light" placeholder="465" 
                                                       value="<?php echo $settings['smtp_port'] ?? ''; ?>">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-bold small text-muted">Email Username</label>
                                            <input type="text" name="smtp_user" class="form-control bg-light" placeholder="you@gmail.com" 
                                                   value="<?php echo $settings['smtp_user'] ?? ''; ?>">
                                        </div>
                                        <div class="mb-4">
                                            <label class="form-label fw-bold small text-muted">App Password</label>
                                            <div class="input-group">
                                                <input type="password" name="smtp_pass" id="smtpPass" class="form-control bg-light" 
                                                       value="<?php echo $settings['smtp_pass'] ?? ''; ?>">
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePass()"><i class="bi bi-eye"></i></button>
                                            </div>
                                            <small class="text-muted" style="font-size: 0.75rem;">(Use App Password, not login password)</small>
                                        </div>

                                        <div class="d-grid">
                                            <button type="submit" name="save_smtp" class="btn btn-dark fw-bold">
                                                Save SMTP Settings
                                            </button>
                                        </div>
                                    </form>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

<script>
function togglePass() {
    var x = document.getElementById("smtpPass");
    if (x.type === "password") { x.type = "text"; } else { x.type = "password"; }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>