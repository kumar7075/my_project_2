<?php
// Enable Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../includes/db_connect.php';

// 1. CHECK IF LOGGED IN
if (!isset($_SESSION['user_id'])) { 
    header("Location: ../login.php"); 
    exit(); 
}

// 2. CHECK ROLE (The New Warning Logic)
if ($_SESSION['role'] !== 'admin') {
    // If user is a Manager (or anyone else), send them to warning page
    header("Location: unauthorized.php"); 
    exit(); 
}

$msg = "";
$err = "";

// --- LOGIC: HERO SLIDES ---
if (isset($_POST['add_slide'])) {
    $heading = $conn->real_escape_string($_POST['heading']);
    $subtext = $conn->real_escape_string($_POST['subtext']);
    if (!empty($_FILES['slide_image']['name'])) {
        $fn = "slide_" . time() . ".jpg";
        if(move_uploaded_file($_FILES['slide_image']['tmp_name'], "../assets/img/" . $fn)) {
            $conn->query("INSERT INTO hero_slides (image_path, heading, subtext) VALUES ('$fn', '$heading', '$subtext')");
            $msg = "Slide added successfully!";
        } else { $err = "Image upload failed."; }
    } else { $err = "Image is required."; }
}

if (isset($_POST['edit_slide'])) {
    $id = $_POST['slide_id'];
    $heading = $conn->real_escape_string($_POST['heading']);
    $subtext = $conn->real_escape_string($_POST['subtext']);
    $conn->query("UPDATE hero_slides SET heading='$heading', subtext='$subtext' WHERE id='$id'");
    if (!empty($_FILES['slide_image']['name'])) {
        $fn = "slide_" . time() . ".jpg";
        if(move_uploaded_file($_FILES['slide_image']['tmp_name'], "../assets/img/" . $fn)) {
            $conn->query("UPDATE hero_slides SET image_path='$fn' WHERE id='$id'");
        }
    }
    $msg = "Slide updated!";
}

if (isset($_GET['del_slide'])) {
    $conn->query("DELETE FROM hero_slides WHERE id={$_GET['del_slide']}");
    header("Location: manage_content.php?msg=deleted"); exit();
}

// --- LOGIC: CITIES ---
if (isset($_POST['add_city'])) {
    $name = $conn->real_escape_string($_POST['city_name']);
    if (!empty($_FILES['city_image']['name'])) {
        $fn = "city_" . time() . ".jpg";
        if(move_uploaded_file($_FILES['city_image']['tmp_name'], "../assets/img/" . $fn)) {
            $conn->query("INSERT INTO featured_cities (city_name, city_image) VALUES ('$name', '$fn')");
            $msg = "City added!";
        }
    }
}

if (isset($_POST['edit_city'])) {
    $id = $_POST['city_id'];
    $name = $conn->real_escape_string($_POST['city_name']);
    $conn->query("UPDATE featured_cities SET city_name='$name' WHERE id='$id'");
    if (!empty($_FILES['city_image']['name'])) {
        $fn = "city_" . time() . ".jpg";
        if(move_uploaded_file($_FILES['city_image']['tmp_name'], "../assets/img/" . $fn)) {
            $conn->query("UPDATE featured_cities SET city_image='$fn' WHERE id='$id'");
        }
    }
    $msg = "City updated!";
}

if (isset($_GET['del_city'])) {
    $conn->query("DELETE FROM featured_cities WHERE id={$_GET['del_city']}");
    header("Location: manage_content.php?msg=deleted"); exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Content Manager | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Modern Card Styling */
        .content-card { transition: transform 0.3s ease, box-shadow 0.3s ease; border: none; border-radius: 12px; overflow: hidden; background: #fff; }
        .content-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); }
        
        /* Image Zoom Effect */
        .img-wrapper { height: 180px; overflow: hidden; position: relative; }
        .img-wrapper img { transition: transform 0.5s ease; width: 100%; height: 100%; object-fit: cover; }
        .content-card:hover .img-wrapper img { transform: scale(1.1); }
        
        /* Overlay Buttons */
        .card-actions { position: absolute; top: 10px; right: 10px; opacity: 0; transition: 0.3s; }
        .content-card:hover .card-actions { opacity: 1; }
        .action-btn { width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%; border: none; box-shadow: 0 2px 5px rgba(0,0,0,0.2); transition: 0.2s; }
        .btn-edit { background: white; color: #0d6efd; }
        .btn-edit:hover { background: #0d6efd; color: white; }
        .btn-del { background: white; color: #dc3545; }
        .btn-del:hover { background: #dc3545; color: white; }

        /* Table Styling */
        .custom-table thead th { border-top: none; border-bottom: 2px solid #f0f0f0; color: #6c757d; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; }
        .custom-table tbody td { padding: 15px 10px; vertical-align: middle; border-bottom: 1px solid #f8f9fa; }
        .city-avatar { width: 50px; height: 50px; border-radius: 10px; object-fit: cover; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold text-dark">Website Content</h3>
                    <p class="text-muted mb-0">Manage your Home Page slider and featured cities.</p>
                </div>
            </div>

            <?php if($msg) echo "<div class='alert alert-success alert-dismissible fade show border-0 shadow-sm'><i class='bi bi-check-circle-fill me-2'></i> $msg <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; ?>
            <?php if($err) echo "<div class='alert alert-danger alert-dismissible fade show border-0 shadow-sm'><i class='bi bi-exclamation-triangle-fill me-2'></i> $err <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; ?>

            <div class="d-flex justify-content-between align-items-center mt-5 mb-3">
                <h5 class="fw-bold text-secondary"><i class="bi bi-collection-play me-2"></i>Hero Slider</h5>
                <button class="btn btn-primary fw-bold px-4 rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#addSlideModal">
                    <i class="bi bi-plus-lg me-2"></i>Add Slide
                </button>
            </div>

            <div class="row g-4">
                <?php
                $slides = $conn->query("SELECT * FROM hero_slides ORDER BY id DESC");
                if($slides->num_rows > 0):
                    while($slide = $slides->fetch_assoc()):
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="content-card shadow-sm h-100 position-relative">
                            <div class="img-wrapper">
                                <img src="../assets/img/<?php echo $slide['image_path']; ?>" alt="Slide">
                                <div class="card-actions d-flex gap-2">
                                    <button class="action-btn btn-edit" onclick="editSlide(<?php echo $slide['id']; ?>, '<?php echo addslashes($slide['heading']); ?>', '<?php echo addslashes($slide['subtext']); ?>')"><i class="bi bi-pencil-fill"></i></button>
                                    <a href="manage_content.php?del_slide=<?php echo $slide['id']; ?>" class="action-btn btn-del" onclick="return confirm('Delete this slide?')"><i class="bi bi-trash-fill"></i></a>
                                </div>
                            </div>
                            <div class="p-3">
                                <h6 class="fw-bold text-dark text-truncate mb-1"><?php echo $slide['heading'] ?: '<span class="text-muted fst-italic">No Heading</span>'; ?></h6>
                                <p class="text-muted small text-truncate mb-0"><?php echo $slide['subtext']; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; else: ?>
                    <div class="col-12"><div class="p-5 text-center bg-white rounded shadow-sm"><p class="text-muted mb-0">No slides added yet.</p></div></div>
                <?php endif; ?>
            </div>

            <hr class="my-5 opacity-25">

            <div class="row">
                <div class="col-lg-12">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom-0">
                            <h5 class="fw-bold text-secondary mb-0"><i class="bi bi-buildings me-2"></i>Featured Cities</h5>
                            <button class="btn btn-dark btn-sm fw-bold rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addCityModal">
                                <i class="bi bi-plus-lg me-1"></i> Add City
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table custom-table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-4">Preview</th>
                                            <th>City Name</th>
                                            <th class="text-end pe-4">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $cities = $conn->query("SELECT * FROM featured_cities ORDER BY id DESC");
                                        if($cities->num_rows > 0):
                                            while($city = $cities->fetch_assoc()):
                                        ?>
                                        <tr>
                                            <td class="ps-4">
                                                <img src="../assets/img/<?php echo $city['city_image']; ?>" class="city-avatar">
                                            </td>
                                            <td>
                                                <span class="fw-bold text-dark"><?php echo $city['city_name']; ?></span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-light btn-sm text-primary me-2" onclick="editCity(<?php echo $city['id']; ?>, '<?php echo addslashes($city['city_name']); ?>')">
                                                    <i class="bi bi-pencil-square fs-6"></i>
                                                </button>
                                                <a href="manage_content.php?del_city=<?php echo $city['id']; ?>" class="btn btn-light btn-sm text-danger" onclick="return confirm('Remove this city?')">
                                                    <i class="bi bi-trash fs-6"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; else: ?>
                                            <tr><td colspan="3" class="text-center py-4 text-muted">No cities featured yet.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
               
            </div>

        </main>
    </div>
</div>

<div class="modal fade" id="addSlideModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
            <div class="modal-header border-0"><h5 class="modal-title fw-bold">Add Hero Slide</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="small fw-bold text-muted">Main Heading</label><input type="text" name="heading" class="form-control" placeholder="e.g. Dream Homes"></div>
                <div class="mb-3"><label class="small fw-bold text-muted">Subtext</label><input type="text" name="subtext" class="form-control" placeholder="e.g. Verified Plots in AP"></div>
                <div class="mb-4"><label class="small fw-bold text-muted">Background Image <span class="text-danger">*</span></label><input type="file" name="slide_image" class="form-control" required></div>
                <button type="submit" name="add_slide" class="btn btn-primary w-100 fw-bold">Save Slide</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editSlideModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
            <div class="modal-header border-0"><h5 class="modal-title fw-bold">Edit Slide</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="slide_id" id="es_id">
                <div class="mb-3"><label class="small fw-bold text-muted">Heading</label><input type="text" name="heading" id="es_head" class="form-control"></div>
                <div class="mb-3"><label class="small fw-bold text-muted">Subtext</label><input type="text" name="subtext" id="es_sub" class="form-control"></div>
                <div class="mb-4"><label class="small fw-bold text-muted">Change Image (Optional)</label><input type="file" name="slide_image" class="form-control"></div>
                <button type="submit" name="edit_slide" class="btn btn-success w-100 fw-bold">Update Changes</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="addCityModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
            <div class="modal-header border-0"><h5 class="modal-title fw-bold">Add City</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="small fw-bold text-muted">City Name</label><input type="text" name="city_name" class="form-control" required></div>
                <div class="mb-4"><label class="small fw-bold text-muted">Thumbnail <span class="text-danger">*</span></label><input type="file" name="city_image" class="form-control" required></div>
                <button type="submit" name="add_city" class="btn btn-dark w-100 fw-bold">Add City</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editCityModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
            <div class="modal-header border-0"><h5 class="modal-title fw-bold">Edit City</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="city_id" id="ec_id">
                <div class="mb-3"><label class="small fw-bold text-muted">City Name</label><input type="text" name="city_name" id="ec_name" class="form-control" required></div>
                <div class="mb-4"><label class="small fw-bold text-muted">Change Thumbnail</label><input type="file" name="city_image" class="form-control"></div>
                <button type="submit" name="edit_city" class="btn btn-primary w-100 fw-bold">Update</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function editSlide(id, head, sub) {
        document.getElementById('es_id').value = id;
        document.getElementById('es_head').value = head;
        document.getElementById('es_sub').value = sub;
        new bootstrap.Modal(document.getElementById('editSlideModal')).show();
    }
    function editCity(id, name) {
        document.getElementById('ec_id').value = id;
        document.getElementById('ec_name').value = name;
        new bootstrap.Modal(document.getElementById('editCityModal')).show();
    }
</script>
</body>
</html>