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

$stmt = $conn->prepare("SELECT * FROM users WHERE name=?");
$stmt->execute([$_SESSION['name']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$isAdmin = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;

// ---- Date filter (default: current month) ----
$from_date = isset($_GET['from_date']) && $_GET['from_date'] !== ""
    ? $_GET['from_date']
    : date('Y-m-01');

$to_date = isset($_GET['to_date']) && $_GET['to_date'] !== ""
    ? $_GET['to_date']
    : date('Y-m-d');

// ---- Admin: full company report, optionally filtered by employee.
// ---- Regular user: only ever sees their own attendance. ----
$filterUserId = $isAdmin ? ($_GET['user_id'] ?? '') : $user['id'];

if($isAdmin)
{
    $employees = $conn->query("SELECT id, name FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

    if($filterUserId !== '')
    {
        $stmt = $conn->prepare(
            "SELECT a.*, u.name AS employee_name FROM attendance a
             JOIN users u ON u.id = a.user_id
             WHERE a.user_id = ? AND a.attendance_date BETWEEN ? AND ?
             ORDER BY a.attendance_date DESC"
        );
        $stmt->execute([$filterUserId, $from_date, $to_date]);
    }
    else
    {
        $stmt = $conn->prepare(
            "SELECT a.*, u.name AS employee_name FROM attendance a
             JOIN users u ON u.id = a.user_id
             WHERE a.attendance_date BETWEEN ? AND ?
             ORDER BY a.attendance_date DESC"
        );
        $stmt->execute([$from_date, $to_date]);
    }
}
else
{
    $stmt = $conn->prepare(
        "SELECT a.*, u.name AS employee_name FROM attendance a
         JOIN users u ON u.id = a.user_id
         WHERE a.user_id = ? AND a.attendance_date BETWEEN ? AND ?
         ORDER BY a.attendance_date DESC"
    );
    $stmt->execute([$filterUserId, $from_date, $to_date]);
}

$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- Total working minutes calculate karo summary ke liye ----
$totalMinutes = 0;
$totalDaysPresent = 0;

foreach($records as $rec)
{
    if(!empty($rec['working_hours']))
    {
        $totalDaysPresent++;

        // "Xh Ym" format se minutes nikalna
        if(preg_match('/(\d+)h\s*(\d+)m/', $rec['working_hours'], $matches))
        {
            $totalMinutes += ($matches[1] * 60) + $matches[2];
        }
    }
}

$totalHoursDisplay = floor($totalMinutes / 60) . "h " . ($totalMinutes % 60) . "m";

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Attendance Report</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

</head>

<body>
    <?php include 'header.php'; ?>



<div class="wrapper">
    <?php include 'sidebar.php'; ?>

    

    <div class="main-content">

        <div class="container mt-5">

            <div class="card shadow-lg border-0">
                <div class="card-body">

                    <div class="page-heading">
                        <i class="bi bi-bar-chart-line"></i>
                        <h4 class="mb-0"><?php echo $isAdmin ? 'Attendance Report — All Employees' : 'My Attendance Report'; ?></h4>
                    </div>

                    <!-- ===== Filters ===== -->
                    <form method="GET" class="row g-3 mb-4">

                        <?php if($isAdmin) { ?>
                        <div class="col-md-3">
                            <label class="form-label">Employee</label>
                            <select name="user_id" class="form-select">
                                <option value="">All Employees</option>
                                <?php foreach($employees as $emp) { ?>
                                    <option value="<?php echo $emp['id']; ?>" <?php echo ((string)$filterUserId === (string)$emp['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($emp['name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <?php } ?>

                        <div class="col-md-3">
                            <label class="form-label">From Date</label>
                            <input type="date" name="from_date" class="form-control" value="<?php echo htmlspecialchars($from_date); ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">To Date</label>
                            <input type="date" name="to_date" class="form-control" value="<?php echo htmlspecialchars($to_date); ?>">
                        </div>

                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel me-1"></i> Filter
                            </button>
                        </div>

                    </form>

                    <!-- ===== Summary Cards ===== -->
                    <div class="row mb-4">

                        <div class="col-md-4 mb-3">
                            <div class="summary-card">
                                <h3><?php echo $totalDaysPresent; ?></h3>
                                <small class="text-muted">Days Present</small>
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <div class="summary-card">
                                <h3><?php echo count($records); ?></h3>
                                <small class="text-muted">Total Records</small>
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <div class="summary-card">
                                <h3><?php echo $totalHoursDisplay; ?></h3>
                                <small class="text-muted">Total Working Hours</small>
                            </div>
                        </div>

                    </div>

                    <!-- ===== Records Table ===== -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <?php if($isAdmin) { ?><th>Employee</th><?php } ?>
                                    <th>Date</th>
                                    <th>In Time</th>
                                    <th>Out Time</th>
                                    <th>Working Hours</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>

                                <?php

                                if(count($records) > 0)
                                {
                                    $i = 1;

                                    foreach($records as $rec)
                                    {
                                        echo "<tr>";
                                        echo "<td>" . $i++ . "</td>";
                                        if($isAdmin) { echo "<td>" . htmlspecialchars($rec['employee_name']) . "</td>"; }
                                        echo "<td>" . date('d-M-Y', strtotime($rec['attendance_date'])) . "</td>";
                                        echo "<td>" . (!empty($rec['in_time']) ? date('h:i A', strtotime($rec['in_time'])) : '-') . "</td>";
                                        echo "<td>" . (!empty($rec['out_time']) ? date('h:i A', strtotime($rec['out_time'])) : '-') . "</td>";
                                        echo "<td>" . htmlspecialchars($rec['working_hours'] ?? '-') . "</td>";

                                        if(!empty($rec['out_time']))
                                        {
                                            echo "<td><span class='badge badge-present'>Completed</span></td>";
                                        }
                                        elseif(!empty($rec['in_time']))
                                        {
                                            echo "<td><span class='badge bg-warning text-dark'>In Progress</span></td>";
                                        }
                                        else
                                        {
                                            echo "<td><span class='badge badge-absent'>Absent</span></td>";
                                        }

                                        echo "</tr>";
                                    }
                                }
                                else
                                {
                                    echo "<tr><td colspan='" . ($isAdmin ? 7 : 6) . "' class='text-center text-muted'>No attendance records found for this period</td></tr>";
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


<?php include 'footer.php'; ?>
