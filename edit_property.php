<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

// 1. SECURITY CHECK
if (!isset($_SESSION['user_id'])) { echo "<script>window.location.href='login.php';</script>"; exit(); }
if (!isset($_GET['id'])) { echo "<script>window.location.href='my_listings.php';</script>"; exit(); }

$pid = $conn->real_escape_string($_GET['id']);
$uid = $_SESSION['user_id'];

// 2. FETCH EXISTING DATA
$sql = "SELECT * FROM properties WHERE id='$pid' AND seller_id='$uid'";
$res = $conn->query($sql);
if ($res->num_rows == 0) { echo "<div class='container py-5'>Access Denied or Property Not Found.</div>"; exit(); }
$row = $res->fetch_assoc();

// 3. FETCH ADMIN RULES & AUTHORITIES
$rules = [];
$r_res = $conn->query("SELECT * FROM pricing_rules");
while($r = $r_res->fetch_assoc()) { $rules[$r['rule_key']] = $r['rule_value']; }

$auth_map = [];
$a_res = $conn->query("SELECT * FROM property_approvals");
while($a = $a_res->fetch_assoc()) { $auth_map[$a['linked_city']][] = $a['authority_name']; }

// 4. HANDLE UPDATE SUBMISSION
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // BASIC INFO
    $title = $conn->real_escape_string($_POST['title']);
    $owner_name = $conn->real_escape_string($_POST['owner_name']);
    $project_name = $conn->real_escape_string($_POST['project_name']);
    $city = $conn->real_escape_string($_POST['city']);
    $locality = $conn->real_escape_string($_POST['locality']);
    
    // SPECS
    $unit_type = $_POST['unit_type'];
    $prop_type = $_POST['property_type'];
    $bathrooms = $_POST['bathrooms'] ?? 0;
    $balconies = $_POST['balconies'] ?? 0;
    $carpet_area = $_POST['carpet_area'];
    $super_area = $_POST['area_size']; 
    $floor_no = $_POST['floor_no'] ?? 0;
    $total_floors = $_POST['total_floors'] ?? 0;
    $facing = $_POST['facing'];
    $furnishing = $_POST['furnishing'];
    $trans_type = $_POST['transaction_type'];
    $age = $_POST['property_age'];
    
    // POSSESSION
    $possession = $_POST['possession_status'];
    $possession_date = ($possession == 'under_construction' && !empty($_POST['possession_date'])) ? $_POST['possession_date'] : NULL;
    $authority = $_POST['regulatory_authority'];
    
    // AMENITIES
    $amenities_list = isset($_POST['amenities']) ? implode(', ', $_POST['amenities']) : '';
    $amenities_list = $conn->real_escape_string($amenities_list);
    $park_cov = $_POST['parking_covered'] ?? 0;
    $park_open = $_POST['parking_open'] ?? 0;

    // PRICING
    $base_rate = $_POST['base_rate_per_sft'];
    $amenities_cost = $_POST['amenities_cost'];
    $parking_cost = $_POST['parking_cost'];
    $maint = $_POST['maintenance_cost'];
    $is_corner = isset($_POST['is_corner']) ? 1 : 0;
    
    // CALCULATION
    $basic_cost = $super_area * $base_rate;
    $facing_cost = ($facing == 'East') ? ($basic_cost * ($rules['east_facing_premium']/100)) : 0;
    $corner_cost = ($is_corner) ? ($basic_cost * ($rules['corner_premium']/100)) : 0;
    $floor_cost = ($floor_no > 5) ? (($floor_no - 5) * $rules['floor_rise_rate'] * $super_area) : 0;
    $total_price = $basic_cost + $facing_cost + $corner_cost + $floor_cost + $amenities_cost + $parking_cost + $maint;

    // UPDATE QUERY
    $update_sql = "UPDATE properties SET 
        owner_name='$owner_name', title='$title', project_name='$project_name', city='$city', address_full='$locality', 
        property_type='$prop_type', unit_type='$unit_type', bathrooms='$bathrooms', balconies='$balconies',
        parking_covered='$park_cov', parking_open='$park_open', transaction_type='$trans_type', property_age='$age',
        area_size='$super_area', carpet_area='$carpet_area', floor_no='$floor_no', total_floors='$total_floors',
        facing='$facing', furnishing='$furnishing', possession_status='$possession', 
        possession_date=" . ($possession_date ? "'$possession_date'" : "NULL") . ", 
        regulatory_authority='$authority', amenities_list='$amenities_list',
        base_rate_per_sft='$base_rate', amenities_cost='$amenities_cost', parking_cost='$parking_cost', 
        maintenance_cost='$maint', is_corner='$is_corner', price='$total_price',
        admin_approval='pending', submission_attempts = submission_attempts + 1
        WHERE id='$pid' AND seller_id='$uid'";

    if ($conn->query($update_sql)) {
        
        // HANDLE MAIN IMAGE UPDATE
        if (!empty($_FILES['main_image']['name'])) {
            $ext = pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION);
            $img_name = "prop_" . time() . "." . $ext;
            if(move_uploaded_file($_FILES['main_image']['tmp_name'], "uploads/properties/" . $img_name)) {
                $conn->query("UPDATE properties SET image_main='$img_name' WHERE id='$pid'");
            }
        }

        // HANDLE GALLERY APPEND (Helper Function)
        function uploadGallery($input_name, $category, $pid, $conn) {
            if (!empty($_FILES[$input_name]['name'][0])) {
                foreach ($_FILES[$input_name]['name'] as $key => $name) {
                    if ($_FILES[$input_name]['error'][$key] == 0) {
                        $ext = pathinfo($name, PATHINFO_EXTENSION);
                        $new_name = $category . "_" . $pid . "_" . time() . "_" . $key . "." . $ext;
                        if(move_uploaded_file($_FILES[$input_name]['tmp_name'][$key], "uploads/properties/" . $new_name)) {
                            $conn->query("INSERT INTO property_images (property_id, category, image_path) VALUES ('$pid', '$category', '$new_name')");
                        }
                    }
                }
            }
        }

        uploadGallery('img_floor_plan', 'floor_plan', $pid, $conn);
        uploadGallery('img_exterior', 'exterior', $pid, $conn);
        uploadGallery('img_amenities', 'amenities', $pid, $conn);
        uploadGallery('img_payment_plan', 'payment_plan', $pid, $conn);

        echo "<script>window.location.href='my_listings.php?msg=updated';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}

// Prepare Amenities Array for Checkboxes
$saved_amenities = explode(', ', $row['amenities_list']);
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold">Edit Property</h2>
                <a href="my_listings.php" class="btn btn-outline-secondary btn-sm">Cancel</a>
            </div>

            <?php if($row['admin_approval'] == 'rejected'): ?>
            <div class="alert alert-danger shadow-sm">
                <strong><i class="bi bi-exclamation-triangle-fill"></i> Reason for Rejection:</strong> <?php echo $row['admin_remarks']; ?>
                <div class="small mt-1">Please correct the details below and re-submit.</div>
            </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between mb-5 position-relative">
                <div class="position-absolute top-50 start-0 translate-middle-y w-100 bg-secondary" style="height: 2px; z-index: 0;"></div>
                <button class="btn btn-primary rounded-pill position-relative fw-bold z-1 step-btn active-step" id="btn-step-1" onclick="nextStep(1)">1. Basics</button>
                <button class="btn btn-secondary rounded-pill position-relative fw-bold z-1 step-btn" id="btn-step-2" onclick="nextStep(2)">2. Features</button>
                <button class="btn btn-secondary rounded-pill position-relative fw-bold z-1 step-btn" id="btn-step-3" onclick="nextStep(3)">3. Pricing</button>
                <button class="btn btn-secondary rounded-pill position-relative fw-bold z-1 step-btn" id="btn-step-4" onclick="nextStep(4)">4. Visuals</button>
            </div>

            <form method="POST" enctype="multipart/form-data" id="wizardForm">
                
                <div class="step-section" id="step-1">
                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-header bg-white p-3 fw-bold border-bottom">📍 Edit Location & Info</div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="fw-bold small text-primary">Owner Name</label>
                                    <input type="text" name="owner_name" class="form-control" value="<?php echo $row['owner_name']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Listing Title</label>
                                    <input type="text" name="title" class="form-control" value="<?php echo $row['title']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">City</label>
                                    <select name="city" id="citySelect" class="form-select" onchange="updateAuthorities()" required>
                                        <option value="<?php echo $row['city']; ?>" selected><?php echo $row['city']; ?></option>
                                        <option value="Hyderabad">Hyderabad</option>
                                        <option value="Visakhapatnam">Visakhapatnam</option>
                                        <option value="Vijayawada">Vijayawada</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Project Name</label>
                                    <input type="text" name="project_name" class="form-control" value="<?php echo $row['project_name']; ?>" required>
                                </div>
                                <div class="col-md-12">
                                    <label class="fw-bold small">Locality</label>
                                    <input type="text" name="locality" class="form-control" value="<?php echo $row['address_full']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Property Type</label>
                                    <select name="property_type" id="propType" class="form-select" onchange="updateFormFields()">
                                        <option value="apartment" <?php if($row['property_type']=='apartment') echo 'selected'; ?>>Apartment</option>
                                        <option value="house" <?php if($row['property_type']=='house') echo 'selected'; ?>>House / Villa</option>
                                        <option value="builder_floor" <?php if($row['property_type']=='builder_floor') echo 'selected'; ?>>Builder Floor</option>
                                        <option value="farmhouse" <?php if($row['property_type']=='farmhouse') echo 'selected'; ?>>Farmhouse</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small text-success">Approved By</label>
                                    <select name="regulatory_authority" id="authSelect" class="form-select border-success">
                                        <option value="<?php echo $row['regulatory_authority']; ?>" selected><?php echo $row['regulatory_authority']; ?></option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 p-3 text-end">
                            <button type="button" class="btn btn-primary px-4 fw-bold" onclick="nextStep(2)">Next Step <i class="bi bi-arrow-right"></i></button>
                        </div>
                    </div>
                </div>

                <div class="step-section d-none" id="step-2">
                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-header bg-white p-3 fw-bold border-bottom">🏠 Edit Features</div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="fw-bold small">BHK</label>
                                    <select name="unit_type" class="form-select">
                                        <?php $bhks = ['1BHK','2BHK','3BHK','4BHK','5BHK+']; 
                                        foreach($bhks as $b) { echo "<option value='$b' ".($row['unit_type']==$b?'selected':'').">$b</option>"; } ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="fw-bold small">Bathrooms</label>
                                    <input type="number" name="bathrooms" class="form-control" value="<?php echo $row['bathrooms']; ?>">
                                </div>
                                <div class="col-md-3" id="div-balconies">
                                    <label class="fw-bold small">Balconies</label>
                                    <input type="number" name="balconies" class="form-control" value="<?php echo $row['balconies']; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="fw-bold small">Super Area</label>
                                    <input type="number" name="area_size" id="sba" class="form-control" value="<?php echo $row['area_size']; ?>" oninput="calculatePrice()">
                                </div>
                                <div class="col-md-3">
                                    <label class="fw-bold small">Carpet Area</label>
                                    <input type="number" name="carpet_area" class="form-control" value="<?php echo $row['carpet_area']; ?>">
                                </div>
                                <div class="col-md-3" id="div-floor-no">
                                    <label class="fw-bold small">Floor No</label>
                                    <input type="number" name="floor_no" id="floor" class="form-control" value="<?php echo $row['floor_no']; ?>" oninput="calculatePrice()">
                                </div>
                                <div class="col-md-3">
                                    <label class="fw-bold small">Total Floors</label>
                                    <input type="number" name="total_floors" class="form-control" value="<?php echo $row['total_floors']; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="fw-bold small">Facing</label>
                                    <select name="facing" id="facing" class="form-select" onchange="calculatePrice()">
                                        <option value="East" <?php if($row['facing']=='East') echo 'selected'; ?>>East</option>
                                        <option value="West" <?php if($row['facing']=='West') echo 'selected'; ?>>West</option>
                                        <option value="North" <?php if($row['facing']=='North') echo 'selected'; ?>>North</option>
                                        <option value="South" <?php if($row['facing']=='South') echo 'selected'; ?>>South</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-4">
                                    <label class="fw-bold small">Possession</label>
                                    <select name="possession_status" id="possStatus" class="form-select" onchange="toggleDate()">
                                        <option value="ready" <?php if($row['possession_status']=='ready') echo 'selected'; ?>>Ready to Move</option>
                                        <option value="under_construction" <?php if($row['possession_status']=='under_construction') echo 'selected'; ?>>Under Construction</option>
                                    </select>
                                </div>
                                <div class="col-md-4 <?php echo ($row['possession_status']=='ready')?'d-none':''; ?>" id="possDateDiv">
                                    <label class="fw-bold small text-primary">Date</label>
                                    <input type="date" name="possession_date" id="possDateInput" class="form-control" value="<?php echo $row['possession_date']; ?>">
                                </div>

                                <div class="col-md-4">
                                    <label class="fw-bold small">Transaction</label>
                                    <select name="transaction_type" class="form-select">
                                        <option value="resale" <?php if($row['transaction_type']=='resale') echo 'selected'; ?>>Resale</option>
                                        <option value="new_booking" <?php if($row['transaction_type']=='new_booking') echo 'selected'; ?>>New Booking</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="fw-bold small">Prop Age</label>
                                    <select name="property_age" class="form-select">
                                        <option value="0-1" <?php if($row['property_age']=='0-1') echo 'selected'; ?>>0-1 Years</option>
                                        <option value="1-5" <?php if($row['property_age']=='1-5') echo 'selected'; ?>>1-5 Years</option>
                                        <option value="5-10" <?php if($row['property_age']=='5-10') echo 'selected'; ?>>5-10 Years</option>
                                    </select>
                                </div>

                                <div class="col-md-12 pt-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_corner" id="corner" <?php if($row['is_corner']) echo 'checked'; ?> onchange="calculatePrice()">
                                        <label class="form-check-label fw-bold" for="corner">Corner Property?</label>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            <h6 class="fw-bold text-primary mb-2">Amenities</h6>
                            <div class="row g-2">
                                <?php $amenity_opts = ["Swimming Pool", "Gym", "Clubhouse", "Kids Play Area", "24/7 Security", "Power Backup", "Lift", "CCTV"];
                                foreach($amenity_opts as $opt): ?>
                                <div class="col-md-3 col-6"><div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="amenities[]" value="<?php echo $opt; ?>" <?php if(in_array($opt, $saved_amenities)) echo 'checked'; ?>>
                                    <label class="form-check-label small"><?php echo $opt; ?></label>
                                </div></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 p-3 d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary px-4" onclick="nextStep(1)">Previous</button>
                            <button type="button" class="btn btn-primary px-4 fw-bold" onclick="nextStep(3)">Next Step <i class="bi bi-arrow-right"></i></button>
                        </div>
                    </div>
                </div>

                <div class="step-section d-none" id="step-3">
                    <div class="card shadow-lg border-warning rounded-4">
                        <div class="card-header bg-warning text-dark p-3 fw-bold border-bottom">💰 Smart Pricing Engine</div>
                        <div class="card-body p-4">
                            <div class="row g-4">
                                <div class="col-md-5">
                                    <label class="fw-bold">Base Price per SFT (₹)</label>
                                    <input type="number" name="base_rate_per_sft" id="base_rate" class="form-control form-control-lg border-primary" value="<?php echo $row['base_rate_per_sft']; ?>" required oninput="calculatePrice()">
                                    
                                    <div class="mt-4 p-3 bg-light rounded">
                                        <div class="input-group mb-2"><span class="input-group-text small">Amenities</span><input type="number" name="amenities_cost" id="amenities_cost" class="form-control" value="<?php echo $row['amenities_cost']; ?>" oninput="calculatePrice()"></div>
                                        <div class="input-group mb-2"><span class="input-group-text small">Car Parking</span><input type="number" name="parking_cost" id="parking" class="form-control" value="<?php echo $row['parking_cost']; ?>" oninput="calculatePrice()"></div>
                                        <div class="input-group mb-2" id="div-maint"><span class="input-group-text small">Maintenance</span><input type="number" name="maintenance_cost" id="maint" class="form-control" value="<?php echo $row['maintenance_cost']; ?>" oninput="calculatePrice()"></div>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="bg-dark text-white p-4 rounded-4 h-100">
                                        <h5 class="fw-bold text-warning border-bottom border-secondary pb-3 mb-3">Estimated Total Price</h5>
                                        <div class="d-flex justify-content-between mb-2"><span class="text-white-50">Base Cost:</span><span id="disp_basic" class="fw-bold">₹ 0</span></div>
                                        <div class="d-flex justify-content-between mb-2"><span class="text-white-50">Facing Premium:</span><span id="disp_facing" class="text-warning">₹ 0</span></div>
                                        <div class="d-flex justify-content-between mb-2"><span class="text-white-50">Floor Rise:</span><span id="disp_floor" class="text-warning">₹ 0</span></div>
                                        <div class="d-flex justify-content-between mb-2"><span class="text-white-50">Corner:</span><span id="disp_corner" class="text-warning">₹ 0</span></div>
                                        <div class="d-flex justify-content-between mb-3 border-bottom border-secondary pb-2"><span class="text-white-50">Fixed:</span><span id="disp_fixed" class="text-white">₹ 0</span></div>
                                        <div class="d-flex justify-content-between align-items-center mt-3"><span class="h5 mb-0">GRAND TOTAL:</span><span id="disp_total" class="h2 mb-0 text-success fw-bold">₹ 0</span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 p-3 d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary px-4" onclick="nextStep(2)">Previous</button>
                            <button type="button" class="btn btn-primary px-4 fw-bold" onclick="nextStep(4)">Next Step <i class="bi bi-arrow-right"></i></button>
                        </div>
                    </div>
                </div>

                <div class="step-section d-none" id="step-4">
                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-header bg-white p-3 fw-bold border-bottom">📸 Update Visuals</div>
                        <div class="card-body p-4">
                            
                            <div class="row align-items-center mb-4 border-bottom pb-4">
                                <div class="col-md-3">
                                    <img src="uploads/properties/<?php echo $row['image_main']; ?>" class="img-fluid rounded shadow-sm">
                                    <small class="d-block text-muted text-center mt-1">Current Cover</small>
                                </div>
                                <div class="col-md-9">
                                    <label class="fw-bold text-primary mb-2">Change Cover Image</label>
                                    <input type="file" name="main_image" class="form-control">
                                    <small class="text-muted">Leave empty to keep existing.</small>
                                </div>
                            </div>

                            <h6 class="fw-bold mb-3">Add More Images to Gallery</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="fw-bold small">Floor Plans</label>
                                    <input type="file" name="img_floor_plan[]" multiple class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Exterior Views</label>
                                    <input type="file" name="img_exterior[]" multiple class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Amenities</label>
                                    <input type="file" name="img_amenities[]" multiple class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Cost Sheets</label>
                                    <input type="file" name="img_payment_plan[]" multiple class="form-control">
                                </div>
                            </div>

                        </div>
                        <div class="card-footer bg-white border-0 p-3 d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary px-4" onclick="nextStep(3)">Previous</button>
                            <button type="submit" class="btn btn-success px-5 fw-bold py-2 shadow">Save Changes <i class="bi bi-check-lg"></i></button>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
    // 1. DATA FROM PHP (Identical to Add Page)
    const authMap = <?php echo json_encode($auth_map); ?>;
    const rules = { east: <?php echo $rules['east_facing_premium'] ?? 0; ?>, corner: <?php echo $rules['corner_premium'] ?? 0; ?>, floorRate: <?php echo $rules['floor_rise_rate'] ?? 0; ?> };

    function toggleDate() {
        const status = document.getElementById('possStatus').value;
        const dateDiv = document.getElementById('possDateDiv');
        if (status === 'under_construction') {
            dateDiv.classList.remove('d-none');
        } else {
            dateDiv.classList.add('d-none');
        }
    }

    function updateFormFields() {
        const type = document.getElementById('propType').value;
        const floorDiv = document.getElementById('div-floor-no');
        const balconyDiv = document.getElementById('div-balconies');
        const maintDiv = document.getElementById('div-maint');

        if (type === 'house') {
            floorDiv.classList.add('d-none');
            maintDiv.classList.add('d-none');
        } else if (type === 'farmhouse') {
            floorDiv.classList.add('d-none');
            balconyDiv.classList.add('d-none');
            maintDiv.classList.add('d-none');
        } else {
            floorDiv.classList.remove('d-none');
            balconyDiv.classList.remove('d-none');
            maintDiv.classList.remove('d-none');
        }
        calculatePrice();
    }

    function updateAuthorities() {
        const city = document.getElementById('citySelect').value;
        const authSelect = document.getElementById('authSelect');
        const currentAuth = "<?php echo $row['regulatory_authority']; ?>"; // Keep saved value
        
        authSelect.innerHTML = '<option value="">-- Select --</option>';
        if (city && authMap[city]) {
            authMap[city].forEach(auth => {
                const opt = document.createElement('option');
                opt.value = auth; 
                opt.textContent = auth;
                if(auth === currentAuth) opt.selected = true; // Pre-select saved
                authSelect.appendChild(opt);
            });
        }
    }

    function calculatePrice() {
        let area = parseFloat(document.getElementById('sba').value) || 0;
        let rate = parseFloat(document.getElementById('base_rate').value) || 0;
        let floor = parseInt(document.getElementById('floor').value) || 0;
        let facing = document.getElementById('facing').value;
        let isCorner = document.getElementById('corner').checked;
        
        let amen = parseFloat(document.getElementById('amenities_cost').value) || 0;
        let park = parseFloat(document.getElementById('parking').value) || 0;
        let maint = parseFloat(document.getElementById('maint').value) || 0;

        let basicCost = area * rate;
        let facingCost = (facing === 'East') ? basicCost * (rules.east / 100) : 0;
        let cornerCost = (isCorner) ? basicCost * (rules.corner / 100) : 0;
        let floorCost = (floor > 5) ? (floor - 5) * rules.floorRate * area : 0;
        let fixedCost = amen + park + maint;

        let total = basicCost + facingCost + cornerCost + floorCost + fixedCost;

        document.getElementById('disp_basic').innerText = '₹ ' + basicCost.toLocaleString();
        document.getElementById('disp_facing').innerText = '₹ ' + facingCost.toLocaleString();
        document.getElementById('disp_floor').innerText = '₹ ' + floorCost.toLocaleString();
        document.getElementById('disp_corner').innerText = '₹ ' + cornerCost.toLocaleString();
        document.getElementById('disp_fixed').innerText = '₹ ' + fixedCost.toLocaleString();
        document.getElementById('disp_total').innerText = '₹ ' + total.toLocaleString();
    }

    function nextStep(step) {
        document.querySelectorAll('.step-section').forEach(el => el.classList.add('d-none'));
        document.querySelectorAll('.step-btn').forEach(el => {
            el.classList.remove('btn-primary', 'active-step');
            el.classList.add('btn-secondary');
        });
        document.getElementById('step-' + step).classList.remove('d-none');
        document.getElementById('btn-step-' + step).classList.add('btn-primary', 'active-step');
        document.getElementById('btn-step-' + step).classList.remove('btn-secondary');
    }

    // INITIAL RUN
    window.onload = function() {
        updateAuthorities();
        updateFormFields();
        calculatePrice();
        toggleDate();
    };
</script>

<?php include 'includes/footer.php'; ?>