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

// ---- Role based theme ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor  = $isAdmin ? 'primary' : 'success';
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';
$accentDark  = $isAdmin ? '#35291a' : '#8c6a3c';
$pageTitle   = $isAdmin ? 'Admin Dashboard' : 'User Dashboard';

$message      = "";
$message_type = "success";

// ---- UPLOAD HANDLING ----
if(isset($_POST['upload']))
{
    $type   = $_POST['file_type'];
    $source = $_POST['source'] ?? 'upload';
    $title  = $_POST['title'] ?? null;

    if($type == "video" && $source == "link")
    {
        $video_url      = $_POST['video_url'];
        $thumbnail_name = null;

        if(empty($video_url))
        {
            $message      = "Please enter a video link";
            $message_type = "danger";
        }
        else
        {
            if(isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0)
            {
                $thumb = $_FILES['thumbnail'];
                $ext   = strtolower(pathinfo($thumb['name'], PATHINFO_EXTENSION));

                if(in_array($ext, ['png','jpg','jpeg']) && $thumb['size'] <= 2*1024*1024)
                {
                    $thumbnail_name = "thumb_" . time() . "." . $ext;
                    move_uploaded_file($thumb['tmp_name'], "uploads/" . $thumbnail_name);
                }
            }

            $stmt = $conn->prepare(
                "INSERT INTO gallery (file_name, file_type, video_url, thumbnail, title)
                 VALUES ('', 'video', ?, ?, ?)"
            );
            $stmt->execute([$video_url, $thumbnail_name, $title]);

            $message      = "Video link added successfully";
            $message_type = "success";
        }
    }
    elseif(isset($_FILES['file']) && $_FILES['file']['error'] == 0)
    {
        $file      = $_FILES['file'];
        $file_name = $file['name'];
        $file_size = $file['size'];
        $file_tmp  = $file['tmp_name'];
        $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if($type == "image")
        {
            $allowed  = ['png', 'jpg', 'jpeg'];
            $max_size = 2 * 1024 * 1024;

            if(!in_array($ext, $allowed))
            {
                $message      = "Only PNG and JPG images are allowed";
                $message_type = "danger";
            }
            elseif($file_size > $max_size)
            {
                $message      = "Image size must be less than 2MB";
                $message_type = "danger";
            }
        }
        else
        {
            $allowed  = ['mp4', 'mov', 'avi', 'webm'];
            $max_size = 50 * 1024 * 1024;

            if(!in_array($ext, $allowed))
            {
                $message      = "Only MP4, MOV, AVI, WEBM videos are allowed";
                $message_type = "danger";
            }
            elseif($file_size > $max_size)
            {
                $message      = "Video size must be less than 50MB";
                $message_type = "danger";
            }
        }

        if(empty($message))
        {
            $new_name    = time() . "_" . $file_name;
            $destination = "uploads/" . $new_name;

            if(move_uploaded_file($file_tmp, $destination))
            {
                $stmt = $conn->prepare("INSERT INTO gallery (file_name, file_type, title) VALUES (?, ?, ?)");
                $stmt->execute([$new_name, $type, $title]);

                $message      = ucfirst($type) . " uploaded successfully";
                $message_type = "success";
            }
            else
            {
                $message      = "Something went wrong while uploading";
                $message_type = "danger";
            }
        }
    }
    else
    {
        $message      = "Please select a file to upload";
        $message_type = "danger";
    }
}

// ---- DELETE ----
if(isset($_GET['delete']))
{
    $id = $_GET['delete'];

    $stmt = $conn->prepare("SELECT * FROM gallery WHERE id=?");
    $stmt->execute([$id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);

    if($file)
    {
        $path = "uploads/" . $file['file_name'];
        if(file_exists($path)) unlink($path);

        $stmt = $conn->prepare("DELETE FROM gallery WHERE id=?");
        $stmt->execute([$id]);
    }

    header("Location: gallery.php");
    exit();
}

$photos = $conn->query("SELECT * FROM gallery WHERE file_type='image' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$videos = $conn->query("SELECT * FROM gallery WHERE file_type='video' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Gallery</title>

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

.drop-zone{
    border:2px dashed <?php echo $accentColor; ?>;
    border-radius:12px;
    padding:30px 15px;
    text-align:center;
    background:<?php echo $isAdmin ? '#f0f6ff' : '#f0fff4'; ?>;
    cursor:pointer;
    transition:0.2s;
}

.drop-zone.dragover{
    background:<?php echo $isAdmin ? '#dbeaff' : '#d4edda'; ?>;
    border-color:<?php echo $accentDark; ?>;
}

.drop-zone i{
    font-size:2.2rem;
    color:<?php echo $accentColor; ?>;
}

.preview-box{
    margin-top:15px;
    text-align:center;
}

.preview-box img,
.preview-box video{
    max-width:100%;
    max-height:220px;
    border-radius:10px;
    display:none;
}

.gallery-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(150px, 1fr));
    gap:15px;
}

.gallery-item{
    position:relative;
    border-radius:10px;
    overflow:hidden;
    background:#fff;
    box-shadow:0 1px 4px rgba(0,0,0,0.1);
}

.gallery-item img,
.gallery-item video{
    width:100%;
    height:130px;
    object-fit:cover;
    display:block;
    cursor:pointer;
    transition:0.2s;
}

.gallery-item img:hover,
.gallery-item video:hover{ opacity:0.85; }

.gallery-item .delete-btn{
    position:absolute;
    top:6px;
    right:6px;
    background:rgba(220,53,69,0.9);
    color:#fff;
    border:none;
    border-radius:50%;
    width:26px;
    height:26px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:0.8rem;
    text-decoration:none;
}

.play-overlay{
    position:absolute;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    font-size:2.5rem;
    color:rgba(255,255,255,0.9);
    pointer-events:none;
}

.video-title{
    padding:6px 10px;
    font-size:0.85rem;
    font-weight:500;
    color:#333;
    background:#fff;
}

.edit-btn{
    position:absolute;
    top:6px;
    right:38px;
    background:rgba(<?php echo $isAdmin ? '13,110,253' : '25,135,84'; ?>,0.9);
    color:#fff;
    border:none;
    border-radius:50%;
    width:26px;
    height:26px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:0.8rem;
    text-decoration:none;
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

            <?php if(!empty($message)) { ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <ul class="nav nav-tabs mb-4" id="galleryTabs">
                <li class="nav-item">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#photosTab">
                        <i class="bi bi-image me-1"></i> Photos
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#videosTab">
                        <i class="bi bi-camera-video me-1"></i> Videos
                    </button>
                </li>
            </ul>

            <div class="tab-content">

                <!-- ===== PHOTOS TAB ===== -->
                <div class="tab-pane fade show active" id="photosTab">
                    <div class="row">

                        <div class="col-md-4">
                            <div class="card shadow-lg border-0">
                                <div class="card-body">

                                    <h5 class="mb-3">Upload Photo</h5>

                                    <form method="POST" enctype="multipart/form-data" id="photoForm">

                                        <input type="hidden" name="file_type" value="image">

                                        <div class="drop-zone" id="photoDropZone">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                            <p class="mb-0 mt-2">Drag & drop image here, or click to browse</p>
                                            <p class="text-muted small">PNG or JPG only, max 2MB</p>
                                        </div>

                                        <input type="file" name="file" id="photoInput" accept=".png,.jpg,.jpeg" hidden>

                                        <div class="preview-box">
                                            <img id="photoPreview" src="" alt="preview">
                                        </div>

                                        <div id="photoMessage" class="mt-2 small"></div>

                                        <button type="submit" name="upload" class="btn btn-<?php echo $themeColor; ?> w-100 mt-3">
                                            Upload Photo
                                        </button>

                                    </form>

                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <h5 class="mb-3">Uploaded Photos</h5>
                            <div class="gallery-grid">
                                <?php foreach($photos as $photo) { ?>
                                    <div class="gallery-item">
                                        <img src="uploads/<?php echo htmlspecialchars($photo['file_name']); ?>"
                                             data-bs-toggle="modal"
                                             data-bs-target="#imageModal"
                                             onclick="showImage(this.src)">
                                        <a href="gallery.php?delete=<?php echo $photo['id']; ?>"
                                           class="delete-btn"
                                           onclick="return confirm('Delete this photo?')">
                                            <i class="bi bi-x"></i>
                                        </a>
                                    </div>
                                <?php } ?>
                                <?php if(count($photos) == 0) { ?>
                                    <p class="text-muted">No photos uploaded yet</p>
                                <?php } ?>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- ===== VIDEOS TAB ===== -->
                <div class="tab-pane fade" id="videosTab">
                    <div class="row">

                        <div class="col-md-4">
                            <div class="card shadow-lg border-0">
                                <div class="card-body">

                                    <ul class="nav nav-pills mb-3" id="videoSourceTabs">
                                        <li class="nav-item">
                                            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#uploadVideoPane">
                                                Upload File
                                            </button>
                                        </li>
                                        <li class="nav-item">
                                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#linkVideoPane">
                                                Add Link
                                            </button>
                                        </li>
                                    </ul>

                                    <div class="tab-content">

                                        <div class="tab-pane fade show active" id="uploadVideoPane">
                                            <form method="POST" enctype="multipart/form-data" id="videoForm">
                                                <input type="hidden" name="file_type" value="video">
                                                <input type="hidden" name="source" value="upload">
                                                <div class="mb-2">
                                                    <input type="text" name="title" class="form-control" placeholder="Video title (optional)">
                                                </div>
                                                <div class="drop-zone" id="videoDropZone">
                                                    <i class="bi bi-cloud-arrow-up"></i>
                                                    <p class="mb-0 mt-2">Drag & drop video here, or click to browse</p>
                                                    <p class="text-muted small">MP4, MOV, AVI, WEBM — max 50MB</p>
                                                </div>
                                                <input type="file" name="file" id="videoInput" accept=".mp4,.mov,.avi,.webm" hidden>
                                                <div class="preview-box">
                                                    <video id="videoPreview" controls></video>
                                                </div>
                                                <div id="videoMessage" class="mt-2 small"></div>
                                                <button type="submit" name="upload" class="btn btn-<?php echo $themeColor; ?> w-100 mt-3">
                                                    Upload Video
                                                </button>
                                            </form>
                                        </div>

                                        <div class="tab-pane fade" id="linkVideoPane">
                                            <form method="POST" enctype="multipart/form-data">
                                                <input type="hidden" name="file_type" value="video">
                                                <input type="hidden" name="source" value="link">
                                                <div class="mb-2">
                                                    <label class="form-label">Video Title</label>
                                                    <input type="text" name="title" class="form-control" placeholder="e.g. Company Intro">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label">Video Link (YouTube/Vimeo/etc.)</label>
                                                    <input type="url" name="video_url" class="form-control" placeholder="https://...">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label">Thumbnail Image</label>
                                                    <input type="file" name="thumbnail" class="form-control" accept=".png,.jpg,.jpeg">
                                                    <small class="text-muted">PNG/JPG, max 2MB</small>
                                                </div>
                                                <button type="submit" name="upload" class="btn btn-<?php echo $themeColor; ?> w-100 mt-2">
                                                    Add Video Link
                                                </button>
                                            </form>
                                        </div>

                                    </div>

                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <h5 class="mb-3">Uploaded Videos</h5>
                            <div class="gallery-grid">
                                <?php foreach($videos as $video) { ?>
                                    <div class="gallery-item">
                                        <?php if(!empty($video['video_url'])) { ?>
                                            <img src="<?php echo !empty($video['thumbnail']) ? 'uploads/'.htmlspecialchars($video['thumbnail']) : 'data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22130%22><rect width=%22200%22 height=%22130%22 fill=%22%23f1e9d8%22/><text x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%23b08a54%22 font-family=%22sans-serif%22 font-size=%2214%22>Video</text></svg>'; ?>"
                                                 onclick="showLinkVideo('<?php echo htmlspecialchars($video['video_url']); ?>')"
                                                 data-bs-toggle="modal"
                                                 data-bs-target="#linkVideoModal">
                                            <div class="play-overlay"><i class="bi bi-play-circle-fill"></i></div>
                                        <?php } else { ?>
                                            <video onclick="showVideo('uploads/<?php echo htmlspecialchars($video['file_name']); ?>')"
                                                   data-bs-toggle="modal"
                                                   data-bs-target="#videoModal">
                                                <source src="uploads/<?php echo htmlspecialchars($video['file_name']); ?>">
                                            </video>
                                        <?php } ?>
                                        <?php if(!empty($video['title'])) { ?>
                                            <div class="video-title"><?php echo htmlspecialchars($video['title']); ?></div>
                                        <?php } ?>
                                        <a href="gallery_edit_video.php?id=<?php echo $video['id']; ?>" class="edit-btn">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="gallery.php?delete=<?php echo $video['id']; ?>"
                                           class="delete-btn"
                                           onclick="return confirm('Delete this video?')">
                                            <i class="bi bi-x"></i>
                                        </a>
                                    </div>
                                <?php } ?>
                                <?php if(count($videos) == 0) { ?>
                                    <p class="text-muted">No videos uploaded yet</p>
                                <?php } ?>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

        </div>

    </div>

</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 bg-transparent">
            <div class="modal-header border-0">
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" class="img-fluid rounded shadow" style="max-height:80vh;">
            </div>
        </div>
    </div>
</div>

<!-- Video Modal -->
<div class="modal fade" id="videoModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 bg-dark">
            <div class="modal-header border-0">
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <video id="modalVideo" controls class="img-fluid rounded" style="max-height:80vh;"></video>
            </div>
        </div>
    </div>
</div>

<!-- Link Video Modal -->
<div class="modal fade" id="linkVideoModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 bg-dark">
            <div class="modal-header border-0">
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <iframe id="linkVideoFrame" src="" style="width:100%;height:450px;border:0;" allowfullscreen></iframe>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

function setupDropZone(zoneId, inputId)
{
    const dropZone  = document.getElementById(zoneId);
    const fileInput = document.getElementById(inputId);

    dropZone.addEventListener('click', function(){ fileInput.click(); });

    dropZone.addEventListener('dragover', function(e){
        e.preventDefault();
        dropZone.classList.add('dragover');
    });

    dropZone.addEventListener('dragleave', function(){
        dropZone.classList.remove('dragover');
    });

    dropZone.addEventListener('drop', function(e){
        e.preventDefault();
        dropZone.classList.remove('dragover');
        if(e.dataTransfer.files.length > 0)
        {
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });
}

setupDropZone('photoDropZone', 'photoInput');
setupDropZone('videoDropZone', 'videoInput');

document.getElementById("photoInput").addEventListener("change", function(){
    const file    = this.files[0];
    const msg     = document.getElementById("photoMessage");
    const preview = document.getElementById("photoPreview");

    msg.innerHTML      = "";
    preview.style.display = "none";
    if(!file) return;

    const ext     = file.name.split('.').pop().toLowerCase();
    const allowed = ["png","jpg","jpeg"];

    if(!allowed.includes(ext))
    {
        msg.innerHTML = "<span class='text-danger'>Only PNG and JPG allowed.</span>";
        this.value    = "";
        return;
    }

    if(file.size > 2 * 1024 * 1024)
    {
        msg.innerHTML = "<span class='text-danger'>Image size must be less than 2MB.</span>";
        this.value    = "";
        return;
    }

    msg.innerHTML         = "<span class='text-success'>Image selected successfully.</span>";
    preview.src           = URL.createObjectURL(file);
    preview.style.display = "block";
});

document.getElementById("videoInput").addEventListener("change", function(){
    const file    = this.files[0];
    const msg     = document.getElementById("videoMessage");
    const preview = document.getElementById("videoPreview");

    msg.innerHTML         = "";
    preview.style.display = "none";
    if(!file) return;

    const ext     = file.name.split('.').pop().toLowerCase();
    const allowed = ["mp4","mov","avi","webm"];

    if(!allowed.includes(ext))
    {
        msg.innerHTML = "<span class='text-danger'>Only MP4, MOV, AVI & WEBM allowed.</span>";
        this.value    = "";
        return;
    }

    if(file.size > 50 * 1024 * 1024)
    {
        msg.innerHTML = "<span class='text-danger'>Video size must be less than 50MB.</span>";
        this.value    = "";
        return;
    }

    msg.innerHTML         = "<span class='text-success'>Video selected successfully.</span>";
    preview.src           = URL.createObjectURL(file);
    preview.style.display = "block";
});

function showImage(src)
{
    document.getElementById("modalImage").src = src;
}

function showVideo(src)
{
    const modalVideo = document.getElementById("modalVideo");
    modalVideo.src   = src;
    modalVideo.play();
}

document.getElementById('videoModal').addEventListener('hidden.bs.modal', function(){
    const modalVideo  = document.getElementById("modalVideo");
    modalVideo.pause();
    modalVideo.src    = "";
});

function showLinkVideo(url)
{
    document.getElementById("linkVideoFrame").src = url;
}

document.getElementById('linkVideoModal').addEventListener('hidden.bs.modal', function(){
    document.getElementById("linkVideoFrame").src = "";
});

</script>

</body>
</html>