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

// ---- Role based setup (page logic ke liye chahiye) ----
$isAdmin = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;

$message = "";

// ---- ADD or UPDATE (Admin only) ----
if($isAdmin && isset($_POST['save']))
{
    $role_name = $_POST['role_name'];
    $id = $_POST['id'];

    if($id == "")
    {
        $stmt = $conn->prepare("INSERT INTO role (role_name) VALUES (?)");
        $stmt->execute([$role_name]);
        $message = "Role added successfully";
    }
    else
    {
        $stmt = $conn->prepare("UPDATE role SET role_name=? WHERE id=?");
        $stmt->execute([$role_name, $id]);
        $message = "Role updated successfully";
    }
}

// ---- DELETE (Admin only) ----
if($isAdmin && isset($_GET['delete']))
{
    $id = $_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM role WHERE id=?");
    $stmt->execute([$id]);

    header("Location: role_management.php");
    exit();
}

// ---- EDIT (Admin only) ----
$edit_data = ["id" => "", "role_name" => ""];

if($isAdmin && isset($_GET['edit']))
{
    $id = $_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM role WHERE id=?");
    $stmt->execute([$id]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ---- Saari list dikhane ke liye ----
$stmt = $conn->prepare("SELECT * FROM role ORDER BY id DESC");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Role Management</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>

body{ background:#f8f9fa; }

.wrapper{ display:flex; }
.main-content{ flex:1; }

table, td, th { cursor: default !important; }
table td, table th { user-select: none; }

</style>

</head>

<body>

<?php include 'header.php'; ?>

<div class="wrapper">

    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <div class="container mt-5">

            <?php if(!$isAdmin) { ?>

                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    This page is for Admin/HR only. You can view the role list below, but adding, editing, or deleting roles is restricted to Admin.
                </div>

            <?php } ?>

            <?php if($isAdmin && !empty($message)) { ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php } ?>

            <div class="row">

                <?php if($isAdmin) { ?>

                <!-- Add/Edit Form (Admin only) -->
                <div class="col-md-4">
                    <div class="card shadow-lg border-0 mb-4">
                        <div class="card-body">

                            <h5 class="mb-3">
                                <?php echo $edit_data['id'] ? "Edit Role" : "Add Role"; ?>
                            </h5>

                            <form method="POST">

                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_data['id']); ?>">

                                <div class="mb-3">
                                    <label class="form-label">Role Name</label>
                                    <input type="text"
                                           name="role_name"
                                           class="form-control"
                                           value="<?php echo htmlspecialchars($edit_data['role_name']); ?>"
                                           required>
                                </div>

                                <button type="submit" name="save" class="btn btn-primary w-100">
                                    <?php echo $edit_data['id'] ? "Update" : "Save"; ?>
                                </button>

                            </form>

                        </div>
                    </div>
                </div>

                <?php } ?>

                <!-- List Table -->
                <div class="<?php echo $isAdmin ? 'col-md-8' : 'col-md-12'; ?>">
                    <div class="card shadow-lg border-0">
                        <div class="card-body">

                            <h5 class="mb-3">All Roles</h5>

                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Role Name</th>
                                        <?php if($isAdmin) { ?>
                                        <th>Action</th>
                                        <?php } ?>
                                    </tr>
                                </thead>
                                <tbody>

                                    <?php

                                    $i = 1;

                                    foreach($rows as $row)
                                    {
                                        echo "<tr>";
                                        echo "<td>" . $i++ . "</td>";
                                        echo "<td>" . htmlspecialchars($row['role_name']) . "</td>";

                                        if($isAdmin)
                                        {
                                            echo "<td>";
                                            echo "<a href='role_management.php?edit=" . $row['id'] . "' class='btn btn-sm btn-warning me-2'>Edit</a>";
                                            echo "<a href='role_management.php?delete=" . $row['id'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a>";
                                            echo "</td>";
                                        }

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