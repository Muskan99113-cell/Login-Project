<?php
// ---- Role based theme (har page pe yahi use hoga) ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor  = $isAdmin ? 'primary' : 'success';
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';
$accentDark  = $isAdmin ? '#35291a' : '#8c6a3c';
$pageTitle   = $isAdmin ? 'Admin Dashboard' : 'User Dashboard';
?>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-dark bg-<?php echo $themeColor; ?>">
    <div class="container-fluid">
        <a class="navbar-brand mb-0 h1" href="<?php echo $isAdmin ? 'admin_dashboard.php' : 'user_dashboard.php'; ?>">
            <?php echo $pageTitle; ?>
        </a>

        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <?php if(!empty($nav_user['profile_photo']) && file_exists("uploads/" . $nav_user['profile_photo'])) { ?>
                    <img src="uploads/<?php echo htmlspecialchars($nav_user['profile_photo']); ?>"
                         style="width:38px;height:38px;border-radius:50%;object-fit:cover;border:2px solid #b08a54;">
                <?php } else { ?>
                    <span class="profile-icon">
                        <i class="bi bi-person-fill"></i>
                    </span>
                <?php } ?>
                <span class="text-white ms-2"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                <span class="role-pill"><?php echo $isAdmin ? 'Admin' : 'Employee'; ?></span>
            </a>

            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <span class="dropdown-item-text fw-bold">
                        <?php echo htmlspecialchars($_SESSION['name']); ?>
                    </span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a href="profile_management.php" class="dropdown-item">
                        <i class="bi bi-person me-2"></i> My Profile
                    </a>
                </li>
                <li>
                    <a href="account_settings.php" class="dropdown-item">
                        <i class="bi bi-gear me-2"></i> Account Settings
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a href="logout.php" class="dropdown-item text-danger">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
