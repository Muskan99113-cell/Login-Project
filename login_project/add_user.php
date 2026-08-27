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

// ---- ADD USER ----
if(isset($_POST['save']))
{
    $name          = trim($_POST['name']);
    $mobileno      = trim($_POST['mobileno']);
    $email         = trim($_POST['email']);
    $password      = $_POST['password'];
    $department_id = $_POST['department_id'];
    $designation_id= $_POST['designation_id'];
    $role_id       = $_POST['role_id'];

    $check = $conn->prepare("SELECT * FROM users WHERE email=?");
    $check->execute([$email]);

    if(!filter_var($email, FILTER_VALIDATE_EMAIL))
    {
        $message = "Please enter a valid email address";
    }
    elseif(strlen($password) < 8)
    {
        $message = "Password must be at least 8 characters";
    }
    elseif($check->rowCount() > 0)
    {
        $message = "Email already exists";
    }
    else
    {
        $stmt = $conn->prepare(
            "INSERT INTO users (name, mobileno, email, password, department_id, designation_id, role_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$name, $mobileno, $email, password_hash($password, PASSWORD_DEFAULT), $department_id, $designation_id, $role_id]);
        $message = "User added successfully";
    }
}

// ---- Dropdown options ----
$departments  = $conn->query("SELECT * FROM department")->fetchAll(PDO::FETCH_ASSOC);
$designations = $conn->query("SELECT * FROM designation")->fetchAll(PDO::FETCH_ASSOC);
$roles        = $conn->query("SELECT * FROM role")->fetchAll(PDO::FETCH_ASSOC);

// ---- All users list ----
$stmt = $conn->prepare(
    "SELECT u.*, d.department_name, des.designation_name, r.role_name
     FROM users u
     LEFT JOIN department d ON u.department_id = d.id
     LEFT JOIN designation des ON u.designation_id = des.id
     LEFT JOIN role r ON u.role_id = r.id
     ORDER BY u.id DESC"
);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add User</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
body{ background:#f8f9fa; }
.wrapper{ display:flex; }
.main-content{ flex:1; }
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
                <div class="alert alert-<?php echo str_contains($message, 'success') ? 'success' : 'danger'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <div class="row">

                <!-- Add User Form -->
                <div class="col-md-5">
                    <div class="card shadow-lg border-0 mb-4">
                        <div class="card-body">

                            <h5 class="mb-3">Add New User</h5>

                            <form method="POST">

                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Mobile Number</label>
                                    <input type="text" name="mobileno" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <select name="department_id" class="form-control" required>
                                        <option value="">-- Select Department --</option>
                                        <?php foreach($departments as $dept) { ?>
                                            <option value="<?php echo $dept['id']; ?>">
                                                <?php echo htmlspecialchars($dept['department_name']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Designation</label>
                                    <select name="designation_id" class="form-control" required>
                                        <option value="">-- Select Designation --</option>
                                        <?php foreach($designations as $des) { ?>
                                            <option value="<?php echo $des['id']; ?>">
                                                <?php echo htmlspecialchars($des['designation_name']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Role</label>
                                    <select name="role_id" class="form-control" required>
                                        <option value="">-- Select Role --</option>
                                        <?php foreach($roles as $r) { ?>
                                            <option value="<?php echo $r['id']; ?>">
                                                <?php echo htmlspecialchars($r['role_name']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <button type="submit" name="save" class="btn btn-primary w-100">
                                    Save User
                                </button>

                            </form>

                        </div>
                    </div>
                </div>

                <!-- Users List -->
                <div class="col-md-7">
                    <div class="card shadow-lg border-0">
                        <div class="card-body">

                            <h5 class="mb-3">All Users</h5>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Department</th>
                                            <th>Designation</th>
                                            <th>Role</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        <?php
                                        $i = 1;
                                        foreach($rows as $row)
                                        {
                                            echo "<tr>";
                                            echo "<td>" . $i++ . "</td>";
                                            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['department_name'] ?? '-') . "</td>";
                                            echo "<td>" . htmlspecialchars($row['designation_name'] ?? '-') . "</td>";
                                            echo "<td>" . htmlspecialchars($row['role_name'] ?? '-') . "</td>";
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

</div>

<?php include 'footer.php'; ?>