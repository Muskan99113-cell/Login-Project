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

// ---- Admin only page, always blue ----
$themeColor  = 'primary';
$accentColor = '#1e1a15';
$pageTitle   = 'Admin Dashboard';

$message = "";

// ---- ADD or UPDATE ----
if(isset($_POST['save']))
{
    $designation_name = $_POST['designation_name'];
    $id               = $_POST['id'];

    if($id == "")
    {
        $stmt = $conn->prepare("INSERT INTO designation (designation_name) VALUES (?)");
        $stmt->execute([$designation_name]);
        $message = "Designation added successfully";
    }
    else
    {
        $stmt = $conn->prepare("UPDATE designation SET designation_name=? WHERE id=?");
        $stmt->execute([$designation_name, $id]);
        $message = "Designation updated successfully";
    }
}

// ---- DELETE ----
if(isset($_GET['delete']))
{
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM designation WHERE id=?");
    $stmt->execute([$id]);
    header("Location: designation_management.php");
    exit();
}

// ---- EDIT ----
$edit_data = ["id" => "", "designation_name" => ""];

if(isset($_GET['edit']))
{
    $id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM designation WHERE id=?");
    $stmt->execute([$id]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ---- List ----
$stmt = $conn->prepare("SELECT * FROM designation ORDER BY id DESC");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Designation Management</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>

table, td, th{ cursor:default !important; }
table td, table th{ user-select:none; }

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
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php } ?>

            <div class="row">

                <!-- Add/Edit Form -->
                <div class="col-md-4">
                    <div class="card shadow-lg border-0 mb-4">
                        <div class="card-body">

                            <h5 class="mb-3">
                                <?php echo $edit_data['id'] ? "Edit Designation" : "Add Designation"; ?>
                            </h5>

                            <form method="POST">

                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_data['id']); ?>">

                                <div class="mb-3">
                                    <label class="form-label">Designation Name</label>
                                    <input type="text"
                                           name="designation_name"
                                           class="form-control"
                                           value="<?php echo htmlspecialchars($edit_data['designation_name']); ?>"
                                           required>
                                </div>

                                <button type="submit" name="save" class="btn btn-<?php echo $themeColor; ?> w-100">
                                    <?php echo $edit_data['id'] ? "Update" : "Save"; ?>
                                </button>

                            </form>

                        </div>
                    </div>
                </div>

                <!-- List Table -->
                <div class="col-md-8">
                    <div class="card shadow-lg border-0">
                        <div class="card-body">

                            <h5 class="mb-3">All Designations</h5>

                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Designation Name</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>

                                    <?php
                                    $i = 1;
                                    foreach($rows as $row)
                                    {
                                        echo "<tr>";
                                        echo "<td>" . $i++ . "</td>";
                                        echo "<td>" . htmlspecialchars($row['designation_name']) . "</td>";
                                        echo "<td>";
                                        echo "<a href='designation_management.php?edit=" . $row['id'] . "' class='btn btn-sm btn-warning me-2'>Edit</a>";
                                        echo "<a href='designation_management.php?delete=" . $row['id'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a>";
                                        echo "</td>";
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

    </div>

</div>

<?php include 'footer.php'; ?>