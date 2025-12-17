<?php
session_start();
include 'includes/header.php';
include 'includes/db_connect.php';

// 1. SECURITY CHECK
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    echo "<script>window.location.href='login.php';</script>";
    exit();
}

// 2. CHECK STATUS
$user_id = $_SESSION['user_id'];
$sql = "SELECT status, admin_remarks FROM seller_kyc WHERE user_id = '$user_id' ORDER BY id DESC LIMIT 1";
$result = $conn->query($sql);
$kyc_data = $result->fetch_assoc();
$status = $kyc_data['status'] ?? 'new';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            
            <div class="text-center mb-4">
                <h2 class="fw-bold text-secondary">Seller Verification</h2>
                <p class="text-muted">You must verify your identity to make your listings live.</p>
            </div>

            <?php if ($status == 'pending'): ?>
                <div class="card shadow-sm border-0 p-5 text-center rounded-4">
                    <div class="mb-3 text-warning">
                        <i class="bi bi-clock-history display-1"></i>
                    </div>
                    <h3 class="fw-bold">Verification Pending</h3>
                    <p class="text-muted lead fs-6">
                        Thank you for submitting your documents. Our Admin team is currently verifying them.
                    </p>
                    <div class="alert alert-warning border mt-3">
                        <small><i class="bi bi-info-circle me-1"></i> You can list properties once approved (approx 24 hrs).</small>
                    </div>
                    <a href="index.php" class="btn btn-outline-dark mt-2">Back to Home</a>
                </div>
            
            <?php elseif ($status == 'approved'): ?>
                <div class="card shadow-sm border-0 p-5 text-center rounded-4">
                    <div class="mb-3 text-success">
                        <i class="bi bi-patch-check-fill display-1"></i>
                    </div>
                    <h3 class="fw-bold text-success">Account Verified!</h3>
                    <p class="text-muted">You are now an authorized seller.</p>
                    <a href="add_property.php" class="btn btn-primary mt-3 px-4 fw-bold">List Another Property</a>
                </div>

            <?php else: ?>
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                    
                    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'prop_saved'): ?>
                    <div class="alert alert-success m-0 rounded-0 border-0 text-center p-4">
                        <i class="bi bi-check-circle-fill fs-1"></i>
                        <h4 class="mt-2 fw-bold">Property Saved Successfully!</h4>
                        <p class="mb-0 small">Your property is stored safely in our system.</p>
                        <hr>
                        <small class="text-dark fw-bold">One Last Step: Verify your Identity to publish it.</small>
                    </div>
                    <?php endif; ?>

                    <?php if ($status == 'rejected'): ?>
                        <div class="alert alert-danger m-0 rounded-0 border-0 text-center">
                            <strong><i class="bi bi-x-circle-fill"></i> Previous Attempt Rejected</strong><br>
                            <small>Admin Note: <?php echo $kyc_data['admin_remarks']; ?></small>
                        </div>
                    <?php endif; ?>

                    <div class="card-header bg-secondary text-white p-4 text-center">
                        <h5 class="mb-0 fw-bold">KYC Document Upload</h5>
                    </div>

                    <div class="card-body p-4 p-md-5">
                        <form action="kyc_handler.php" method="POST" enctype="multipart/form-data">
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Select ID Type <span class="text-danger">*</span></label>
                                <select name="document_type" id="docType" class="form-select py-3" required onchange="updateFields()">
                                    <option value="">-- Choose One --</option>
                                    <option value="aadhaar">Aadhaar Card</option>
                                    <option value="pan">PAN Card</option>
                                </select>
                            </div>

                            <div class="mb-3 d-none" id="numberField">
                                <label class="form-label fw-bold" id="numberLabel">Document Number</label>
                                <input type="text" name="document_number" id="numberInput" class="form-control py-3" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Upload Photo / PDF <span class="text-danger">*</span></label>
                                <input type="file" name="document_image" class="form-control" accept="image/*,.pdf" required>
                                <small class="text-muted">Clear photo of front side (Max 2MB)</small>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg fw-bold py-3">Submit for Verification</button>
                            </div>

                        </form>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function updateFields() {
    let type = document.getElementById('docType').value;
    let field = document.getElementById('numberField');
    let label = document.getElementById('numberLabel');
    let input = document.getElementById('numberInput');

    if (type === 'aadhaar') {
        field.classList.remove('d-none');
        label.innerText = "Aadhaar Number (12 Digits)";
        input.placeholder = "e.g. 1234 5678 9012";
    } else if (type === 'pan') {
        field.classList.remove('d-none');
        label.innerText = "PAN Number (10 Characters)";
        input.placeholder = "e.g. ABCDE1234F";
    } else {
        field.classList.add('d-none');
    }
}
</script>

<?php include 'includes/footer.php'; ?>