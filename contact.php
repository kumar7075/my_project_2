<?php
include 'includes/header.php'; // Header fetches the settings automatically
?>

<div class="bg-light py-5">
    <div class="container">
        <div class="row g-5 align-items-center">
            
            <div class="col-md-5">
                <h1 class="fw-bold mb-3">Get in Touch</h1>
                <p class="text-muted mb-5">Have questions about buying or selling? Our support team is here to help.</p>
                
                <div class="card border-0 shadow-sm p-4 rounded-4 mb-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                            <i class="bi bi-telephone-fill text-primary fs-4"></i>
                        </div>
                        <div>
                            <small class="text-muted fw-bold text-uppercase">Call Us</small>
                            <h5 class="mb-0 fw-bold text-dark">+91 <?php echo $phone; ?></h5>
                        </div>
                    </div>

                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-success bg-opacity-10 p-3 rounded-circle me-3">
                            <i class="bi bi-whatsapp text-success fs-4"></i>
                        </div>
                        <div>
                            <small class="text-muted fw-bold text-uppercase">WhatsApp</small>
                            <h5 class="mb-0 fw-bold text-dark">+91 <?php echo $whatsapp; ?></h5>
                        </div>
                    </div>

                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-warning bg-opacity-10 p-3 rounded-circle me-3">
                            <i class="bi bi-envelope-fill text-warning fs-4"></i>
                        </div>
                        <div>
                            <small class="text-muted fw-bold text-uppercase">Email</small>
                            <h5 class="mb-0 fw-bold text-dark"><?php echo $email; ?></h5>
                        </div>
                    </div>

                    <div class="d-flex align-items-center">
                        <div class="bg-danger bg-opacity-10 p-3 rounded-circle me-3">
                            <i class="bi bi-geo-alt-fill text-danger fs-4"></i>
                        </div>
                        <div>
                            <small class="text-muted fw-bold text-uppercase">Head Office</small>
                            <p class="mb-0 fw-bold text-dark small"><?php echo $settings['contact_address']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card border-0 shadow-lg overflow-hidden rounded-4" style="min-height: 450px;">
                   <iframe 
                       src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d243208.1740669146!2d80.4654877395568!3d16.51016834015682!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3a35eff9482d944b%3A0x939b7c84ab40069e!2sVijayawada%2C%20Andhra%20Pradesh!5e0!3m2!1sen!2sin!4v1700000000000!5m2!1sen!2sin" 
                       width="100%" height="500" style="border:0;" allowfullscreen="" loading="lazy">
                   </iframe>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>