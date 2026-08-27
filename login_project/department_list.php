<?php

session_start();

if(!isset($_SESSION['name']))
{
    header("Location: index.php");
    exit();
}

// ---- Sirf Admin access kar sake ----
if(!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1)
{
    header("Location: user_dashboard.php");
    exit();
}

include 'db.php';

$nav_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE name=?");
$nav_stmt->execute([$_SESSION['name']]);
$nav_user = $nav_stmt->fetch(PDO::FETCH_ASSOC);

// ---- Role based theme (Admin only page, always blue) ----
$isAdmin     = true;
$themeColor  = 'primary';
$accentColor = '#1e1a15';
$accentDark  = '#35291a';
$pageTitle   = 'Admin Dashboard';

$stmt = $conn->prepare("SELECT * FROM department ORDER BY id DESC");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Department List</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>

body{ background:#f8f9fa; }

.sidebar{
    width:260px;
    min-height:100vh;
    background:#fff;
    border-right:1px solid #e9ecef;
    padding-top:20px;
}

.sidebar .nav-link{
    color:#333;
    padding:10px 20px;
    border-radius:8px;
    margin:2px 10px;
}

.sidebar .nav-link:hover,
.sidebar .nav-link.active{
    background:<?php echo $accentColor; ?>;
    color:#fff;
}

.sidebar .nav-link.sub-link{
    padding-left:40px;
    font-size:0.93rem;
}

.sidebar .nav-link:focus-visible{
    outline:2px solid <?php echo $accentColor; ?>;
    outline-offset:-2px;
}

.sidebar .nav-link:focus:not(:focus-visible){
    outline:none;
    box-shadow:none;
}

.wrapper{ display:flex; }
.main-content{ flex:1; }

.profile-icon{
    width:38px;
    height:38px;
    border-radius:50%;
    background:#fff;
    color:<?php echo $accentColor; ?>;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:1.3rem;
}

table, td, th{ cursor:default !important; }
table td, table th{ user-select:none; }

</style>

</head>

<?php include 'header.php'; ?>

<div class="wrapper">

    <?php include 'sidebar.php'; ?>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <div class="container mt-5">

            <div class="card shadow-lg border-0">
                <div class="card-body">

                    <h3 class="mb-4">Department List</h3>

                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Department Name</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = 1;
                            foreach($rows as $row)
                            {
                                echo "<tr>";
                                echo "<td>" . $i++ . "</td>";
                                echo "<td>" . htmlspecialchars($row['department_name']) . "</td>";
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>

                </div>
            </div>

        </div>

    </div>

</div>

<?php include 'footer.php'; ?>