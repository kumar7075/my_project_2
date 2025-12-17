<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar collapse" style="background-color: #0F2C59; min-height: 100vh;">
    <div class="position-sticky pt-3 h-100 d-flex flex-column justify-content-between">
        
        <div class="px-4 mb-4 mt-2">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-white p-1 rounded">
                    <img src="../assets/img/logo.jpg" style="width: 40px; height: 40px; object-fit: contain;">
                </div>
                <div style="line-height: 1.2;">
                    <h6 class="text-white fw-bold mb-0 text-uppercase tracking-wider">Sonthillu</h6>
                    <small class="text-white-50" style="font-size: 0.65rem;">ADMIN CONSOLE</small>
                </div>
            </div>
        </div>

        <ul class="nav flex-column px-2">
            
            <li class="px-3 mt-2 mb-2 text-uppercase text-white-50 fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Overview</li>

            <li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center <?php echo ($page=='dashboard')?'active-orange':'text-white-50'; ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2 me-3"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center <?php echo ($page=='analytics')?'active-orange':'text-white-50'; ?>" href="analytics.php">
                    <i class="bi bi-graph-up-arrow me-3"></i> Analytics
                </a>
            </li>

            <li class="px-3 mt-4 mb-2 text-uppercase text-white-50 fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Operations</li>
            
            <li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center justify-content-between <?php echo ($page=='properties')?'active-orange text-white':'text-white-50'; ?>" 
                   href="#propSubmenu" data-bs-toggle="collapse">
                    <span><i class="bi bi-houses me-3"></i> Inventory</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse <?php echo ($page=='properties')?'show':''; ?>" id="propSubmenu">
                    <ul class="nav flex-column ps-4 mt-1 small">
                        <li class="nav-item"><a href="all_properties.php" class="nav-link py-2 text-white-50 hover-light">Active Listings</a></li>
                        <li class="nav-item">
                            <a href="all_properties.php?status=pending" class="nav-link py-2 text-warning fw-bold d-flex justify-content-between">
                                Pending Review
                                <?php $pen = $conn->query("SELECT count(*) FROM properties WHERE admin_approval='pending' AND status!='deleted'")->fetch_row()[0];
                                if($pen>0) echo "<span class='badge bg-warning text-dark'>$pen</span>"; ?>
                            </a>
                        </li>
                        <li class="nav-item"><a href="all_properties.php?status=rejected" class="nav-link py-2 text-white-50 hover-light">Rejected Assets</a></li>
                        <li class="nav-item"><a href="all_properties.php?status=sold" class="nav-link py-2 text-white-50 hover-light">Sold Archive</a></li>
                        <li class="nav-item border-top border-white border-opacity-10 mt-1 pt-1">
                            <a href="all_properties.php?status=deleted" class="nav-link py-2 text-danger hover-light"><i class="bi bi-trash me-2"></i>De-listed Items</a>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center <?php echo ($page=='visits')?'active-orange':'text-white-50'; ?>" href="visit_requests.php">
                    <i class="bi bi-calendar-check me-3"></i> Site Visits
                    <?php $vis = $conn->query("SELECT count(*) FROM visit_requests WHERE status='pending'")->fetch_row()[0];
                    if($vis>0) echo "<span class='badge bg-danger ms-auto'>$vis</span>"; ?>
                </a>
            </li>

            <?php if($_SESSION['role'] === 'admin'): ?>
            <li class="px-3 mt-4 mb-2 text-uppercase text-white-50 fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Administration</li>
            
            <li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center <?php echo ($page=='users')?'active-orange':'text-white-50'; ?>" href="users.php">
                    <i class="bi bi-people me-3"></i> Users & Staff
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center <?php echo ($page=='pricing')?'active-orange':'text-white-50'; ?>" href="pricing_rules.php">
                    <i class="bi bi-currency-rupee me-3"></i> Pricing Engine
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center <?php echo ($page=='approvals')?'active-orange':'text-white-50'; ?>" href="manage_approvals.php">
                    <i class="bi bi-patch-check me-3"></i> Authorities
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center <?php echo ($page=='content')?'active-orange':'text-white-50'; ?>" href="manage_content.php">
                    <i class="bi bi-images me-3"></i> Content / CMS
                </a>
            </li>

			<li class="nav-item mb-1">
                <a class="nav-link rounded-2 px-3 d-flex align-items-center <?php echo ($page=='settings')?'active-orange':'text-white-50'; ?>" href="settings.php">
                    <i class="bi bi-gear-fill me-3"></i> General Settings
                </a>
            </li>		
            <?php endif; ?>

        </ul>

        <div class="p-3 mt-auto border-top border-white border-opacity-10 bg-black bg-opacity-25">
            <div class="d-flex align-items-center">
                <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 35px; height: 35px;">
                    <?php echo strtoupper(substr($_SESSION['full_name'],0,1)); ?>
                </div>
                <div class="ms-3" style="line-height: 1.2;">
                    <div class="fw-bold text-white small"><?php echo $_SESSION['full_name']; ?></div>
                    <a href="../logout.php" class="text-decoration-none text-danger small fw-bold" style="font-size: 0.7rem;">LOGOUT</a>
                </div>
            </div>
        </div>

    </div>
</nav>

<style>
    :root {
        --son-blue: #0F2C59;
        --son-orange: #F37021;
        --son-bg: #f4f6f8;
        --son-text: #333;
    }
    body { background-color: var(--son-bg); font-family: 'Segoe UI', system-ui, sans-serif; color: var(--son-text); }
    
    /* Active State for Sidebar */
    .active-orange {
        background-color: var(--son-orange) !important;
        color: white !important;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(243, 112, 33, 0.4);
    }
    
    .nav-link { transition: all 0.2s; }
    .nav-link:hover:not(.active-orange) { background-color: rgba(255,255,255,0.05); color: white !important; }
    .hover-light:hover { color: white !important; padding-left: 8px; }
    
    /* Card Standardization */
    .card { border: none; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
    .card-header { background-color: white; border-bottom: 1px solid #eee; font-weight: 600; }
    
    /* Table Standardization */
    .table thead th { 
        background-color: #e9ecef; 
        color: #495057; 
        font-weight: 700; 
        text-transform: uppercase; 
        font-size: 0.7rem; 
        letter-spacing: 0.5px; 
    }
</style>