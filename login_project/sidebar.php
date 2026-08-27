<!-- ===== SIDEBAR ===== -->
<div class="sidebar">
    <ul class="nav flex-column">

        <!-- Dashboard -->
        <li class="nav-item">
            <a href="<?php echo $isAdmin ? 'admin_dashboard.php' : 'user_dashboard.php'; ?>"
               class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' || basename($_SERVER['PHP_SELF']) == 'user_dashboard.php') ? 'active' : ''; ?>">
                <i class="bi bi-house-door me-2"></i> Dashboard
            </a>
        </li>

        <?php if($isAdmin) { ?>
        <!-- ADMIN ONLY: List Menu -->
        <li class="nav-item">
            <a href="#listMenu" data-bs-toggle="collapse" class="nav-link d-flex justify-content-between align-items-center" aria-expanded="false">
                <span><i class="bi bi-list-ul me-2"></i> List</span>
                <i class="bi bi-chevron-down"></i>
            </a>
            <div class="collapse" id="listMenu">
                <ul class="nav flex-column">
                    <li class="nav-item"><a href="department_list.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='department_list.php'?'active':''; ?>">Department List</a></li>
                    <li class="nav-item"><a href="designation_list.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='designation_list.php'?'active':''; ?>">Designation List</a></li>
                    <li class="nav-item"><a href="role_list.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='role_list.php'?'active':''; ?>">Role List</a></li>
                    <li class="nav-item"><a href="gallery.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='gallery.php'?'active':''; ?>">Gallery</a></li>
                </ul>
            </div>
        </li>
        <?php } ?>

        <!-- Attendance (Both) -->
        <li class="nav-item">
            <a href="#attendanceMenu" data-bs-toggle="collapse" class="nav-link d-flex justify-content-between align-items-center"
               aria-expanded="<?php echo in_array(basename($_SERVER['PHP_SELF']), ['attendance_mark.php','attendance_report.php']) ? 'true' : 'false'; ?>">
                <span><i class="bi bi-calendar-check me-2"></i> Attendance</span>
                <i class="bi bi-chevron-down"></i>
            </a>
            <div class="collapse <?php echo in_array(basename($_SERVER['PHP_SELF']), ['attendance_mark.php','attendance_report.php']) ? 'show' : ''; ?>" id="attendanceMenu">
                <ul class="nav flex-column">
                    <?php if($isAdmin) { ?>
                        <li class="nav-item"><a href="attendance_report.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='attendance_report.php'?'active':''; ?>">Attendance Report</a></li>
                    <?php } else { ?>
                        <li class="nav-item"><a href="attendance_mark.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='attendance_mark.php'?'active':''; ?>">Mark Attendance</a></li>
                    <?php } ?>
                </ul>
            </div>
        </li>

        <?php if($isAdmin) { ?>
        <!-- ADMIN ONLY: Leave Management -->
        <li class="nav-item">
            <a href="leave_management.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])=='leave_management.php'?'active':''; ?>">
                <i class="bi bi-envelope-paper me-2"></i> Leave Management
            </a>
        </li>
        <?php } else { ?>
        <!-- USER ONLY: Apply Leave -->
        <li class="nav-item">
            <a href="apply_leave.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])=='apply_leave.php'?'active':''; ?>">
                <i class="bi bi-envelope-paper me-2"></i> Apply Leave
            </a>
        </li>
        <!-- USER ONLY: Gallery -->
        <li class="nav-item">
            <a href="gallery.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])=='gallery.php'?'active':''; ?>">
                <i class="bi bi-images me-2"></i> Gallery
            </a>
        </li>
        <?php } ?>

        <?php if($isAdmin) { ?>
        <!-- ADMIN ONLY: Management Menu -->
        <li class="nav-item">
            <a href="#managementMenu" data-bs-toggle="collapse" class="nav-link d-flex justify-content-between align-items-center"
               aria-expanded="<?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_user.php','role_management.php','department_management.php','designation_management.php']) ? 'true' : 'false'; ?>">
                <span><i class="bi bi-gear me-2"></i> Management</span>
                <i class="bi bi-chevron-down"></i>
            </a>
            <div class="collapse <?php echo in_array(basename($_SERVER['PHP_SELF']), ['add_user.php','role_management.php','department_management.php','designation_management.php']) ? 'show' : ''; ?>" id="managementMenu">
                <ul class="nav flex-column">
                    <li class="nav-item"><a href="add_user.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='add_user.php'?'active':''; ?>">Add User</a></li>
                    <li class="nav-item"><a href="role_management.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='role_management.php'?'active':''; ?>">Role Management</a></li>
                    <li class="nav-item"><a href="designation_management.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='designation_management.php'?'active':''; ?>">Designation Management</a></li>
                    <li class="nav-item"><a href="department_management.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='department_management.php'?'active':''; ?>">Department Management</a></li>
                    <li class="nav-item"><a href="change_password.php" class="nav-link sub-link <?php echo basename($_SERVER['PHP_SELF'])=='change_password.php'?'active':''; ?>">Change Password</a></li>
                </ul>
            </div>
        </li>
        <?php } else { ?>
        <!-- USER ONLY: Change Password -->
        <li class="nav-item">
            <a href="change_password.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])=='change_password.php'?'active':''; ?>">
                <i class="bi bi-shield-lock me-2"></i> Change Password
            </a>
        </li>
        <!-- USER ONLY: My Profile -->
        <li class="nav-item">
            <a href="profile_management.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])=='profile_management.php'?'active':''; ?>">
                <i class="bi bi-person me-2"></i> My Profile
            </a>
        </li>
        <!-- USER ONLY: Account Settings -->
        <li class="nav-item">
            <a href="account_settings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF'])=='account_settings.php'?'active':''; ?>">
                <i class="bi bi-gear me-2"></i> Account Settings
            </a>
        </li>
        <?php } ?>

    </ul>
</div>