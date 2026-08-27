<?php

session_start();

if(!isset($_SESSION['name']))
{
    header("Location: index.php");
    exit();
}

// ---- Sirf Admin edit kar sake ----
if(!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1)
{
    header("Location: user_dashboard.php");
    exit();
}

include 'db.php';

$nav_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE name=?");
$nav_stmt->execute([$_SESSION['name']]);
$nav_user = $nav_stmt->fetch(PDO::FETCH_ASSOC);

$id = $_GET['id'] ?? null;

if(!$id)
{
    header("Location: gallery.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM gallery WHERE id=?");
$stmt->execute([$id]);
$video = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$video)
{
    header("Location: gallery.php");
    exit();
}

$message = "";

// ---- UPDATE ----
if(isset($_POST['update']))
{
    $title = $_POST['title'];

    if(!empty($video['video_url']))
    {
        $video_url      = $_POST['video_url'];
        $thumbnail_name = $video['thumbnail'];

        if(isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0)
        {
            $thumb = $_FILES['thumbnail'];
            $ext   = strtolower(pathinfo($thumb['name'], PATHINFO_EXTENSION));

            if(in_array($ext, ['png','jpg','jpeg']) && $thumb['size'] <= 2*1024*1024)
            {
                if(!empty($video['thumbnail']) && file_exists("uploads/" . $video['thumbnail']))
                {
                    unlink("uploads/" . $video['thumbnail']);
                }

                $thumbnail_name = "thumb_" . time() . "." . $ext;
                move_uploaded_file($thumb['tmp_name'], "uploads/" . $thumbnail_name);
            }
        }

        $stmt = $conn->prepare("UPDATE gallery SET title=?, video_url=?, thumbnail=? WHERE id=?");
        $stmt->execute([$title, $video_url, $thumbnail_name, $id]);
    }
    else
    {
        $stmt = $conn->prepare("UPDATE gallery SET title=? WHERE id=?");
        $stmt->execute([$title, $id]);
    }

    $message = "Video updated successfully";

    $stmt = $conn->prepare("SELECT * FROM gallery WHERE id=?");
    $stmt->execute([$id]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Video</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
body{ background:#f8f9fa; }
.card{ border-radius:15px; }
</style>

</head>

<body>

<?php include 'header.php'; ?>

<div class="container mt-5">

    <div class="row justify-content-center">

        <div class="col-md-6">

            <div class="card shadow-lg border-0">
                <div class="card-body">

                    <h4 class="mb-4">Edit Video</h4>

                    <a href="gallery.php" class="btn btn-light mb-3">
                        <i class="bi bi-arrow-left"></i> Back to Gallery
                    </a>

                    <?php if(!empty($message)) { ?>
                        <div class="alert alert-success">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php } ?>

                    <?php if(!empty($video['video_url'])) { ?>
                        <div class="text-center mb-3">
                            <?php if(!empty($video['thumbnail'])) { ?>
                                <img src="uploads/<?php echo htmlspecialchars($video['thumbnail']); ?>"
                                     style="max-width:100%;border-radius:10px;">
                            <?php } else { ?>
                                <div style="max-width:100%;height:180px;border-radius:10px;background:var(--sand);display:flex;align-items:center;justify-content:center;color:var(--muted);">
                                    <i class="bi bi-image me-2"></i> No thumbnail
                                </div>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <div class="text-center mb-3">
                            <video controls style="max-width:100%;border-radius:10px;">
                                <source src="uploads/<?php echo htmlspecialchars($video['file_name']); ?>">
                            </video>
                        </div>
                    <?php } ?>

                    <form method="POST" enctype="multipart/form-data">

                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-control"
                                   value="<?php echo htmlspecialchars($video['title'] ?? ''); ?>">
                        </div>

                        <?php if(!empty($video['video_url'])) { ?>
                            <div class="mb-3">
                                <label class="form-label">Video Link</label>
                                <input type="url" name="video_url" class="form-control"
                                       value="<?php echo htmlspecialchars($video['video_url']); ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Change Thumbnail (optional)</label>
                                <input type="file" name="thumbnail" class="form-control" accept=".png,.jpg,.jpeg">
                            </div>
                        <?php } ?>

                        <button type="submit" name="update" class="btn btn-primary w-100">
                            Update Video
                        </button>

                    </form>

                </div>
            </div>

        </div>

    </div>

</div>

<?php include 'footer.php'; ?>