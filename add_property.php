<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

// 1. SECURITY CHECK
if (!isset($_SESSION['user_id'])) { echo "<script>window.location.href='login.php';</script>"; exit(); }

// 2. FETCH ADMIN RULES
$rules = [];
$r_res = $conn->query("SELECT * FROM pricing_rules");
while($row = $r_res->fetch_assoc()) { $rules[$row['rule_key']] = $row['rule_value']; }

// 3. FETCH AUTHORITIES
$auth_map = [];
$a_res = $conn->query("SELECT * FROM property_approvals");
while($row = $a_res->fetch_assoc()) { $auth_map[$row['linked_city']][] = $row['authority_name']; }

// 4. HANDLE SUBMISSION
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $seller_id = $_SESSION['user_id'];
    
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
    
    // AMENITIES & PARKING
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
    
    // --- 1. UPLOAD MAIN COVER IMAGE (Single) ---
    $img_main = "default.jpg";
    if (!empty($_FILES['main_image']['name'])) {
        $ext = pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION);
        $img_main = "cover_" . time() . "_" . rand(100,999) . "." . $ext;
        move_uploaded_file($_FILES['main_image']['tmp_name'], "uploads/properties/" . $img_main);
    }

    // --- 2. INSERT PROPERTY RECORD ---
    $sql = "INSERT INTO properties (
        seller_id, owner_name, title, project_name, city, address_full, property_type, unit_type, 
        bathrooms, balconies, parking_covered, parking_open, transaction_type, property_age,
        area_size, carpet_area, floor_no, total_floors, facing, furnishing, 
        possession_status, possession_date, regulatory_authority, amenities_list,
        base_rate_per_sft, amenities_cost, parking_cost, maintenance_cost, is_corner, price, 
        image_main, status, admin_approval
    ) VALUES (
        '$seller_id', '$owner_name', '$title', '$project_name', '$city', '$locality', '$prop_type', '$unit_type',
        '$bathrooms', '$balconies', '$park_cov', '$park_open', '$trans_type', '$age',
        '$super_area', '$carpet_area', '$floor_no', '$total_floors', '$facing', '$furnishing',
        '$possession', " . ($possession_date ? "'$possession_date'" : "NULL") . ", '$authority', '$amenities_list',
        '$base_rate', '$amenities_cost', '$parking_cost', '$maint', '$is_corner', '$total_price',
        '$img_main', 'active', 'pending'
    )";

    if ($conn->query($sql)) {
        $prop_id = $conn->insert_id; // Get the ID of the new property

        // --- 3. HELPER FUNCTION FOR MULTIPLE UPLOADS ---
        function uploadGallery($input_name, $category, $pid, $conn) {
            if (!empty($_FILES[$input_name]['name'][0])) {
                foreach ($_FILES[$input_name]['name'] as $key => $name) {
                    if ($_FILES[$input_name]['error'][$key] == 0) {
                        $ext = pathinfo($name, PATHINFO_EXTENSION);
                        $new_name = $category . "_" . $pid . "_" . time() . "_" . $key . "." . $ext;
                        
                        if(move_uploaded_file($_FILES[$input_name]['tmp_name'][$key], "uploads/properties/" . $new_name)) {
                            // Insert into property_images table
                            $conn->query("INSERT INTO property_images (property_id, category, image_path) VALUES ('$pid', '$category', '$new_name')");
                        }
                    }
                }
            }
        }

        // --- 4. UPLOAD GALLERY IMAGES ---
        uploadGallery('img_floor_plan', 'floor_plan', $prop_id, $conn);
        uploadGallery('img_exterior', 'exterior', $prop_id, $conn);
        uploadGallery('img_amenities', 'amenities', $prop_id, $conn);
        uploadGallery('img_payment_plan', 'payment_plan', $prop_id, $conn);

        echo "<script>window.location.href='my_listings.php?msg=added';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <h2 class="fw-bold mb-4 text-center">List Residential Property</h2>

            <div class="d-flex justify-content-between mb-5 position-relative">
                <div class="position-absolute top-50 start-0 translate-middle-y w-100 bg-secondary" style="height: 2px; z-index: 0;"></div>
                <button class="btn btn-primary rounded-pill position-relative fw-bold z-1 step-btn active-step" id="btn-step-1">1. Basics</button>
                <button class="btn btn-secondary rounded-pill position-relative fw-bold z-1 step-btn" id="btn-step-2">2. Features</button>
                <button class="btn btn-secondary rounded-pill position-relative fw-bold z-1 step-btn" id="btn-step-3">3. Pricing</button>
                <button class="btn btn-secondary rounded-pill position-relative fw-bold z-1 step-btn" id="btn-step-4">4. Visuals</button>
            </div>

            <form method="POST" enctype="multipart/form-data" id="wizardForm">
                
                <div class="step-section" id="step-1">
                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-header bg-white p-3 fw-bold border-bottom">📍 Location & Owner Details</div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="fw-bold small text-primary">Name of the Owner <span class="text-danger">*</span></label>
                                    <input type="text" name="owner_name" class="form-control border-primary" required value="<?php echo $_SESSION['full_name']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Listing Title</label>
                                    <input type="text" name="title" id="inp_title" class="form-control" placeholder="e.g. 3BHK Flat for Sale" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">City</label>
                                    <select name="city" id="citySelect" class="form-select" onchange="updateAuthorities()" required>
                                        <option value="">-- Select --</option>
                                        <option value="Hyderabad">Hyderabad</option>
                                        <option value="Warangal">Warangal</option>
                                        <option value="Visakhapatnam">Visakhapatnam</option>
                                        <option value="Vijayawada">Vijayawada</option>
                                        <option value="Amaravati">Amaravati</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Project / Society Name</label>
                                    <input type="text" name="project_name" id="project_name" class="form-control" placeholder="e.g. My Home Avatar" required>
                                </div>
                                <div class="col-md-12">
                                    <label class="fw-bold small">Locality / Area</label>
                                    <input type="text" name="locality" id="inp_loc" class="form-control" placeholder="e.g. Gachibowli" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small">Property Type</label>
                                    <select name="property_type" id="propType" class="form-select bg-light border-dark" onchange="updateFormFields()">
                                        <option value="apartment">Apartment / Flat</option>
                                        <option value="house">Independent House / Villa</option>
                                        <option value="builder_floor">Builder Floor</option>
                                        <option value="farmhouse">Farmhouse</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="fw-bold small text-success">Approved By</label>
                                    <select name="regulatory_authority" id="authSelect" class="form-select border-success">
                                        <option value="">-- Select City First --</option>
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
                        <div class="card-header bg-white p-3 fw-bold border-bottom">🏠 House Features</div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-3"><label class="fw-bold small">BHK Type</label><select name="unit_type" class="form-select"><option value="1BHK">1 BHK</option><option value="2BHK">2 BHK</option><option value="3BHK">3 BHK</option><option value="4BHK">4 BHK</option><option value="5BHK+">5 BHK+</option></select></div>
                                <div class="col-md-3"><label class="fw-bold small">Bathrooms</label><select name="bathrooms" class="form-select"><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4+</option></select></div>
                                <div class="col-md-3" id="div-balconies"><label class="fw-bold small">Balconies</label><select name="balconies" class="form-select"><option value="0">0</option><option value="1">1</option><option value="2">2</option><option value="3">3+</option></select></div>
                                <div class="col-md-3"><label class="fw-bold small">Furnishing</label><select name="furnishing" class="form-select"><option value="unfurnished">Unfurnished</option><option value="semi">Semi-Furnished</option><option value="fully">Fully Furnished</option></select></div>
                                
                                <div class="col-md-3"><label class="fw-bold small">Super Area (SFT) <span class="text-danger">*</span></label><input type="number" name="area_size" id="sba" class="form-control" required oninput="calculatePrice()"></div>
                                <div class="col-md-3"><label class="fw-bold small">Carpet Area (SFT)</label><input type="number" name="carpet_area" class="form-control"></div>
                                <div class="col-md-3" id="div-floor-no"><label class="fw-bold small">Floor No.</label><input type="number" name="floor_no" id="floor" class="form-control" oninput="calculatePrice()"></div>
                                <div class="col-md-3" id="div-total-floors"><label class="fw-bold small" id="lbl-total-floors">Total Floors</label><input type="number" name="total_floors" class="form-control"></div>

                                <div class="col-md-4"><label class="fw-bold small">Transaction Type</label><select name="transaction_type" class="form-select"><option value="resale">Resale</option><option value="new_booking">New Booking</option></select></div>
                                <div class="col-md-4"><label class="fw-bold small">Property Age</label><select name="property_age" class="form-select"><option value="0-1">0-1 Years</option><option value="1-5">1-5 Years</option><option value="5-10">5-10 Years</option><option value="10+">10+ Years</option></select></div>
                                <div class="col-md-4"><label class="fw-bold small">Possession Status</label><select name="possession_status" id="possStatus" class="form-select" onchange="toggleDate()"><option value="ready">Ready to Move</option><option value="under_construction">Under Construction</option></select></div>
                                <div class="col-md-12 d-none" id="possDateDiv"><label class="fw-bold small text-primary">Expected Possession Date</label><input type="date" name="possession_date" id="possDateInput" class="form-control border-primary"></div>

                                <div class="row g-3 mt-1" id="div-parking">
                                    <div class="col-md-6"><label class="fw-bold small">Covered Parking Slots</label><input type="number" name="parking_covered" class="form-control" value="0"></div>
                                    <div class="col-md-6"><label class="fw-bold small">Open Parking Slots</label><input type="number" name="parking_open" class="form-control" value="0"></div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="is_corner" id="corner" onchange="calculatePrice()"><label class="form-check-label fw-bold" for="corner">Is this a Corner Property?</label></div>
                                    <div class="mt-3"><label class="fw-bold small">Facing</label><select name="facing" id="facing" class="form-select w-50" onchange="calculatePrice()"><option value="East">East</option><option value="West">West</option><option value="North">North</option><option value="South">South</option></select></div>
                                </div>
                            </div>
                            <hr>
                            <h6 class="fw-bold text-primary mb-2">Amenities</h6>
                            <div class="row g-2">
                                <?php $amenity_opts = ["Swimming Pool", "Gym", "Clubhouse", "Kids Play Area", "24/7 Security", "Power Backup", "Lift", "CCTV", "Jogging Track", "Gas Pipeline", "Intercom", "Vastu Compliant"]; foreach($amenity_opts as $opt): ?>
                                <div class="col-md-3 col-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="amenities[]" value="<?php echo $opt; ?>" id="am_<?php echo str_replace(' ','',$opt); ?>"><label class="form-check-label small" for="am_<?php echo str_replace(' ','',$opt); ?>"><?php echo $opt; ?></label></div></div>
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
                                    <label class="fw-bold">Base Price per SFT (₹) <span class="text-danger">*</span></label>
                                    <input type="number" name="base_rate_per_sft" id="base_rate" class="form-control form-control-lg border-primary" placeholder="e.g. 5000" required oninput="calculatePrice()">
                                    
                                    <div class="mt-4 p-3 bg-light rounded">
                                        <label class="small fw-bold mb-2">Fixed Additional Costs</label>
                                        <div class="input-group mb-2"><span class="input-group-text small">Amenities</span><input type="number" name="amenities_cost" id="amenities_cost" class="form-control" value="0" oninput="calculatePrice()"></div>
                                        <div class="input-group mb-2"><span class="input-group-text small">Car Parking</span><input type="number" name="parking_cost" id="parking" class="form-control" value="0" oninput="calculatePrice()"></div>
                                        <div class="input-group mb-2" id="div-maint"><span class="input-group-text small">Maintenance</span><input type="number" name="maintenance_cost" id="maint" class="form-control" value="0" oninput="calculatePrice()"></div>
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
                        <div class="card-header bg-white p-3 fw-bold border-bottom">📸 Property Gallery & Docs</div>
                        <div class="card-body p-4">
                            
                            <div class="mb-4 text-center border-bottom pb-4">
                                <label class="fw-bold text-primary mb-2">Main Elevation Image <span class="text-danger">*</span></label>
                                <div class="d-flex justify-content-center">
                                    <input type="file" name="main_image" class="form-control w-50" required>
                                </div>
                                <small class="text-muted">This will be the cover image for your listing.</small>
                            </div>

                            <div class="alert alert-info small border-0"><i class="bi bi-info-circle me-1"></i> You can select multiple images for each category below.</div>

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded h-100">
                                        <label class="fw-bold small mb-2"><i class="bi bi-grid-3x3"></i> Floor Plan / Layouts</label>
                                        <input type="file" name="img_floor_plan[]" multiple class="form-control">
                                        <small class="text-muted d-block mt-1">Select all floor plan images.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded h-100">
                                        <label class="fw-bold small mb-2"><i class="bi bi-houses"></i> Exterior / Street Views</label>
                                        <input type="file" name="img_exterior[]" multiple class="form-control">
                                        <small class="text-muted d-block mt-1">Select all building/elevation shots.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded h-100">
                                        <label class="fw-bold small mb-2"><i class="bi bi-water"></i> Amenities Shots</label>
                                        <input type="file" name="img_amenities[]" multiple class="form-control">
                                        <small class="text-muted d-block mt-1">Pool, Gym, Park, Clubhouse images.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded h-100">
                                        <label class="fw-bold small mb-2 text-success"><i class="bi bi-file-earmark-spreadsheet"></i> Payment Plans / Docs</label>
                                        <input type="file" name="img_payment_plan[]" multiple class="form-control">
                                        <small class="text-muted d-block mt-1">Cost sheets or payment schedule images.</small>
                                    </div>
                                </div>
                            </div>

                        </div>
                        <div class="card-footer bg-white border-0 p-3 d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary px-4" onclick="nextStep(3)">Previous</button>
                            <button type="submit" class="btn btn-success px-5 fw-bold py-2 shadow">Submit Listing <i class="bi bi-check-lg"></i></button>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
    // 1. DYNAMIC FORM FIELDS
    function updateFormFields() {
        const type = document.getElementById('propType').value;
        const floorDiv = document.getElementById('div-floor-no');
        const floorInput = document.getElementById('floor');
        const balconyDiv = document.getElementById('div-balconies');
        const maintDiv = document.getElementById('div-maint');
        const totalFloorsLbl = document.getElementById('lbl-total-floors');

        if (type === 'house') {
            floorDiv.classList.add('d-none'); floorInput.value = 0;
            totalFloorsLbl.innerText = "No. of Floors Built";
            maintDiv.classList.add('d-none');
        } else if (type === 'farmhouse') {
            floorDiv.classList.add('d-none'); floorInput.value = 0;
            balconyDiv.classList.add('d-none'); maintDiv.classList.add('d-none');
        } else {
            floorDiv.classList.remove('d-none'); balconyDiv.classList.remove('d-none');
            maintDiv.classList.remove('d-none'); totalFloorsLbl.innerText = "Total Floors";
        }
        calculatePrice();
    }

    // 2. POSSESSION DATE TOGGLE
    function toggleDate() {
        const status = document.getElementById('possStatus').value;
        const dateDiv = document.getElementById('possDateDiv');
        const dateInput = document.getElementById('possDateInput');
        
        if (status === 'under_construction') {
            dateDiv.classList.remove('d-none'); 
            dateInput.required = true;
        } else {
            dateDiv.classList.add('d-none'); 
            dateInput.required = false;
        }
    }

    // 3. STEPPER LOGIC (WITH VALIDATION FIX)
    function nextStep(targetStep) {
        const currentStep = targetStep - 1;
        
        // If moving forward (e.g., Step 1 to 2), validate the CURRENT step first
        if (targetStep > currentStep) {
            const currentDiv = document.getElementById('step-' + currentStep);
            
            // Find all required inputs in the current visible step
            const inputs = currentDiv.querySelectorAll('input[required], select[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                // If input is hidden (e.g. date field), skip it
                if (input.offsetParent === null) return;

                if (!input.checkValidity()) {
                    input.reportValidity(); // This shows the browser error bubble
                    isValid = false;
                    return;
                }
            });

            if (!isValid) return; // Stop if validation failed
        }

        // HIDE ALL SECTIONS
        document.querySelectorAll('.step-section').forEach(el => el.classList.add('d-none'));
        document.querySelectorAll('.step-btn').forEach(el => {
            el.classList.remove('btn-primary', 'active-step');
            el.classList.add('btn-secondary');
        });

        // SHOW TARGET SECTION
        document.getElementById('step-' + targetStep).classList.remove('d-none');
        
        // UPDATE BUTTONS
        const btn = document.getElementById('btn-step-' + targetStep);
        btn.classList.remove('btn-secondary');
        btn.classList.add('btn-primary', 'active-step');
    }

    // 4. DATA & CALCULATOR
    const authMap = <?php echo json_encode($auth_map); ?>;
    const rules = { 
        east: <?php echo $rules['east_facing_premium'] ?? 0; ?>, 
        corner: <?php echo $rules['corner_premium'] ?? 0; ?>, 
        floorRate: <?php echo $rules['floor_rise_rate'] ?? 0; ?> 
    };

    function updateAuthorities() {
        const city = document.getElementById('citySelect').value;
        const authSelect = document.getElementById('authSelect');
        authSelect.innerHTML = '<option value="">-- Select --</option>';
        if (city && authMap[city]) {
            authMap[city].forEach(auth => {
                const opt = document.createElement('option');
                opt.value = auth; opt.textContent = auth;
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
</script>

<?php include 'includes/footer.php'; ?>