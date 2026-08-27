<?php

session_start();
date_default_timezone_set('Asia/Kolkata');

if(!isset($_SESSION['name']))
{
    header("Location: index.php");
    exit();
}

// ---- Agar Admin galti se yahan aaya ho, usko admin_dashboard pe bhej do ----
if(isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1)
{
    header("Location: admin_dashboard.php");
    exit();
}

include 'db.php';

$nav_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE name=?");
$nav_stmt->execute([$_SESSION['name']]);
$nav_user = $nav_stmt->fetch(PDO::FETCH_ASSOC);

// ---- Theme variables (page ke widgets ke liye chahiye) ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';
$accentDark  = $isAdmin ? '#35291a' : '#8c6a3c';

$stmt = $conn->prepare("SELECT * FROM users WHERE name=?");
$stmt->execute([$_SESSION['name']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// ---- Aaj ki attendance status dikhane ke liye ----
$today = date('Y-m-d');
$attStmt = $conn->prepare("SELECT * FROM attendance WHERE user_id=? AND attendance_date=?");
$attStmt->execute([$user['id'], $today]);
$todayAttendance = $attStmt->fetch(PDO::FETCH_ASSOC);

// ---- Current month range ----
$currentMonth   = (int) date('n');
$currentYear    = (int) date('Y');
$daysInMonth    = (int) date('t');
$monthStart     = date('Y-m-01');
$monthEnd       = date('Y-m-t');

$monthAttStmt = $conn->prepare(
    "SELECT * FROM attendance WHERE user_id=? AND attendance_date BETWEEN ? AND ?"
);
$monthAttStmt->execute([$user['id'], $monthStart, $monthEnd]);
$monthAttRows = $monthAttStmt->fetchAll(PDO::FETCH_ASSOC);

$attByDate = [];
foreach($monthAttRows as $r)
{
    $attByDate[$r['attendance_date']] = $r;
}

$presentCount = 0;
$absentCount  = 0;

foreach($attByDate as $r)
{
    if($r['status'] == 'Present') { $presentCount++; }
    elseif($r['status'] == 'Absent') { $absentCount++; }
}

$chartLabels = [];
$chartData   = [];

for($d = 1; $d <= $daysInMonth; $d++)
{
    $dateStr = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $d);
    $chartLabels[] = $d;

    if(isset($attByDate[$dateStr]))
    {
        $chartData[] = ($attByDate[$dateStr]['status'] == 'Present') ? 1 : 0;
    }
    else
    {
        $chartData[] = null;
    }
}

$firstWeekday = (int) date('w', strtotime($monthStart));

$leavePendingCount  = 0;
$leaveApprovedCount = 0;
$leaveRejectedCount = 0;

$leaveStmt = $conn->prepare("SELECT status, COUNT(*) as cnt FROM leaves WHERE user_id=? GROUP BY status");
$leaveStmt->execute([$user['id']]);
$leaveRows = $leaveStmt->fetchAll(PDO::FETCH_ASSOC);

foreach($leaveRows as $lr)
{
    if($lr['status'] == 'Pending')  { $leavePendingCount  = (int) $lr['cnt']; }
    if($lr['status'] == 'Approved') { $leaveApprovedCount = (int) $lr['cnt']; }
    if($lr['status'] == 'Rejected') { $leaveRejectedCount = (int) $lr['cnt']; }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>User Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>

body{ background:#f8f9fa; }

.wrapper{ display:flex; }
.main-content{ flex:1; }

.welcome-card{
    background:linear-gradient(135deg, <?php echo $accentColor; ?>, <?php echo $accentDark; ?>);
    color:#fff;
    border-radius:16px;
    padding:30px;
}

.stat-card{
    border-radius:16px;
    padding:20px;
    color:#fff;
    position:relative;
    overflow:hidden;
    min-height:110px;
}

.stat-card .stat-label{ font-size:0.85rem; opacity:0.9; margin-bottom:6px; }
.stat-card .stat-value{ font-size:1.9rem; font-weight:700; }
.stat-card .stat-icon{ position:absolute; right:14px; top:14px; font-size:1.8rem; opacity:0.5; }

.bg-amber{ background:linear-gradient(135deg,#ffc107,#ff9800); color:#3a2a00; }
.bg-amber .stat-icon{ color:#3a2a00; }
.bg-coral{ background:linear-gradient(135deg,#ff6b6b,#e63946); }
.bg-indigo{ background:linear-gradient(135deg,#6f42c1,#4a2a8a); }
.bg-teal{ background:linear-gradient(135deg,#20c997,#138a6e); }

.widget-card{
    background:#fff;
    border-radius:16px;
    padding:22px;
    border:1px solid #e9ecef;
    height:100%;
}

.widget-card h6{ font-weight:700; margin-bottom:18px; }

.mini-cal{ width:100%; border-collapse:separate; border-spacing:4px; }
.mini-cal th{ font-size:0.72rem; color:#adb5bd; font-weight:600; text-align:center; padding-bottom:4px; }
.mini-cal td{ text-align:center; font-size:0.8rem; border-radius:8px; height:32px; vertical-align:middle; color:#555; }

.cal-present{ background:<?php echo $accentColor; ?>; color:#fff; font-weight:600; }
.cal-absent{ background:#f8d7da; color:#dc3545; font-weight:600; }
.cal-today{ border:2px solid <?php echo $accentColor; ?>; font-weight:700; }
.cal-empty{ background:transparent; }

.legend-dot{ width:10px; height:10px; border-radius:50%; display:inline-block; margin-right:6px; }

</style>

</head>

<body>

<?php include 'header.php'; ?>

<div class="wrapper">

    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <div class="container mt-5">

            <!-- ===== Welcome Banner ===== -->
            <div class="welcome-card mb-4">
                <h3>Welcome, <?php echo htmlspecialchars($user['name']); ?> 👋</h3>
                <p class="mb-0"><?php echo date('l, d F Y'); ?></p>
            </div>

            <!-- ===== Today's Attendance Status ===== -->
            <div class="alert <?php echo $todayAttendance ? 'alert-success' : 'alert-warning'; ?> mb-4">
                <?php if($todayAttendance && !empty($todayAttendance['out_time'])) { ?>
                    <i class="bi bi-check-circle me-2"></i>
                    Today's Attendance is completed. In: <?php echo date('h:i A', strtotime($todayAttendance['in_time'])); ?>,
                    Out: <?php echo date('h:i A', strtotime($todayAttendance['out_time'])); ?>,
                    Working Hours: <strong><?php echo htmlspecialchars($todayAttendance['working_hours']); ?></strong>
                <?php } elseif($todayAttendance && empty($todayAttendance['out_time'])) { ?>
                    <i class="bi bi-clock me-2"></i>
                    You are checked in Today (In Time: <?php echo date('h:i A', strtotime($todayAttendance['in_time'])); ?>). Out Time mark karna na bhulein.
                <?php } else { ?>
                    <i class="bi bi-exclamation-circle me-2"></i>
                    You haven't marked Attendance yet!
                <?php } ?>
            </div>

            <!-- ===== Colorful Stat Cards ===== -->
            <div class="row g-3 mb-4">

                <div class="col-md-3 col-sm-6">
                    <div class="stat-card bg-teal">
                        <div class="stat-icon"><i class="bi bi-calendar-check-fill"></i></div>
                        <div class="stat-label">Present This Month</div>
                        <div class="stat-value"><?php echo $presentCount; ?></div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="stat-card bg-coral">
                        <div class="stat-icon"><i class="bi bi-calendar-x-fill"></i></div>
                        <div class="stat-label">Absent This Month</div>
                        <div class="stat-value"><?php echo $absentCount; ?></div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="stat-card bg-amber">
                        <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                        <div class="stat-label">Pending Leaves</div>
                        <div class="stat-value"><?php echo $leavePendingCount; ?></div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="stat-card bg-indigo">
                        <div class="stat-icon"><i class="bi bi-envelope-check-fill"></i></div>
                        <div class="stat-label">Approved Leaves</div>
                        <div class="stat-value"><?php echo $leaveApprovedCount; ?></div>
                    </div>
                </div>

            </div>

            <!-- ===== Chart + Calendar Row ===== -->
            <div class="row g-3">

                <div class="col-lg-7">
                    <div class="widget-card">
                        <h6><i class="bi bi-bar-chart-line me-2"></i> Monthly Attendance — <?php echo date('F Y'); ?></h6>
                        <canvas id="attendanceChart" height="180"></canvas>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="widget-card">
                        <h6><i class="bi bi-calendar3 me-2"></i> <?php echo date('F Y'); ?></h6>

                        <table class="mini-cal">
                            <thead>
                                <tr>
                                    <th>Su</th><th>Mo</th><th>Tu</th><th>We</th><th>Th</th><th>Fr</th><th>Sa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $dayCounter = 1;
                                $cellsPrinted = 0;

                                echo "<tr>";

                                for($e = 0; $e < $firstWeekday; $e++)
                                {
                                    echo "<td class='cal-empty'></td>";
                                    $cellsPrinted++;
                                }

                                while($dayCounter <= $daysInMonth)
                                {
                                    $dateStr = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $dayCounter);

                                    $cellClass = '';
                                    if($dateStr == $today)
                                    {
                                        $cellClass .= ' cal-today';
                                    }

                                    if(isset($attByDate[$dateStr]))
                                    {
                                        $cellClass .= ($attByDate[$dateStr]['status'] == 'Present') ? ' cal-present' : ' cal-absent';
                                    }

                                    echo "<td class='" . trim($cellClass) . "'>" . $dayCounter . "</td>";

                                    $cellsPrinted++;
                                    $dayCounter++;

                                    if($cellsPrinted % 7 == 0 && $dayCounter <= $daysInMonth)
                                    {
                                        echo "</tr><tr>";
                                    }
                                }

                                while($cellsPrinted % 7 != 0)
                                {
                                    echo "<td class='cal-empty'></td>";
                                    $cellsPrinted++;
                                }

                                echo "</tr>";
                                ?>
                            </tbody>
                        </table>

                        <div class="mt-3 small text-muted">
                            <span class="legend-dot" style="background:<?php echo $accentColor; ?>;"></span> Present
                            <span class="legend-dot ms-3" style="background:#dc3545;"></span> Absent
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('attendanceChart').getContext('2d');

const labels = <?php echo json_encode($chartLabels); ?>;
const data   = <?php echo json_encode($chartData); ?>;

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Attendance',
            data: data,
            backgroundColor: data.map(v => v === 1 ? '<?php echo $accentColor; ?>' : (v === 0 ? '#dc3545' : '#e9ecef')),
            borderRadius: 6,
            barThickness: 10
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const v = context.raw;
                        if(v === 1) return 'Present';
                        if(v === 0) return 'Absent';
                        return 'Not marked';
                    }
                }
            }
        },
        scales: {
            y: { min: 0, max: 1, ticks: { stepSize: 1, callback: function(value) {
                if(value === 1) return 'Present';
                if(value === 0) return 'Absent';
                return '';
            } } },
            x: { title: { display: true, text: 'Day of Month' } }
        }
    }
});
</script>

<?php include 'footer.php'; ?>