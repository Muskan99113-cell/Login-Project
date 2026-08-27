<?php

session_start();

if(!isset($_SESSION['name']))
{
    header("Location: index.php");
    exit();
}

include 'db.php';

// ---- Navbar profile photo ----
$nav_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE name=?");
$nav_stmt->execute([$_SESSION['name']]);
$nav_user = $nav_stmt->fetch(PDO::FETCH_ASSOC);

// ---- Role based setup ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor  = $isAdmin ? 'primary' : 'success';
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';
$accentDark  = $isAdmin ? '#35291a' : '#8c6a3c';
$pageTitle   = $isAdmin ? 'Admin Dashboard' : 'User Dashboard';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo $pageTitle; ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>

body{ background:#f8f9fa; }

.card{ border-radius:15px; }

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

.dropdown-menu .dropdown-item:hover{
    background:<?php echo $accentColor; ?>;
    color:#fff;
}

.welcome-icon{
    width:70px;
    height:70px;
    border-radius:50%;
    background:linear-gradient(135deg, <?php echo $accentColor; ?>, <?php echo $accentDark; ?>);
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:2rem;
    margin:0 auto 15px;
    box-shadow:0 4px 15px rgba(0,0,0,0.15);
}

.welcome-text{ font-weight:700; color:#222; }

.welcome-msg{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:<?php echo $isAdmin ? '#e7f0ff' : '#e6f9f0'; ?>;
    border:1px solid <?php echo $isAdmin ? '#b6d4fe' : '#b8ecd1'; ?>;
    color:<?php echo $accentColor; ?>;
    font-weight:500;
    padding:12px 20px;
    border-radius:10px;
}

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

                <div class="col-md-8">

                    <div class="card-body text-center">

                        <div class="welcome-icon">
                            <i class="bi bi-person-check-fill"></i>
                        </div>

                        <h1 class="mb-2 welcome-text">
                            Welcome, <span class="text-<?php echo $themeColor; ?>"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                        </h1>

                        <div class="alert alert-success welcome-msg">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <?php
                            if(isset($_SESSION['msg']))
                            {
                                echo htmlspecialchars($_SESSION['msg']);
                                unset($_SESSION['msg']);
                            }
                            else
                            {
                                echo htmlspecialchars($_SESSION['name']) . ", you are logged in successfully 🎉";
                            }
                            ?>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>