<?php
// 1. ENABLE ERROR REPORTING
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

// 2. CHECK ID
if (!isset($_GET['id']) || empty($_GET['id'])) { 
    echo "<div class='container py-5 text-center'><h3>Invalid Request</h3><a href='properties.php' class='btn btn-primary'>Go Back</a></div>"; 
    exit(); 
}
$pid = $conn->real_escape_string($_GET['id']);

// 3. HANDLE VISIT REQUEST (NEW FEATURE)
$visit_msg = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_visit'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php?redirect=" . urlencode("property_details.php?id=$pid"));
        exit();
    }
    
    $uid = $_SESSION['user_id'];
    $date = $conn->real_escape_string($_POST['visit_date']);
    $slot = $conn->real_escape_string($_POST['visit_slot']);
    
    $sql = "INSERT INTO visit_requests (property_id, user_id, visit_date, visit_slot) VALUES ('$pid', '$uid', '$date', '$slot')";
    if ($conn->query($sql)) {
        $visit_msg = "<div class='alert alert-success border-0 shadow-sm'><i class='bi bi-check-circle-fill me-2'></i> Request received! Our team will confirm shortly.</div>";
    } else {
        $visit_msg = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
    }
}

// 4. FETCH PROPERTY
$sql = "SELECT p.*, u.full_name, u.phone, u.email, u.role 
        FROM properties p 
        JOIN users u ON p.seller_id = u.id 
        WHERE p.id = '$pid'";

$res = $conn->query($sql);
if (!$res || $res->num_rows == 0) { 
    echo "<div class='container py-5 text-center'><h3>Property Not Found</h3><a href='properties.php' class='btn btn-primary'>View All</a></div>"; 
    exit(); 
}
$row = $res->fetch_assoc();

$city_code = isset($row['city']) ? strtoupper(substr($row['city'], 0, 3)) : 'GEN';
$prop_id_formatted = "SH-" . $city_code . "-" . str_pad($row['id'], 4, '0', STR_PAD_LEFT);

// 5. IMAGES
$images = [];
$main_img = !empty($row['image_main']) ? $row['image_main'] : 'default.jpg';
$images[] = ['src' => $main_img, 'cat' => 'Main Elevation'];

$img_res = $conn->query("SELECT * FROM property_images WHERE property_id = '$pid'");
if ($img_res) {
    while($img = $img_res->fetch_assoc()) {
        $images[] = ['src' => $img['image_path'], 'cat' => ucfirst(str_replace('_', ' ', $img['category']))];
    }
}

function formatMoney($amount) {
    if ($amount >= 10000000) return '₹ ' . round($amount / 10000000, 2) . ' Cr';
    if ($amount >= 100000) return '₹ ' . round($amount / 100000, 2) . ' L';
    return '₹ ' . number_format($amount);
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css"/>
<style>
    .scrolling-wrapper { overflow-x: auto; white-space: nowrap; padding-bottom: 5px; }
    .card-img-block { display: inline-block; width: 100px; height: 70px; margin-right: 8px; cursor: pointer; border-radius: 6px; overflow: hidden; border: 2px solid transparent; opacity: 0.7; transition: 0.2s; }
    .card-img-block.active-thumb, .card-img-block:hover { border-color: #F37021; opacity: 1; }
    .card-img-block img { width: 100%; height: 100%; object-fit: cover; }
    .main-img-container { cursor: zoom-in; position: relative; }
</style>

<div class="container py-4">
    
    <div class="d-flex justify-content-between align-items-center mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><?php echo htmlspecialchars($row['city']); ?></li>
                <li class="breadcrumb-item active"><?php echo $prop_id_formatted; ?></li>
            </ol>
        </nav>
        <span class="badge bg-dark fs-6 font-monospace"><?php echo $prop_id_formatted; ?></span>
    </div>

    <div class="row g-4">
        
        <div class="col-lg-8">
            
            <div class="main-img-container rounded-4 overflow-hidden shadow-sm mb-3 bg-black d-flex align-items-center justify-content-center" style="height: 450px;" onclick="openLightbox(currentIndex)">
                <img id="mainDisplay" src="uploads/properties/<?php echo $images[0]['src']; ?>" class="w-100 h-100 object-fit-cover">
                <div class="position-absolute top-0 start-0 m-3 d-flex gap-2">
                    <?php if(!empty($row['regulatory_authority'])): ?>
                        <span class="badge bg-success border border-white px-3 py-2 shadow"><i class="bi bi-patch-check-fill me-1"></i> <?php echo $row['regulatory_authority']; ?> Approved</span>
                    <?php endif; ?>
                </div>
                <div class="position-absolute bottom-0 end-0 m-3 overlay-btn"><button class="btn btn-light rounded-pill shadow fw-bold btn-sm px-3"><i class="bi bi-arrows-fullscreen me-2"></i> View Photos</button></div>
            </div>

            <div class="scrolling-wrapper mb-4">
                <?php foreach($images as $index => $img): ?>
                <div class="card-img-block shadow-sm <?php echo ($index==0)?'active-thumb':''; ?>" onclick="event.stopPropagation(); changePreview(<?php echo $index; ?>, this)">
                    <img src="uploads/properties/<?php echo $img['src']; ?>">
                </div>
                <?php endforeach; ?>
            </div>

            <div style="display:none;" id="gallery-container">
                <?php foreach($images as $img): ?>
                <a href="uploads/properties/<?php echo $img['src']; ?>" data-fancybox="gallery" data-caption="<?php echo $img['cat']; ?>"><img src="uploads/properties/<?php echo $img['src']; ?>" /></a>
                <?php endforeach; ?>
            </div>

            <div class="mb-4">
                <h2 class="fw-bold text-dark mb-1"><?php echo $row['unit_type']; ?> <?php echo ucfirst($row['property_type']); ?> for Sale</h2>
                <h5 class="text-primary fw-bold mb-2">in <?php echo htmlspecialchars($row['project_name']); ?></h5>
                <p class="text-muted"><i class="bi bi-geo-alt-fill text-danger"></i> <?php echo htmlspecialchars($row['address_full']); ?>, <?php echo htmlspecialchars($row['city']); ?></p>
            </div>

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">Configuration</h5>
                    <div class="row g-4 text-center">
                        <div class="col-6 col-md-3 border-end"><small class="text-muted d-block">Super Area</small><strong class="text-dark fs-5"><?php echo $row['area_size']; ?> <span class="fs-6">SFT</span></strong></div>
                        <div class="col-6 col-md-3 border-end"><small class="text-muted d-block">Carpet Area</small><strong class="text-dark fs-5"><?php echo $row['carpet_area'] ?: '-'; ?> <span class="fs-6">SFT</span></strong></div>
                        <div class="col-6 col-md-3 border-end"><small class="text-muted d-block">Config</small><strong class="text-dark fs-5"><?php echo $row['unit_type']; ?></strong></div>
                        <div class="col-6 col-md-3"><small class="text-muted d-block">Facing</small><strong class="text-dark fs-5"><?php echo $row['facing']; ?></strong></div>
                    </div>
                    <hr class="my-4 text-muted opacity-25">
                    <div class="row g-4 text-center">
                         <div class="col-4"><small class="text-muted d-block">Bathrooms</small><strong><?php echo $row['bathrooms']; ?></strong></div>
                         <div class="col-4"><small class="text-muted d-block">Floor</small><strong><?php echo ($row['floor_no']>0)?$row['floor_no']:'G'; ?> / <?php echo $row['total_floors']; ?></strong></div>
                         <div class="col-4"><small class="text-muted d-block">Possession</small><strong class="text-success"><?php echo ucfirst(str_replace('_',' ',$row['possession_status'])); ?></strong></div>
                    </div>
                </div>
            </div>

            <?php if(!empty($row['amenities_list'])): ?>
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Amenities</h5>
                    <div class="row g-3">
                        <?php foreach(explode(',', $row['amenities_list']) as $am): if(trim($am)=='') continue; ?>
                        <div class="col-md-4 col-6"><div class="d-flex align-items-center text-dark"><i class="bi bi-check-circle-fill text-primary me-2"></i><?php echo trim($am); ?></div></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            
            <div class="card border-0 shadow rounded-4 mb-4 bg-dark text-white">
                <div class="card-body p-4 text-center">
                    <small class="text-white-50 text-uppercase fw-bold">Estimated Price</small>
                    <h1 class="fw-bold mb-0 text-warning"><?php echo formatMoney($row['price']); ?></h1>
                    <p class="small text-white-50 mt-1">@ ₹<?php echo number_format($row['base_rate_per_sft']); ?> / sft</p>
                </div>
            </div>

            <div class="card border-0 shadow-lg rounded-4 mb-4 overflow-hidden border-top border-5 border-success">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-calendar-check-fill text-success me-2"></i> Schedule Free Visit</h5>
                    <p class="text-muted small mb-3">Visit this property in person with our expert agents. No hidden charges.</p>
                    
                    <?php echo $visit_msg; ?>

                    <?php if(isset($_SESSION['user_id'])): ?>
                        <form method="POST">
                            <div class="row g-2 mb-3">
                                <div class="col-7">
                                    <label class="small fw-bold text-muted">Preferred Date</label>
                                    <input type="date" name="visit_date" class="form-control form-control-sm" required min="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-5">
                                    <label class="small fw-bold text-muted">Slot</label>
                                    <select name="visit_slot" class="form-select form-select-sm">
                                        <option value="morning">Morning</option>
                                        <option value="afternoon">Afternoon</option>
                                        <option value="evening">Evening</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" name="request_visit" class="btn btn-success w-100 fw-bold shadow-sm">
                                Confirm Visit Request <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-light border border-dashed text-center mb-0">
                            <small class="d-block mb-2 text-muted">Login to book a slot instantly.</small>
                            <a href="login.php?redirect=<?php echo urlencode("property_details.php?id=$pid"); ?>" class="btn btn-outline-success btn-sm w-100 fw-bold">Login to Schedule</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white fw-bold py-3 border-bottom d-flex justify-content-between cursor-pointer" data-bs-toggle="collapse" data-bs-target="#priceBreakup">
                    <span><i class="bi bi-calculator me-2"></i> See Cost Breakdown</span>
                    <i class="bi bi-chevron-down"></i>
                </div>
                <div class="collapse" id="priceBreakup">
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0 small">
                            <tr><td class="ps-4 text-muted">Base Cost</td><td class="text-end pe-4 fw-bold">₹ <?php echo number_format($row['area_size'] * $row['base_rate_per_sft']); ?></td></tr>
                            <?php if($row['amenities_cost'] > 0): ?><tr><td class="ps-4 text-muted">Amenities</td><td class="text-end pe-4 text-secondary">+ ₹ <?php echo number_format($row['amenities_cost']); ?></td></tr><?php endif; ?>
                            <?php if($row['parking_cost'] > 0): ?><tr><td class="ps-4 text-muted">Parking</td><td class="text-end pe-4 text-secondary">+ ₹ <?php echo number_format($row['parking_cost']); ?></td></tr><?php endif; ?>
                            <tr class="bg-light"><td class="ps-4 fw-bold">Total</td><td class="text-end pe-4 fw-bold text-dark">₹ <?php echo number_format($row['price']); ?></td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 text-center">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <img src="assets/img/logo.jpg" class="rounded-circle border p-1 mb-2" style="width: 60px; height: 60px;">
                        <h6 class="fw-bold">Sonthillu Support</h6>
                        <small class="text-muted">Managed Brokerage</small>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="tel:+919999999999" class="btn btn-outline-dark fw-bold py-2"><i class="bi bi-telephone-fill me-2"></i> Call Support</a>
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <a href="https://wa.me/919999999999?text=Inquiry for <?php echo $prop_id_formatted; ?>" target="_blank" class="btn btn-success fw-bold py-2"><i class="bi bi-whatsapp me-2"></i> WhatsApp</a>
                        <?php else: ?>
                            <a href="login.php?redirect=<?php echo urlencode("property_details.php?id=$pid"); ?>" class="btn btn-primary fw-bold py-2 mt-2">Login to View Contact</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
<script>
    const images = <?php echo json_encode($images); ?>;
    let currentIndex = 0;
    function changePreview(index, element) {
        currentIndex = index;
        document.getElementById('mainDisplay').src = 'uploads/properties/' + images[index].src;
        document.querySelectorAll('.card-img-block').forEach(el => el.classList.remove('active-thumb'));
        element.classList.add('active-thumb');
    }
    function openLightbox(startIndex) {
        Fancybox.show(Array.from(document.querySelectorAll('[data-fancybox="gallery"]')), { startIndex: startIndex });
    }
    Fancybox.bind("[data-fancybox]", { Thumbs: { type: "classic" } });
</script>

<?php include 'includes/footer.php'; ?>