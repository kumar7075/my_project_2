<?php
session_start();
include 'includes/db_connect.php';
include 'includes/mailer.php';

$msg = "";

// CAPTURE REDIRECT (If user clicked "Add Property" but had to register first)
if (isset($_GET['redirect'])) {
    $_SESSION['redirect_url'] = $_GET['redirect'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // ... (Same inputs as before) ...
    $name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $role = $_POST['role'];
    $pass = $_POST['password'];
    $cpass = $_POST['confirm_password'];

    if ($pass !== $cpass) {
        $msg = "<div class='alert alert-danger'><i class='bi bi-x-circle'></i> Passwords do not match.</div>";
    } elseif (strlen($pass) < 8) {
        $msg = "<div class='alert alert-danger'><i class='bi bi-shield-x'></i> Password is too weak.</div>";
    } else {
        $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $msg = "<div class='alert alert-warning'>Email already exists. <a href='login.php' class='fw-bold'>Log in?</a></div>";
        } else {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $otp = rand(100000, 999999);
            
            $sql = "INSERT INTO users (full_name, email, phone, password, role, otp_code, is_email_verified) 
                    VALUES ('$name', '$email', '$phone', '$hashed', '$role', '$otp', 0)";
            
            if ($conn->query($sql) === TRUE) {
                // Send Email
                $body = getEmailTemplate("Verify Account", "Your OTP is: <h1 style='color:#F37021'>$otp</h1>");
                sendEmail($email, "Verify Your Email", $body);
                
                $_SESSION['temp_email'] = $email;
                header("Location: verify_otp.php"); // Go to OTP page
                exit();
            } else {
                $msg = "<div class='alert alert-danger'>System Error. Please try again.</div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Sonthillu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .auth-wrapper { min-height: 100vh; display: flex; }
        .auth-cover {
            flex: 1;
            background: linear-gradient(135deg, rgba(243, 112, 33, 0.9), rgba(15, 44, 89, 0.8)), url('assets/img/hero-bg.jpg') center/cover;
            display: flex; flex-direction: column; justify-content: center; padding: 60px; color: white;
        }
        .auth-form-side { flex: 0 0 550px; background: white; display: flex; flex-direction: column; justify-content: center; padding: 50px; overflow-y: auto; }
        .form-floating .form-control:focus { border-color: #0F2C59; box-shadow: 0 0 0 0.25rem rgba(15, 44, 89, 0.25); }
        @media (max-width: 991px) { .auth-cover { display: none; } .auth-form-side { flex: 1; width: 100%; } }
    </style>
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-cover">
        <h1 class="display-3 fw-bold mb-3">Join Sonthillu.</h1>
        <p class="fs-4 text-white-75 mb-4">Create an account to start listing properties or finding your dream home.</p>
        <ul class="list-unstyled fs-5">
            <li class="mb-3"><i class="bi bi-check-circle-fill me-2 text-warning"></i> Post Unlimited Properties</li>
            <li class="mb-3"><i class="bi bi-check-circle-fill me-2 text-warning"></i> Get Direct Leads</li>
            <li class="mb-3"><i class="bi bi-check-circle-fill me-2 text-warning"></i> Advanced Analytics</li>
        </ul>
    </div>

    <div class="auth-form-side">
        <div class="mb-4">
            <h2 class="fw-bold text-dark">Create Account</h2>
            <p class="text-muted">Already have an account? <a href="login.php" class="text-decoration-none fw-bold text-primary">Log in</a></p>
        </div>

        <?php echo $msg; ?>

        <form method="POST" id="regForm">
            <div class="row g-2">
                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="text" name="full_name" class="form-control" id="fName" placeholder="Name" required>
                        <label for="fName">Full Name</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating mb-3">
                        <input type="text" name="phone" class="form-control" id="fPhone" placeholder="Phone" required>
                        <label for="fPhone">Phone Number</label>
                    </div>
                </div>
            </div>

            <div class="form-floating mb-3">
                <input type="email" name="email" class="form-control" id="fEmail" placeholder="Email" required>
                <label for="fEmail">Email Address</label>
            </div>

            <div class="form-floating mb-3">
                <select name="role" class="form-select" id="fRole">
                    <option value="buyer">I want to Buy Properties</option>
                    <option value="seller">I want to Sell Properties</option>
                </select>
                <label for="fRole">I am a...</label>
            </div>

            <div class="form-floating mb-1">
                <input type="password" name="password" class="form-control" id="fPass" placeholder="Password" required onkeyup="checkStrength()">
                <label for="fPass">Create Password</label>
            </div>
            <div class="progress mb-3" style="height: 4px;">
                <div class="progress-bar" id="passStrength" style="width: 0%"></div>
            </div>

            <div class="form-floating mb-3">
                <input type="password" name="confirm_password" class="form-control" id="fCPass" placeholder="Confirm" required>
                <label for="fCPass">Confirm Password</label>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="terms" required>
                <label class="form-check-label small text-muted" for="terms">
                    I agree to the <a href="terms.php" target="_blank" class="text-decoration-none">Terms of Service</a> & <a href="privacy.php" target="_blank" class="text-decoration-none">Privacy Policy</a>
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold fs-5 shadow-sm">Sign Up</button>
        </form>
    </div>
</div>

<script>
    function checkStrength() {
        let val = document.getElementById('fPass').value;
        let bar = document.getElementById('passStrength');
        let strong = new RegExp("^(?=.*[0-9])(?=.*[!@#\$%\^&\*])(?=.{8,})");
        
        if(strong.test(val)) {
            bar.className = "progress-bar bg-success"; bar.style.width = "100%";
        } else if(val.length > 5) {
            bar.className = "progress-bar bg-warning"; bar.style.width = "50%";
        } else {
            bar.className = "progress-bar bg-danger"; bar.style.width = "20%";
        }
    }
</script>
</body>
</html>