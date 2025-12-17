<div class="container mt-5">
    <h3>Verify Your Account</h3>
    <form action="upload_kyc_handler.php" method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">Document Type</label>
            <select name="doc_type" class="form-select" required>
                <option value="aadhaar">Aadhaar Card</option>
                <option value="pan">PAN Card</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Upload Clear Photo</label>
            <input type="file" name="doc_image" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Submit for Verification</button>
    </form>
</div>