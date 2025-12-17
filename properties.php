<?php
session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

// --- BUILD SEARCH QUERY ---
$where = "WHERE status='active' AND admin_approval='approved'";

// 1. City Filter
if (!empty($_GET['city'])) {
    $city = $conn->real_escape_string($_GET['city']);
    $where .= " AND city = '$city'";
}

// 2. Type Filter (Apartment/House)
if (!empty($_GET['type'])) {
    $type = $conn->real_escape_string($_GET['type']);
    $where .= " AND property_type = '$type'";
}

// 3. BHK Filter (Unit Type)
if (!empty($_GET['bhk'])) {
    $bhk = $conn->real_escape_string($_GET['bhk']); // Expected: '2BHK'
    $where .= " AND unit_type = '$bhk'";
}

// 4. Status Filter (Ready/UC)
if (!empty($_GET['status'])) {
    $status = $conn->real_escape_string($_GET['status']);
    $where .= " AND possession_status = '$status'";
}

// 5. Authority Filter (HMDA/GHMC)
if (!empty($_GET['auth'])) {
    $auth = $conn->real_escape_string($_GET['auth']);
    $where .= " AND regulatory_authority = '$auth'";
}

// 6. Price Range
if (!empty($_GET['min_price'])) {
    $min = (int)$_GET['min_price'];
    $where .= " AND price >= $min";
}
if (!empty($_GET['max_price'])) {
    $max = (int)$_GET['max_price'];
    $where .= " AND price <= $max";
}

// Sorting
$order = "ORDER BY id DESC"; // Default Newest
if (isset($_GET['sort'])) {
    if ($_GET['sort'] == 'price_asc') $order = "ORDER BY price ASC";
    if ($_GET['sort'] == 'price_desc') $order = "ORDER BY price DESC";
}

// EXECUTE QUERY
$sql = "SELECT * FROM properties $where $order";
$result = $conn->query($sql);

// Function to format price
function formatPrice($price) {
    if ($price >= 10000000) return '₹ ' . round($price / 10000000, 2) . ' Cr';
    if ($price >= 100000) return '₹ ' . round($price / 100000, 2) . ' L';
    return '₹ ' . number_format($price);
}
?>

<div class="bg-light py-4">
    <div class="container">
        <div class="row">
            
            <div class="col-lg-3 mb-4">
                <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 20px; z-index: 100;">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="bi bi-funnel-fill me-2 text-primary"></i> Filters
                        <a href="properties.php" class="float-end small text-decoration-none">Clear All</a>
                    </div>
                    <div class="card-body">
                        <form method="GET">
                            
                            <div class="mb-3">
                                <label class="small fw-bold text-muted mb-1">City</label>
                                <select name="city" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">All Cities</option>
                                    <option value="Hyderabad" <?php if(isset($_GET['city']) && $_GET['city']=='Hyderabad') echo 'selected'; ?>>Hyderabad</option>
                                    <option value="Visakhapatnam" <?php if(isset($_GET['city']) && $_GET['city']=='Visakhapatnam') echo 'selected'; ?>>Visakhapatnam</option>
                                    <option value="Vijayawada" <?php if(isset($_GET['city']) && $_GET['city']=='Vijayawada') echo 'selected'; ?>>Vijayawada</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="small fw-bold text-muted mb-1">BHK Configuration</label>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php 
                                    $bhks = ['1BHK', '2BHK', '3BHK', '4BHK'];
                                    foreach($bhks as $b): 
                                        $active = (isset($_GET['bhk']) && $_GET['bhk'] == $b) ? 'btn-primary text-white' : 'btn-outline-secondary';
                                    ?>
                                        <a href="?<?php echo http_build_query(array_merge($_GET, ['bhk' => $b])); ?>" class="btn btn-sm <?php echo $active; ?>" style="width: 48%;"><?php echo $b; ?></a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="small fw-bold text-muted mb-1">Property Type</label>
                                <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">All Types</option>
                                    <option value="apartment" <?php if(isset($_GET['type']) && $_GET['type']=='apartment') echo 'selected'; ?>>Apartment</option>
                                    <option value="house" <?php if(isset($_GET['type']) && $_GET['type']=='house') echo 'selected'; ?>>Villa / House</option>
                                    <option value="farmhouse" <?php if(isset($_GET['type']) && $_GET['type']=='farmhouse') echo 'selected'; ?>>Farmhouse</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="small fw-bold text-muted mb-1">Possession Status</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status" value="ready" id="r_ready" onchange="this.form.submit()" <?php if(isset($_GET['status']) && $_GET['status']=='ready') echo 'checked'; ?>>
                                    <label class="form-check-label small" for="r_ready">Ready to Move</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status" value="under_construction" id="r_uc" onchange="this.form.submit()" <?php if(isset($_GET['status']) && $_GET['status']=='under_construction') echo 'checked'; ?>>
                                    <label class="form-check-label small" for="r_uc">Under Construction</label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="small fw-bold text-muted mb-1">Approval Authority</label>
                                <select name="auth" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">Any</option>
                                    <option value="HMDA" <?php if(isset($_GET['auth']) && $_GET['auth']=='HMDA') echo 'selected'; ?>>HMDA Approved</option>
                                    <option value="GHMC" <?php if(isset($_GET['auth']) && $_GET['auth']=='GHMC') echo 'selected'; ?>>GHMC Approved</option>
                                    <option value="DTCP" <?php if(isset($_GET['auth']) && $_GET['auth']=='DTCP') echo 'selected'; ?>>DTCP Approved</option>
                                </select>
                            </div>

                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">
                        <?php echo $result->num_rows; ?> Properties Found 
                        <?php if(isset($_GET['city'])) echo "in " . htmlspecialchars($_GET['city']); ?>
                    </h5>
                    <div class="dropdown">
                        <button class="btn btn-white border dropdown-toggle btn-sm" type="button" data-bs-toggle="dropdown">
                            Sort By
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><a class="dropdown-item" href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'newest'])); ?>">Newest First</a></li>
                            <li><a class="dropdown-item" href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_asc'])); ?>">Price: Low to High</a></li>
                            <li><a class="dropdown-item" href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_desc'])); ?>">Price: High to Low</a></li>
                        </ul>
                    </div>
                </div>

                <div class="row g-4">
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <div class="col-12">
                            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100 property-card">
                                <div class="row g-0">
                                    
                                    <div class="col-md-4 position-relative">
                                        <img src="uploads/properties/<?php echo $row['image_main']; ?>" class="w-100 h-100 object-fit-cover" style="min-height: 220px;">
                                        
                                        <div class="position-absolute top-0 start-0 m-2 d-flex flex-column gap-1">
                                            <?php if($row['regulatory_authority']): ?>
                                                <span class="badge bg-success shadow-sm text-uppercase" style="font-size: 0.7rem;">
                                                    <i class="bi bi-patch-check-fill me-1"></i> <?php echo $row['regulatory_authority']; ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <?php if($row['possession_status'] == 'ready'): ?>
                                                <span class="badge bg-dark shadow-sm" style="font-size: 0.7rem;">Ready to Move</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark shadow-sm" style="font-size: 0.7rem;">Under Construction</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="col-md-8">
                                        <div class="card-body p-4 d-flex flex-column h-100">
                                            
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h5 class="fw-bold text-dark mb-1">
                                                        <?php echo $row['unit_type']; ?> <?php echo ucfirst($row['property_type']); ?>
                                                    </h5>
                                                    <small class="text-muted fw-bold">in <?php echo $row['project_name']; ?></small>
                                                </div>
                                                <h4 class="fw-bold text-primary mb-0"><?php echo formatPrice($row['price']); ?></h4>
                                            </div>

                                            <p class="text-secondary small mb-3">
                                                <i class="bi bi-geo-alt-fill text-danger me-1"></i> 
                                                <?php echo $row['address_full']; ?>, <?php echo $row['city']; ?>
                                            </p>

                                            <div class="bg-light rounded p-3 mb-3">
                                                <div class="row text-center g-2 small">
                                                    <div class="col-4 border-end">
                                                        <span class="d-block text-muted">Area</span>
                                                        <strong class="text-dark"><?php echo $row['area_size']; ?> SFT</strong>
                                                    </div>
                                                    <div class="col-4 border-end">
                                                        <span class="d-block text-muted">Config</span>
                                                        <strong class="text-dark"><?php echo $row['unit_type']; ?></strong>
                                                    </div>
                                                    <div class="col-4">
                                                        <span class="d-block text-muted">Bathrooms</span>
                                                        <strong class="text-dark"><?php echo $row['bathrooms']; ?></strong>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                                <small class="text-muted">Posted by: <?php echo $row['owner_name']; ?></small>
                                                <a href="property_details.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary fw-bold px-4 rounded-pill stretched-link">
                                                    View Details
                                                </a>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <div class="mb-3"><i class="bi bi-search display-1 text-muted opacity-25"></i></div>
                            <h4 class="text-muted fw-bold">No Properties Found</h4>
                            <p class="text-secondary">Try adjusting your filters or search for a different city.</p>
                            <a href="properties.php" class="btn btn-primary mt-2">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>