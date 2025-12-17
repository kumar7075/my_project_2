<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied | Sonthillu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .error-card { max-width: 500px; width: 90%; border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .icon-box { width: 80px; height: 80px; background: #fde8e8; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto; }
    </style>
</head>
<body>

<div class="card error-card p-5 text-center">
    <div class="icon-box mb-4">
        <i class="bi bi-shield-lock-fill text-danger display-4"></i>
    </div>
    
    <h2 class="fw-bold text-dark mb-3">Access Denied</h2>
    
    <p class="text-muted mb-4">
        You do not have the required permissions to view this page. <br>
        This section requires <strong>Super Admin</strong> privileges.
    </p>
    
    <div class="d-grid gap-2">
        <a href="dashboard.php" class="btn btn-primary fw-bold py-2">
            <i class="bi bi-arrow-left me-2"></i> Return to Dashboard
        </a>
    </div>
</div>

</body>
</html>