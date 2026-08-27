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

$message = "";

// ---- ADD or UPDATE ----
if(isset($_POST['save']))
{
    $department_name = $_POST['department_name'];
    $id              = $_POST['id'];

    if($id == "")
    {
        $stmt = $conn->prepare("INSERT INTO department (department_name) VALUES (?)");
        $stmt->execute([$department_name]);
        $message = "Department added successfully";
    }
    else
    {
        $stmt = $conn->prepare("UPDATE department SET department_name=? WHERE id=?");
        $stmt->execute([$department_name, $id]);
        $message = "Department updated successfully";
    }
}

// ---- DELETE ----
if(isset($_GET['delete']))
{
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM department WHERE id=?");
    $stmt->execute([$id]);
    header("Location: department_management.php");
    exit();
}

// ---- EDIT ----
$edit_data = ["id" => "", "department_name" => ""];

if(isset($_GET['edit']))
{
    $id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM department WHERE id=?");
    $stmt->execute([$id]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ---- List ----
$stmt = $conn->prepare("SELECT * FROM department ORDER BY id DESC");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Department Management</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>

body{ background:#f8f9fa; }

.wrapper{ display:flex; }
.main-content{ flex:1; }

table, td, th{ cursor:default !important; }
table td, table th{ user-select:none; }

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
                                <?php echo $edit_data['id'] ? "Edit Department" : "Add Department"; ?>
                            </h5>

                            <form method="POST">

                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_data['id']); ?>">

                                <div class="mb-3">
                                    <label class="form-label">Department Name</label>
                                    <input type="text"
                                           name="department_name"
                                           class="form-control"
                                           value="<?php echo htmlspecialchars($edit_data['department_name']); ?>"
                                           required>
                                </div>

                                <button type="submit" name="save" class="btn btn-primary w-100">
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

                            <h5 class="mb-3">All Departments</h5>

                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Department Name</th>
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
                                        echo "<td>" . htmlspecialchars($row['department_name']) . "</td>";
                                        echo "<td>";
                                        echo "<a href='department_management.php?edit=" . $row['id'] . "' class='btn btn-sm btn-warning me-2'>Edit</a>";
                                        echo "<a href='department_management.php?delete=" . $row['id'] . "' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">Delete</a>";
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