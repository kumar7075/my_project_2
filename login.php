<?php
session_start();
include 'includes/db_connect.php';

// 1. CAPTURE REDIRECT URL
if (isset($_GET['redirect'])) {
    $_SESSION['redirect_url'] = $_GET['redirect'];
}

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        
        if (password_verify($password, $row['password'])) {
            
            // EMAIL VERIFICATION CHECK
            if ($row['is_email_verified'] == 0 && $row['role'] !== 'admin') {
                $_SESSION['temp_email'] = $email; 
                header("Location: verify_otp.php?msg=verification_required");
                exit();
            }

            // LOGIN SUCCESS
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['full_name'] = $row['full_name'];

            // --- SMART REDIRECT LOGIC ---
            if (isset($_SESSION['redirect_url'])) {
                $url = $_SESSION['redirect_url'];
                unset($_SESSION['redirect_url']); 
                header("Location: " . $url);
                exit();
            }

            // DEFAULT REDIRECTS
            if ($row['role'] == 'admin') header("Location: admin/dashboard.php");
            elseif (in_array($row['role'], ['field_agent', 'marketing_agent'])) header("Location: staff_dashboard.php");
            elseif ($row['role'] == 'seller') header("Location: my_listings.php");
            else header("Location: index.php");
            exit();

        } else {
            $msg = "<div class='alert alert-danger'><i class='bi bi-x-circle'></i> Incorrect Password</div>";
        }
    } else {
        $msg = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Email not found. <a href='register.php' class='fw-bold'>Register?</a></div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sonthillu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .auth-wrapper { min-height: 100vh; display: flex; }
        
        /* Left Side (Cover) - Matching Register Page */
        .auth-cover {
            flex: 1;
            /* Gradient matches register.php exactly */
            background: linear-gradient(135deg, rgba(243, 112, 33, 0.9), rgba(15, 44, 89, 0.8)), url('assets/img/hero-bg.jpg') center/cover;
            display: flex; flex-direction: column; justify-content: center; padding: 60px; color: white;
        }
        
        /* Right Side (Form) */
        .auth-form-side { 
            flex: 0 0 500px; 
            background: white; 
            display: flex; flex-direction: column; justify-content: center; 
            padding: 50px; 
        }
        
        /* Input Focus Color */
        .form-floating .form-control:focus { 
            border-color: #0F2C59; 
            box-shadow: 0 0 0 0.25rem rgba(15, 44, 89, 0.25); 
        }
        
        /* Mobile Responsive */
        @media (max-width: 991px) { 
            .auth-cover { display: none; } 
            .auth-form-side { flex: 1; width: 100%; } 
        }
    </style>
</head>
<body>

<div class="auth-wrapper">
    
    <div class="auth-cover">
        <h1 class="display-3 fw-bold mb-3">Welcome Back!</h1>
        <p class="fs-4 text-white-75 mb-4">Access your dashboard to manage properties, view leads, and track analytics.</p>
        <div class="mt-4">
            <div class="d-flex align-items-center mb-3">
                <div class="bg-white text-dark rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                    <i class="bi bi-house-door-fill fs-4"></i>
                </div>
                <div>
                    <h5 class="mb-0 fw-bold">Manage Listings</h5>
                    <small class="text-white-50">Edit prices & upload photos instantly.</small>
                </div>
            </div>
            <div class="d-flex align-items-center">
                <div class="bg-white text-dark rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                    <i class="bi bi-graph-up-arrow fs-4"></i>
                </div>
                <div>
                    <h5 class="mb-0 fw-bold">Track Growth</h5>
                    <small class="text-white-50">See how many buyers viewed your property.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="mb-4">
            <h2 class="fw-bold text-dark">Log In</h2>
            <p class="text-muted">Don't have an account? <a href="register.php" class="text-decoration-none fw-bold text-primary">Sign up</a></p>
        </div>

        <?php echo $msg; ?>

        <?php if(isset($_GET['redirect']) || isset($_SESSION['redirect_url'])): ?>
            <div class="alert alert-primary border-0 d-flex align-items-center mb-4">
                <i class="bi bi-info-circle-fill fs-4 me-3"></i>
                <div class="small">Please login to continue to the property page.</div>
            </div>
        <?php endif; ?>

        <form method="POST">
            
            <div class="form-floating mb-3">
                <input type="email" name="email" class="form-control" id="logEmail" placeholder="name@example.com" required>
                <label for="logEmail">Email Address</label>
            </div>
            
            <div class="form-floating mb-3">
                <input type="password" name="password" class="form-control" id="logPass" placeholder="Password" required>
                <label for="logPass">Password</label>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember">
                    <label class="form-check-label small text-muted" for="remember">Remember me</label>
                </div>
                <a href="forgot_password.php" class="small text-decoration-none fw-bold">Forgot Password?</a>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold fs-5 shadow-sm">
                Log In <i class="bi bi-arrow-right ms-2"></i>
            </button>

            <div class="text-center mt-4">
                <a href="index.php" class="text-decoration-none small text-muted">
                    <i class="bi bi-arrow-left me-1"></i> Back to Home
                </a>
            </div>

        </form>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>