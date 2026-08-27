<?php

session_start();
date_default_timezone_set('Asia/Kolkata');

if(!isset($_SESSION['name']))
{
    header("Location: index.php");
    exit();
}

// ---- Sirf User access kar sake, Admin nahi ----
if(isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1)
{
    header("Location: admin_dashboard.php");
    exit();
}

include 'db.php';

$nav_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE name=?");
$nav_stmt->execute([$_SESSION['name']]);
$nav_user = $nav_stmt->fetch(PDO::FETCH_ASSOC);

// ---- Theme variable (page ke badge/button ke liye chahiye) ----
$isAdmin    = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor = $isAdmin ? 'primary' : 'success';

$stmt = $conn->prepare("SELECT * FROM users WHERE name=?");
$stmt->execute([$_SESSION['name']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$message      = "";
$message_type = "info";

$leave_types = ["Sick Leave", "Casual Leave", "Earned Leave", "Unpaid Leave"];

// ---- APPLY LEAVE ----
if(isset($_POST['apply']))
{
    $leave_type = $_POST['leave_type'];
    $from_date  = $_POST['from_date'];
    $to_date    = $_POST['to_date'];
    $reason     = trim($_POST['reason']);

    if(strtotime($to_date) < strtotime($from_date))
    {
        $message      = "To Date cannot be before From Date.";
        $message_type = "danger";
    }
    else
    {
        $from      = new DateTime($from_date);
        $to        = new DateTime($to_date);
        $totalDays = $from->diff($to)->days + 1;

        $stmt = $conn->prepare(
            "INSERT INTO leaves (user_id, leave_type, from_date, to_date, total_days, reason, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Pending')"
        );
        $stmt->execute([$user['id'], $leave_type, $from_date, $to_date, $totalDays, $reason]);

        $message      = "Leave application submitted successfully. Waiting for admin approval.";
        $message_type = "success";
    }
}

// ---- Apni saari leave history ----
$stmt = $conn->prepare("SELECT * FROM leaves WHERE user_id=? ORDER BY id DESC");
$stmt->execute([$user['id']]);
$myLeaves = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Apply Leave</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>

body{ background:#f8f9fa; }

.wrapper{ display:flex; }
.main-content{ flex:1; }

.badge-pending  { background:#ffc107; color:#000; }
.badge-approved { background:#198754; color:#fff; }
.badge-rejected { background:#dc3545; color:#fff; }

</style>

</head>

<body>

<?php include 'header.php'; ?>

<div class="wrapper">

    <?php include 'sidebar.php'; ?>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <div class="container mt-5">

            <div class="row">

                <!-- Apply Leave Form -->
                <div class="col-md-5">
                    <div class="card shadow-lg border-0 mb-4">
                        <div class="card-body">

                            <h5 class="mb-3">Apply for Leave</h5>

                            <?php if(!empty($message)) { ?>
                                <div class="alert alert-<?php echo $message_type; ?>">
                                    <?php echo htmlspecialchars($message); ?>
                                </div>
                            <?php } ?>

                            <form method="POST">

                                <div class="mb-3">
                                    <label class="form-label">Leave Type</label>
                                    <select name="leave_type" class="form-select" required>
                                        <option value="">-- Select Leave Type --</option>
                                        <?php foreach($leave_types as $type) { ?>
                                            <option value="<?php echo $type; ?>"><?php echo $type; ?></option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">From Date</label>
                                    <input type="date" name="from_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">To Date</label>
                                    <input type="date" name="to_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Reason</label>
                                    <textarea name="reason" class="form-control" rows="3" required></textarea>
                                </div>

                                <button type="submit" name="apply" class="btn btn-<?php echo $themeColor; ?> w-100">
                                    Submit Leave Application
                                </button>

                            </form>

                        </div>
                    </div>
                </div>

                <!-- My Leave History -->
                <div class="col-md-7">
                    <div class="card shadow-lg border-0">
                        <div class="card-body">

                            <h5 class="mb-3">My Leave History</h5>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Type</th>
                                            <th>From</th>
                                            <th>To</th>
                                            <th>Days</th>
                                            <th>Status</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        <?php
                                        if(count($myLeaves) > 0)
                                        {
                                            foreach($myLeaves as $leave)
                                            {
                                                $badgeClass = "badge-pending";
                                                if($leave['status'] == 'Approved') $badgeClass = "badge-approved";
                                                if($leave['status'] == 'Rejected') $badgeClass = "badge-rejected";

                                                echo "<tr>";
                                                echo "<td>" . htmlspecialchars($leave['leave_type']) . "</td>";
                                                echo "<td>" . date('d-M-Y', strtotime($leave['from_date'])) . "</td>";
                                                echo "<td>" . date('d-M-Y', strtotime($leave['to_date'])) . "</td>";
                                                echo "<td>" . $leave['total_days'] . "</td>";
                                                echo "<td><span class='badge $badgeClass'>" . htmlspecialchars($leave['status']) . "</span></td>";
                                                echo "<td>" . (!empty($leave['admin_remarks']) ? htmlspecialchars($leave['admin_remarks']) : '-') . "</td>";
                                                echo "</tr>";
                                            }
                                        }
                                        else
                                        {
                                            echo "<tr><td colspan='6' class='text-center text-muted'>No leave applications yet</td></tr>";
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