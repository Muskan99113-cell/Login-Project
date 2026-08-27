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

// ---- Role based setup (theme ke liye yahan bhi chahiye) ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor  = $isAdmin ? 'primary' : 'success';
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';

$message      = "";
$message_type = "success";

// ---- Current user ka data ----
$stmt = $conn->prepare("SELECT * FROM users WHERE name=?");
$stmt->execute([$_SESSION['name']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// ---- CHANGE PASSWORD ----
if(isset($_POST['change']))
{
    $old_password     = $_POST['old_password'];
    $new_password     = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $storedPassword = (string)$user['password'];
    $oldPasswordOk  = (password_get_info($storedPassword)['algo'] !== null)
        ? password_verify($old_password, $storedPassword)
        : hash_equals($storedPassword, $old_password);

    if(!$oldPasswordOk)
    {
        $message      = "Old password is incorrect";
        $message_type = "danger";
    }
    elseif($new_password != $confirm_password)
    {
        $message      = "New password and confirm password do not match";
        $message_type = "danger";
    }
    elseif(strlen($new_password) < 8)
    {
        $message      = "New password must be at least 8 characters";
        $message_type = "danger";
    }
    else
    {
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $user['id']]);
        $message      = "Password changed successfully";
        $message_type = "success";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Change Password</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>

<style>

body{ background:#f8f9fa; }

.wrapper{ display:flex; }
.main-content{ flex:1; }

.lock-icon{
    width:80px;
    height:80px;
    border-radius:50%;
    background:<?php echo $accentColor; ?>;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:2rem;
    margin:0 auto 15px;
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

                <div class="col-md-5">

                    <div class="card shadow-lg border-0">
                        <div class="card-body">

                            <div class="lock-icon">
                                <i class="bi bi-shield-lock-fill"></i>
                            </div>

                            <h4 class="text-center mb-4">Change Password</h4>

                            <?php if(!empty($message)) { ?>
                                <div class="alert alert-<?php echo $message_type; ?>">
                                    <?php echo htmlspecialchars($message); ?>
                                </div>
                            <?php } ?>

                            <form id="changePasswordForm" method="POST">

                                <div class="mb-3">
                                    <label class="form-label">Old Password</label>
                                    <input type="password" name="old_password" class="form-control"
                                           placeholder="Enter current password">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control"
                                           placeholder="Enter new password">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control"
                                           placeholder="Confirm new password">
                                </div>

                                <button type="submit" name="change" class="btn btn-<?php echo $themeColor; ?> w-100">
                                    Update Password
                                </button>

                            </form>

                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script>
$(document).ready(function(){
    $("#changePasswordForm").validate({
        rules: {
            old_password: { required: true },
            new_password: { required: true, minlength: 8 },
            confirm_password: { required: true, equalTo: "#new_password" }
        },
        messages: {
            old_password:     { required: "Please enter your current password" },
            new_password:     { required: "Please enter a new password", minlength: "Password must be at least 8 characters" },
            confirm_password: { required: "Please confirm your new password", equalTo: "Passwords do not match" }
        }
    });
});
</script>

<?php include 'footer.php'; ?>