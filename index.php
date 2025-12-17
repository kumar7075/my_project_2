<?php
// 1. ENABLE ERROR REPORTING
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'includes/db_connect.php';
include 'includes/header.php';

// --- FETCH DATA FOR SECTIONS ---

// 1. Fetch Hero Slides
$hero_query = "SELECT * FROM hero_slides ORDER BY id DESC";
$hero_result = $conn->query($hero_query);

// 2. Fetch Featured Cities
$city_query = "SELECT * FROM featured_cities ORDER BY id DESC";
$city_result = $conn->query($city_query);

// 3. Fetch Latest Properties (Live Inventory)
// 3. Fetch Latest Properties (ONLY ACTIVE)
// We changed status != 'deleted' to status = 'active' so SOLD items do not show here.
$prop_query = "SELECT * FROM properties WHERE admin_approval = 'approved' AND status = 'active' ORDER BY id DESC LIMIT 6";
$prop_result = $conn->query($prop_query);
?>

<header class="position-relative">
    
    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="4000">
        <div class="carousel-inner">
            <?php
            // CHECK IF SLIDES EXIST
            if ($hero_result && $hero_result->num_rows > 0) {
                $active = true;
                while($slide = $hero_result->fetch_assoc()):
            ?>
                <div class="carousel-item <?php echo $active ? 'active' : ''; ?>" style="height: 600px;">
                    <img src="assets/img/<?php echo $slide['image_path']; ?>" class="d-block w-100 h-100" style="object-fit: cover; filter: brightness(0.6);">
                    <div class="carousel-caption d-none d-md-block" style="top: 20%;">
                        <h1 class="display-3 fw-bold text-shadow"><?php echo $slide['heading']; ?></h1>
                        <p class="fs-4 text-warning text-shadow"><?php echo $slide['subtext']; ?></p>
                    </div>
                </div>
            <?php 
                $active = false; 
                endwhile; 
            } else {
                // FALLBACK IMAGE (If admin hasn't uploaded slides yet)
                echo '<div class="carousel-item active" style="height: 600px;">
                        <img src="https://images.unsplash.com/photo-1560518883-ce09059eeffa?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" class="d-block w-100 h-100" style="object-fit: cover; filter: brightness(0.6);">
                        <div class="carousel-caption d-none d-md-block" style="top: 20%;">
                            <h1 class="display-3 fw-bold">Find Your Dream Home</h1>
                            <p class="fs-4 text-warning">Verified Properties in AP & Telangana</p>
                        </div>
                      </div>';
            }
            ?>
        </div>
    </div>

    <div class="position-absolute top-50 start-50 translate-middle w-100 px-3 z-3">
        <div class="card p-4 mx-auto shadow-lg border-0" style="max-width: 850px; border-radius: 15px; background: rgba(255,255,255,0.95);">
            <form action="properties.php" method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <div class="form-floating">
                        <select name="type" class="form-select border-0 bg-light fw-bold" id="floatingSelect">
                            <option value="">All Types</option>
                            <option value="open_plot">Open Plots</option>
                            <option value="house">Ind. House</option>
                            <option value="apartment">Apartment</option>
                        </select>
                        <label for="floatingSelect">Property Type</label>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="form-floating">
                        <input type="text" name="city" class="form-control border-0 bg-light fw-bold" id="floatingInput" placeholder="City">
                        <label for="floatingInput"><i class="bi bi-search me-2"></i>Search City (e.g. Vijayawada)</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 h-100 py-3 fw-bold shadow-sm" style="min-height: 58px;">
                        SEARCH
                    </button>
                </div>
            </form>
        </div>
    </div>
</header>

<section class="py-5 bg-white">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="mb-2 fw-bold text-secondary">Explore Top Cities</h2>
            <p class="text-muted">High-growth residential hotspots selected for you.</p>
        </div>

        <div class="row justify-content-center g-4">
            <?php
            if ($city_result && $city_result->num_rows > 0):
                while($city = $city_result->fetch_assoc()):
            ?>
            <div class="col-6 col-md-3 col-lg-2">
                <a href="properties.php?city=<?php echo $city['city_name']; ?>" class="text-decoration-none text-dark group-hover">
                    <div class="city-card text-center">
                        <div class="city-img-wrapper shadow-sm rounded-circle overflow-hidden mx-auto mb-3" style="width: 120px; height: 120px; border: 4px solid #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <img src="assets/img/<?php echo $city['city_image']; ?>" 
                                 class="w-100 h-100 object-fit-cover transition-transform" 
                                 style="transition: 0.5s;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'" 
                                 alt="<?php echo $city['city_name']; ?>">
                        </div>
                        <h6 class="fw-bold"><?php echo $city['city_name']; ?></h6>
                    </div>
                </a>
            </div>
            <?php 
                endwhile;
            else:
                // FALLBACK IF NO CITIES ADDED YET
                echo "<p class='text-center text-muted'>No cities featured yet. Admin, please add cities in the dashboard.</p>";
            endif; 
            ?>
        </div>
    </div>
</section>

<section class="py-5" style="background-color: #F8F9FA;">
    <div class="container py-4">
        <h3 class="mb-4 fw-bold text-secondary">Browse by Property Type</h3>
        <div class="row g-4">
            
            <div class="col-md-4 col-12">
                <a href="properties.php?type=open_plot" class="text-decoration-none">
                    <div class="card border-0 shadow-sm p-4 text-center h-100 feature-card">
                        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 80px; height: 80px; background: #eef2ff;">
                            <i class="bi bi-layers-fill text-primary" style="font-size: 2.5rem;"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Open Plots</h5>
                        <p class="text-muted small mb-0">HMDA / DTCP Approved</p>
                    </div>
                </a>
            </div>

            <div class="col-md-4 col-12">
                <a href="properties.php?type=house" class="text-decoration-none">
                    <div class="card border-0 shadow-sm p-4 text-center h-100 feature-card">
                        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 80px; height: 80px; background: #fff4e6;">
                            <i class="bi bi-house-door-fill" style="font-size: 2.5rem; color: #F37021;"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Independent Houses</h5>
                        <p class="text-muted small mb-0">Move-in Ready</p>
                    </div>
                </a>
            </div>

            <div class="col-md-4 col-12">
                <a href="properties.php?type=apartment" class="text-decoration-none">
                    <div class="card border-0 shadow-sm p-4 text-center h-100 feature-card">
                        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 80px; height: 80px; background: #e6fffa;">
                            <i class="bi bi-building" style="font-size: 2.5rem; color: #0f5132;"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Apartments</h5>
                        <p class="text-muted small mb-0">Gated Communities</p>
                    </div>
                </a>
            </div>

        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="mb-1 fw-bold text-secondary">Premium Projects</h2>
                <p class="text-muted mb-0">Verified properties handpicked by Sonthillu.</p>
            </div>
            <a href="properties.php" class="btn btn-outline-primary fw-bold">View All Properties</a>
        </div>

        <div class="row g-4">
            <?php
            if ($prop_result && $prop_result->num_rows > 0) {
                while($prop = $prop_result->fetch_assoc()) {
                     include 'includes/property_card.php';
                } 
            } else {
                echo "<div class='col-12 text-center py-5'>
                        <div class='bg-light rounded p-5 border border-dashed'>
                            <i class='bi bi-house-exclamation fs-1 text-muted mb-3'></i>
                            <h4 class='text-muted'>No verified properties available.</h4>
                        </div>
                      </div>";
            }
            ?>
        </div>
    </div>
</section>

<style>
    .feature-card { transition: transform 0.3s; cursor: pointer; }
    .feature-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
</style>

<?php include 'includes/footer.php'; ?>