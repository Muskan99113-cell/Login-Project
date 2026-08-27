<?php

session_start();
date_default_timezone_set('Asia/Kolkata');

if(!isset($_SESSION['name']))
{
    header("Location: index.php");
    exit();
}

// ---- Agar normal User galti se yahan aaya ho, usko user_dashboard pe bhej do ----
if(!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1)
{
    header("Location: user_dashboard.php");
    exit();
}

include 'db.php';

$nav_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE name=?");
$nav_stmt->execute([$_SESSION['name']]);
$nav_user = $nav_stmt->fetch(PDO::FETCH_ASSOC);

// ---- Role based theme (page ke apne colors ke liye still chahiye yahan) ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor  = $isAdmin ? 'primary' : 'success';
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';
$accentDark  = $isAdmin ? '#35291a' : '#8c6a3c';
$pageTitle   = $isAdmin ? 'Admin Dashboard' : 'User Dashboard';

// ---- Summary counts ----
$totalUsers        = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalDepartments  = $conn->query("SELECT COUNT(*) FROM department")->fetchColumn();
$totalDesignations = $conn->query("SELECT COUNT(*) FROM designation")->fetchColumn();

$today = date('Y-m-d');
$todayPresentStmt = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE attendance_date=?");
$todayPresentStmt->execute([$today]);
$todayPresentCount = $todayPresentStmt->fetchColumn();

// ---- Pending Leave Requests count ----
$pendingLeaveStmt = $conn->query("SELECT COUNT(*) FROM leaves WHERE status='Pending'");
$pendingLeaveCount = $pendingLeaveStmt->fetchColumn();

// ---- Last 7 din ka attendance trend (combined, sab users) ----
$trendLabels = [];
$trendData   = [];

for($i = 6; $i >= 0; $i--)
{
    $d = date('Y-m-d', strtotime("-$i days"));
    $trendLabels[] = date('d M', strtotime($d));

    $cntStmt = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE attendance_date=? AND status='Present'");
    $cntStmt->execute([$d]);
    $trendData[] = (int) $cntStmt->fetchColumn();
}

// ---- Pending Leave Requests list (top 5) ----
$pendingListStmt = $conn->prepare(
    "SELECT l.*, u.name AS user_name
     FROM leaves l
     JOIN users u ON l.user_id = u.id
     WHERE l.status = 'Pending'
     ORDER BY l.id DESC
     LIMIT 5"
);
$pendingListStmt->execute();
$pendingLeavesList = $pendingListStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo $pageTitle; ?></title>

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

.stat-card .stat-label{
    font-size:0.85rem;
    opacity:0.9;
    margin-bottom:6px;
}

.stat-card .stat-value{
    font-size:1.9rem;
    font-weight:700;
}

.stat-card .stat-icon{
    position:absolute;
    right:14px;
    top:14px;
    font-size:1.8rem;
    opacity:0.5;
}

.bg-amber{ background:linear-gradient(135deg,#ffc107,#ff9800); color:#3a2a00; }
.bg-amber .stat-icon{ color:#3a2a00; }
.bg-coral{ background:linear-gradient(135deg,#ff6b6b,#e63946); }
.bg-indigo{ background:linear-gradient(135deg,#6f42c1,#4a2a8a); }
.bg-teal{ background:linear-gradient(135deg,#20c997,#138a6e); }
.bg-sky{ background:linear-gradient(135deg,#b08a54,#8c6a3c); }

.widget-card{
    background:#fff;
    border-radius:16px;
    padding:22px;
    border:1px solid #e9ecef;
    height:100%;
}

.widget-card h6{
    font-weight:700;
    margin-bottom:18px;
}

.dash-card{
    background:#fff;
    border-radius:12px;
    padding:25px;
    text-align:center;
    border:1px solid #e9ecef;
    text-decoration:none;
    color:#333;
    display:block;
    transition:0.2s;
}

.dash-card:hover{
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
    transform:translateY(-3px);
    color:<?php echo $accentColor; ?>;
}

.dash-card i{
    font-size:2.2rem;
    color:<?php echo $accentColor; ?>;
    margin-bottom:12px;
    display:block;
}

.badge-pending{ background:#ffc107; color:#000; }
.badge-approved{ background:#198754; }
.badge-rejected{ background:#dc3545; }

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
                <h3>Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?> 🛡️</h3>
                <p class="mb-0"><?php echo date('l, d F Y'); ?></p>
            </div>

            <!-- ===== Colorful Stat Cards ===== -->
            <div class="row g-3 mb-4">

                <div class="col-md-3 col-sm-6">
                    <div class="stat-card bg-teal">
                        <div class="stat-icon"><i class="bi bi-person-badge"></i></div>
                        <div class="stat-label">System Users</div>
                        <div class="stat-value"><?php echo $totalUsers; ?></div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="stat-card bg-amber">
                        <div class="stat-icon"><i class="bi bi-diagram-3"></i></div>
                        <div class="stat-label">Departments</div>
                        <div class="stat-value"><?php echo $totalDepartments; ?></div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="stat-card bg-indigo">
                        <div class="stat-icon"><i class="bi bi-calendar-check-fill"></i></div>
                        <div class="stat-label">Present Today</div>
                        <div class="stat-value"><?php echo $todayPresentCount; ?></div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="stat-card bg-coral">
                        <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                        <div class="stat-label">Pending Leaves</div>
                        <div class="stat-value"><?php echo $pendingLeaveCount; ?></div>
                    </div>
                </div>

            </div>

            <!-- ===== Chart + Pending Leaves Row ===== -->
            <div class="row g-3">

                <div class="col-lg-7">
                    <div class="widget-card">
                        <h6><i class="bi bi-graph-up me-2"></i> Last 7 Days Attendance Trend</h6>
                        <canvas id="trendChart" height="180"></canvas>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="widget-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0"><i class="bi bi-envelope-paper me-2"></i> Pending Leave Requests</h6>
                            <a href="leave_management.php" class="small">View All</a>
                        </div>

                        <?php if(count($pendingLeavesList) > 0) { ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach($pendingLeavesList as $pl) { ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($pl['user_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($pl['leave_type']); ?></small>
                                        </div>
                                        <span class="badge badge-pending">Pending</span>
                                    </li>
                                <?php } ?>
                            </ul>
                        <?php } else { ?>
                            <p class="text-muted text-center mb-0">No pending leave requests 🎉</p>
                        <?php } ?>
                    </div>
                </div>

            </div>

        </div>

    </div>

</div>

<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script>
const ctx = document.getElementById('trendChart').getContext('2d');

const labels = <?php echo json_encode($trendLabels); ?>;
const data   = <?php echo json_encode($trendData); ?>;

new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Present Count',
            data: data,
            borderColor: '<?php echo $accentColor; ?>',
            backgroundColor: '<?php echo $accentColor; ?>33',
            fill: true,
            tension: 0.4,
            pointRadius: 4,
            pointBackgroundColor: '<?php echo $accentColor; ?>'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>