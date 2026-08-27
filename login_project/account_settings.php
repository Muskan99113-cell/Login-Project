<?php

session_start();

if(!isset($_SESSION['name']))
{
    header("Location: index.php");
    exit();
}

include 'db.php';

$nav_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE name=?");
$nav_stmt->execute([$_SESSION['name']]);
$nav_user = $nav_stmt->fetch(PDO::FETCH_ASSOC);

// ---- Current user ka pura data laana ----
$stmt = $conn->prepare(
    "SELECT u.*, d.department_name, des.designation_name, r.role_name
     FROM users u
     LEFT JOIN department d ON u.department_id = d.id
     LEFT JOIN designation des ON u.designation_id = des.id
     LEFT JOIN role r ON u.role_id = r.id
     WHERE u.name = ?"
);
$stmt->execute([$_SESSION['name']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Account Settings</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
table, td, th { cursor:default !important; }
table td, table th { user-select:none; }

.info-row{
    display:flex;
    justify-content:space-between;
    padding:12px 0;
    border-bottom:1px solid var(--border);
}
.info-row:last-child{ border-bottom:none; }
.info-label{ color:var(--muted); font-weight:500; }
.info-value{ font-weight:600; color:var(--ink); }
</style>

</head>

<body>

<?php include 'header.php'; ?>

<div class="wrapper">
    <?php include 'sidebar.php'; ?>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <div class="container mt-5">

            <div class="row justify-content-center">

                <div class="col-md-7">

                    <div class="card shadow-lg border-0 mb-4">
                        <div class="card-body">

                            <h4 class="mb-4">
                                <i class="bi bi-person-badge me-2"></i>
                                Account Overview
                            </h4>

                            <div class="info-row">
                                <span class="info-label">Full Name</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['name']); ?></span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">Email</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">Mobile Number</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['mobileno']); ?></span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">Department</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['department_name'] ?? 'Not assigned'); ?></span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">Designation</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['designation_name'] ?? 'Not assigned'); ?></span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">Role</span>
                                <span class="info-value">
                                    <span class="badge-role">
                                        <?php echo htmlspecialchars($user['role_name'] ?? 'Not assigned'); ?>
                                    </span>
                                </span>
                            </div>

                            <div class="info-row">
                                <span class="info-label">User ID</span>
                                <span class="info-value">#<?php echo (int)$user['id']; ?></span>
                            </div>

                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php include 'footer.php'; ?>
