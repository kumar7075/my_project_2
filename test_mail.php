<?php
session_start();
include 'includes/db_connect.php';

// 1. GET PROPERTY ID
if (!isset($_GET['id'])) { echo "<script>window.location.href='index.php';</script>"; exit(); }
$prop_id = $conn->real_escape_string($_GET['id']);

// 2. FETCH DETAILS
$sql = "SELECT * FROM properties WHERE id = '$prop_id'";
$result = $conn->query($sql);
if ($result->num_rows == 0) { echo "<h3 class='text-center py-5'>Property not found.</h3>"; exit(); }

// --- FIX: Renamed variable from $row to $listing ---
$listing = $result->fetch_assoc(); 

// 3. FETCH CONTACT SETTINGS (For Broker Card)
$settings = [];
$set_res = $conn->query("SELECT * FROM site_settings");
while($s_row = $set_res->fetch_assoc()) { $settings[$s_row['setting_key']] = $s_row['setting_value']; }
$phone = $settings['contact_phone'] ?? '9876543210';
$whatsapp = $settings['contact_whatsapp'] ?? '9876543210';

include 'includes/header.php';
?>

<style>
    .prop-hero { height: 500px; position: relative; overflow: hidden; border-radius: 0 0 20px 20px; background: #eee; }
    .prop-hero img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
    .prop-hero:hover img { transform: scale(1.05); }
    .feature-box { background: #fff; border: 1px solid #eee; border-radius: 10px; padding: 15px; text-align: center; height: 100%; transition: 0.3s; }
    .feature-box:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
</style>

<div class="prop-hero" onclick="openGallery()">
    <img src="uploads/properties/<?php echo $listing['image_main']; ?>" id="mainHeroImage" alt="Property">
    <div class="position-absolute bottom-0 start-0 p-5 w-100 text-white" style="background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);">
        <span class="badge bg-warning text-dark mb-2 text-uppercase fw-bold shadow">Residential <?php echo $listing['property_type']; ?></span>
        <h1 class="display-4 fw-bold mb-0"><?php echo $listing['title']; ?></h1>
        <p class="fs-5 opacity-75"><i class="bi bi-geo-alt-fill"></i> <?php echo $listing['city']; ?></p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                <h2 class="text-primary fw-bold mb-0">₹ <?php echo number_format($listing['price']); ?></h2>
                <span class="fw-bold bg-light px-3 py-1 rounded border">ID: SONT-<?php echo $prop_id; ?></span>
            </div>

            <h4 class="fw-bold text-secondary mb-3">Highlights</h4>
            <div class="row g-3 mb-5">
                
                <div class="col-6 col-md-4">
                    <div class="feature-box">
                        <i class="bi bi-aspect-ratio fs-3 text-primary"></i>
                        <h6 class="text-muted mt-2 mb-0 small fw-bold">AREA SIZE</h6>
                        <span class="fw-bold text-dark"><?php echo $listing['area_size']; ?></span>
                    </div>
                </div>

                <?php if(!empty($listing['facing'])): ?>
                <div class="col-6 col-md-4">
                    <div class="feature-box">
                        <i class="bi bi-compass fs-3 text-primary"></i>
                        <h6 class="text-muted mt-2 mb-0 small fw-bold">FACING</h6>
                        <span class="fw-bold text-dark"><?php echo $listing['facing']; ?></span>
                    </div>
                </div>
                <?php endif; ?>

                <?php if(!empty($listing['project_name'])): ?>
                <div class="col-6 col-md-4">
                    <div class="feature-box">
                        <i class="bi bi-building fs-3 text-primary"></i>
                        <h6 class="text-muted mt-2 mb-0 small fw-bold">PROJECT</h6>
                        <span class="fw-bold text-dark"><?php echo $listing['project_name']; ?></span>
                    </div>
                </div>
                <?php endif; ?>

                <?php if(!empty($listing['unit_number'])): ?>
                <div class="col-6 col-md-4">
                    <div class="feature-box">
                        <i class="bi bi-hash fs-3 text-primary"></i>
                        <h6 class="text-muted mt-2 mb-0 small fw-bold">UNIT NO</h6>
                        <span class="fw-bold text-dark"><?php echo $listing['unit_number']; ?></span>
                    </div>
                </div>
                <?php endif; ?>

                <?php if(!empty($listing['road_width'])): ?>
                <div class="col-6 col-md-4">
                    <div class="feature-box">
                        <i class="bi bi-signpost-2 fs-3 text-primary"></i>
                        <h6 class="text-muted mt-2 mb-0 small fw-bold">ROAD WIDTH</h6>
                        <span class="fw-bold text-dark"><?php echo $listing['road_width']; ?></span>
                    </div>
                </div>
                <?php endif; ?>

                <div class="col-6 col-md-4">
                    <div class="feature-box bg-success bg-opacity-10 border-success">
                        <i class="bi bi-shield-check fs-3 text-success"></i>
                        <h6 class="text-success mt-2 mb-0 small fw-bold">STATUS</h6>
                        <span class="fw-bold text-dark">Verified</span>
                    </div>
                </div>
            </div>

            <h4 class="fw-bold text-secondary mb-3">Description</h4>
            <div class="bg-white p-4 rounded shadow-sm border mb-5">
                <p class="text-secondary mb-0" style="line-height: 1.8;"><?php echo nl2br($listing['description']); ?></p>
            </div>

            <?php if(!empty($listing['google_map_link'])): ?>
            <div class="mb-4">
                <h4 class="fw-bold text-secondary mb-3">Location</h4>
                <div class="p-3 border rounded bg-white shadow-sm d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1 fw-bold text-dark"><i class="bi bi-pin-map-fill text-danger"></i> Address</h6>
                        <small class="text-muted"><?php echo $listing['address_full']; ?></small>
                    </div>
                    <a href="<?php echo $listing['google_map_link']; ?>" target="_blank" class="btn btn-outline-primary fw-bold btn-sm">View on Map</a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-lg mb-4" style="background-color: #0F2C59; position: sticky; top: 100px;">
                <div class="card-body p-4 text-center">
                    <div class="bg-white d-inline-block p-1 rounded-circle mb-3">
                        <img src="assets/img/logo.jpg" alt="Agent" style="width: 90px; height: 90px; border-radius: 50%; object-fit: contain;">
                    </div>
                    <h4 class="text-white fw-bold">Sonthillu Brokerage</h4>
                    <p class="text-white-50 mb-4">Official Property Manager</p>
                    <div class="d-grid gap-3">
                        <a href="tel:+91<?php echo $phone; ?>" class="btn btn-light fw-bold py-3 text-primary"><i class="bi bi-telephone-fill me-2"></i> Call Agent</a>
                        <a href="https://wa.me/91<?php echo $whatsapp; ?>" class="btn btn-outline-light fw-bold py-3"><i class="bi bi-whatsapp me-2"></i> WhatsApp</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="imageGallery" class="gallery-modal">
    <span class="close-gallery" onclick="document.getElementById('imageGallery').style.display='none'">&times;</span>
    <img id="galleryMainImg" class="modal-content-img" src="">
</div>

<script>
    function openGallery() {
        var img = document.getElementById('mainHeroImage');
        if (img && img.src) {
            document.getElementById('imageGallery').style.display = "flex";
            document.getElementById('galleryMainImg').src = img.src;
        }
    }
</script>

<?php include 'includes/footer.php'; ?>