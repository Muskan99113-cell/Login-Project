<?php

session_start();

if(!isset($_SESSION['name']))
{
    header("Location: index.php");
    exit();
}

include 'db.php';

$message = "";

// ---- Current user ka data laana ----
$stmt = $conn->prepare("SELECT * FROM users WHERE name=?");
$stmt->execute([$_SESSION['name']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// ---- Role based theme (same pattern as leave_management.php) ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor  = $isAdmin ? 'primary' : 'success';
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';
$pageTitle   = $isAdmin ? 'Admin Dashboard' : 'User Dashboard';

// ---- REMOVE PHOTO ----
if(isset($_POST['remove_photo']))
{
    if(!empty($user['profile_photo']))
    {
        $uploadDir = __DIR__ . "/uploads/";

        if(file_exists($uploadDir . $user['profile_photo']))
        {
            unlink($uploadDir . $user['profile_photo']);
        }

        $stmt = $conn->prepare("UPDATE users SET profile_photo=NULL WHERE id=?");
        $stmt->execute([$user['id']]);

        $message = "Profile photo removed successfully";

        $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
        $stmt->execute([$user['id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// ---- UPDATE PROFILE (Name/Mobile/Email + Photo agar select ki ho) ----
if(isset($_POST['update']))
{
    $name     = $_POST['name'];
    $mobileno = $_POST['mobileno'];
    $email    = $_POST['email'];

    $check = $conn->prepare("SELECT * FROM users WHERE email=? AND id!=?");
    $check->execute([$email, $user['id']]);

    if($check->rowCount() > 0)
    {
        $message = "This email is already used by another account";
    }
    else
    {
        $newPhotoName = $user['profile_photo']; // default: purani photo rakho

        // ---- Agar photo bhi select ki gayi hai, usko bhi process karo ----
        if(isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK)
        {
            $allowedExt  = ['png', 'jpg', 'jpeg'];
            $allowedMime = ['image/png', 'image/jpeg'];

            $originalName = $_FILES['photo']['name'];
            $tmpPath      = $_FILES['photo']['tmp_name'];
            $ext          = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            if(!in_array($ext, $allowedExt))
            {
                $message = "Invalid file type. Only PNG/JPG allowed.";
            }
            else
            {
                $finfo    = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $tmpPath);
                finfo_close($finfo);

                if(!in_array($mimeType, $allowedMime))
                {
                    $message = "Invalid file content. Only real PNG/JPG images allowed.";
                }
                elseif($_FILES['photo']['size'] > 2 * 1024 * 1024)
                {
                    $message = "File too large. Max 2MB allowed.";
                }
                else
                {
                    $uploadDir = __DIR__ . "/uploads/";

                    if(!is_dir($uploadDir))
                    {
                        mkdir($uploadDir, 0755, true);
                    }

                    $newFileName = bin2hex(random_bytes(16)) . "." . $ext;
                    $destination = $uploadDir . $newFileName;

                    if(move_uploaded_file($tmpPath, $destination))
                    {
                        // Purani photo delete karo
                        if(!empty($user['profile_photo']) && file_exists($uploadDir . $user['profile_photo']))
                        {
                            unlink($uploadDir . $user['profile_photo']);
                        }

                        $newPhotoName = $newFileName;
                    }
                    else
                    {
                        $message = "Failed to upload photo. Try again.";
                    }
                }
            }
        }

        // ---- Agar koi photo error nahi aaya to hi update karo ----
        if(empty($message))
        {
            $stmt = $conn->prepare(
                "UPDATE users SET name=?, mobileno=?, email=?, profile_photo=? WHERE id=?"
            );
            $stmt->execute([$name, $mobileno, $email, $newPhotoName, $user['id']]);

            $_SESSION['name'] = $name;

            $message = "Profile updated successfully";

            $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
            $stmt->execute([$user['id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Profile Management</title>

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

.dropdown-menu .dropdown-item:hover{
    background:<?php echo $accentColor; ?>;
    color:#fff;
}

.profile-avatar-large{
    width:100px;
    height:100px;
    border-radius:50%;
    background:<?php echo $accentColor; ?>;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:2.5rem;
    margin:0 auto;
    object-fit:cover;
    border:3px solid <?php echo $accentColor; ?>;
}

</style>

</head>

<body>
    <?php include 'header.php'; ?>

<div class="wrapper">
    <?php include 'sidebar.php'; ?>

    

    <div class="main-content">

        <div class="container mt-5">

            <div class="row justify-content-center">

                <div class="col-md-6">

                    <div class="card shadow-lg border-0">
                        <div class="card-body">

                            <?php if(!empty($message)) { ?>
                                <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
                            <?php } ?>

                            <h4 class="text-center mb-4">My Profile</h4>

                            <!-- ===== Single Form: Photo + Profile Info ===== -->
                            <form method="POST" enctype="multipart/form-data" id="profileForm">

                                <div class="text-center mb-4">

                                    <?php if(!empty($user['profile_photo']) && file_exists("uploads/" . $user['profile_photo'])) { ?>

                                        <img src="uploads/<?php echo htmlspecialchars($user['profile_photo']); ?>"
                                             id="previewImage"
                                             class="profile-avatar-large">

                                    <?php } else { ?>

                                        <img src="images/default.png"
                                             id="previewImage"
                                             class="profile-avatar-large">

                                    <?php } ?>

                                    <input type="file"
                                           name="photo"
                                           id="photoUploadInput"
                                           accept=".png,.jpg,.jpeg"
                                           hidden>

                                    <br>

                                    <?php if(!empty($user['profile_photo'])) { ?>

                                        <button type="button"
                                                class="btn btn-outline-primary mt-3"
                                                onclick="document.getElementById('photoUploadInput').click();">
                                            Change Photo
                                        </button>

                                        <button type="submit"
                                                name="remove_photo"
                                                class="btn btn-outline-danger mt-3"
                                                onclick="return confirm('Are you sure you want to remove your profile photo?');">
                                            Delete Photo
                                        </button>

                                    <?php } else { ?>

                                        <button type="button"
                                                class="btn btn-outline-primary mt-3"
                                                onclick="document.getElementById('photoUploadInput').click();">
                                            Upload Photo
                                        </button>

                                    <?php } ?>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text"
                                           name="name"
                                           class="form-control"
                                           value="<?php echo htmlspecialchars($user['name']); ?>"
                                           required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Mobile Number</label>
                                    <input type="text"
                                           name="mobileno"
                                           class="form-control"
                                           value="<?php echo htmlspecialchars($user['mobileno']); ?>"
                                           required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email"
                                           name="email"
                                           class="form-control"
                                           value="<?php echo htmlspecialchars($user['email']); ?>"
                                           required>
                                </div>

                                <button type="submit" name="update" class="btn btn-<?php echo $themeColor; ?> w-100">
                                    Update Profile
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
document.getElementById("photoUploadInput").addEventListener("change", function(){

    if(this.files.length){

        const reader = new FileReader();

        reader.onload = function(e){
            document.getElementById("previewImage").src = e.target.result;
        }

        reader.readAsDataURL(this.files[0]);

        // Yahan sirf preview ho raha hai - koi auto-submit nahi.
        // Photo "Update Profile" click karne par hi save hogi.
    }

});
</script>
<?php include 'footer.php'; ?>