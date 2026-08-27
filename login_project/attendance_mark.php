<?php

session_start();
date_default_timezone_set('Asia/Kolkata');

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

// ---- Role based setup ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor  = $isAdmin ? 'primary' : 'success';
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';

$message = "";
$message_type = "info";
$today = date('Y-m-d');

// Aaj ki attendance (apni - sirf normal user ke liye use hoga)
$attStmt = $conn->prepare("SELECT * FROM attendance WHERE user_id=? AND attendance_date=?");
$attStmt->execute([$user['id'], $today]);
$todayAttendance = $attStmt->fetch(PDO::FETCH_ASSOC);

if(!$isAdmin)
{
    // ---- MARK IN TIME (Today) ----
    if(isset($_POST['mark_in']))
    {
        if($todayAttendance)
        {
            $message = "You have already marked In Time for today.";
            $message_type = "warning";
        }
        else
        {
            $now = date('H:i:s');
            $insStmt = $conn->prepare("INSERT INTO attendance (user_id, attendance_date, in_time, status) VALUES (?, ?, ?, 'Present')");
            $insStmt->execute([$user['id'], $today, $now]);
            $message = "In Time marked successfully at " . date('h:i:s A', strtotime($now));
            $message_type = "success";
            $attStmt->execute([$user['id'], $today]);
            $todayAttendance = $attStmt->fetch(PDO::FETCH_ASSOC);
        }
    }

    // ---- MARK OUT TIME (Today) ----
    if(isset($_POST['mark_out']))
    {
        if(!$todayAttendance || empty($todayAttendance['in_time']))
        {
            $message = "Please mark In Time first.";
            $message_type = "warning";
        }
        elseif(!empty($todayAttendance['out_time']))
        {
            $message = "You have already marked Out Time for today.";
            $message_type = "warning";
        }
        else
        {
            $now = date('H:i:s');
            $inDateTime  = new DateTime($today . ' ' . $todayAttendance['in_time']);
            $outDateTime = new DateTime($today . ' ' . $now);
            $diff = $inDateTime->diff($outDateTime);
            $workingHours = $diff->h . "h " . $diff->i . "m";
            $updStmt = $conn->prepare("UPDATE attendance SET out_time=?, working_hours=? WHERE id=?");
            $updStmt->execute([$now, $workingHours, $todayAttendance['id']]);
            $message = "Out Time marked at " . date('h:i:s A', strtotime($now)) . ". Working Hours: " . $workingHours;
            $message_type = "success";
            $attStmt->execute([$user['id'], $today]);
            $todayAttendance = $attStmt->fetch(PDO::FETCH_ASSOC);
        }
    }

    // ---- PREVIOUS DAY ATTENDANCE SUBMIT ----
    if(isset($_POST['submit_prev']))
    {
        $prev_date   = trim($_POST['prev_date']);
        $prev_status = trim($_POST['prev_status']); // Present / Absent
        $prev_in     = isset($_POST['prev_in'])  ? trim($_POST['prev_in'])  : '';
        $prev_out    = isset($_POST['prev_out']) ? trim($_POST['prev_out']) : '';

        if(empty($prev_date) || empty($prev_status))
        {
            $message = "Please select Date and Status.";
            $message_type = "warning";
        }
        elseif($prev_date >= $today)
        {
            $message = "Sirf previous dates select kar sakte hain.";
            $message_type = "warning";
        }
        else
        {
            // Check if already exists
            $chkStmt = $conn->prepare("SELECT * FROM attendance WHERE user_id=? AND attendance_date=?");
            $chkStmt->execute([$user['id'], $prev_date]);
            $existing = $chkStmt->fetch(PDO::FETCH_ASSOC);

            if($existing)
            {
                $message = "Attendance for " . date('d M Y', strtotime($prev_date)) . " already exists.";
                $message_type = "warning";
            }
            elseif($prev_status == 'Absent')
            {
                $insStmt = $conn->prepare("INSERT INTO attendance (user_id, attendance_date, status) VALUES (?, ?, 'Absent')");
                $insStmt->execute([$user['id'], $prev_date]);
                $message = "Marked Absent for " . date('d M Y', strtotime($prev_date));
                $message_type = "success";
            }
            else
            {
                if(empty($prev_in) || empty($prev_out))
                {
                    $message = "Please enter In Time and Out Time for Present.";
                    $message_type = "warning";
                }
                else
                {
                    $inDT  = new DateTime($prev_date . ' ' . $prev_in);
                    $outDT = new DateTime($prev_date . ' ' . $prev_out);

                    if($outDT <= $inDT)
                    {
                        $message = "Out Time must be after In Time.";
                        $message_type = "warning";
                    }
                    else
                    {
                        $diff = $inDT->diff($outDT);
                        $workingHours = $diff->h . "h " . $diff->i . "m";

                        $insStmt = $conn->prepare("INSERT INTO attendance (user_id, attendance_date, in_time, out_time, working_hours, status) VALUES (?, ?, ?, ?, ?, 'Present')");
                        $insStmt->execute([$user['id'], $prev_date, $prev_in . ':00', $prev_out . ':00', $workingHours]);

                        $message = "Present marked for " . date('d M Y', strtotime($prev_date)) . ". Working Hours: " . $workingHours;
                        $message_type = "success";
                    }
                }
            }
        }
    }

    // ---- MONTHLY HISTORY (apni attendance ka pura month dekhna) ----
    $selectedMonth = isset($_GET['att_month']) ? (int) $_GET['att_month'] : (int) date('n');
    $selectedYear  = isset($_GET['att_year'])  ? (int) $_GET['att_year']  : (int) date('Y');

    if($selectedMonth < 1 || $selectedMonth > 12) { $selectedMonth = (int) date('n'); }
    if($selectedYear < 2000 || $selectedYear > (int) date('Y') + 1) { $selectedYear = (int) date('Y'); }

    $monthStart = sprintf('%04d-%02d-01', $selectedYear, $selectedMonth);
    $daysInMonth = (int) date('t', strtotime($monthStart));

    $monthStmt = $conn->prepare(
        "SELECT * FROM attendance
         WHERE user_id = ?
           AND attendance_date BETWEEN ? AND ?"
    );
    $monthEnd = sprintf('%04d-%02d-%02d', $selectedYear, $selectedMonth, $daysInMonth);
    $monthStmt->execute([$user['id'], $monthStart, $monthEnd]);
    $monthRows = $monthStmt->fetchAll(PDO::FETCH_ASSOC);

    $monthDataByDate = [];
    foreach($monthRows as $r)
    {
        $monthDataByDate[$r['attendance_date']] = $r;
    }

    $monthlyHistory = [];
    for($d = 1; $d <= $daysInMonth; $d++)
    {
        $dateStr = sprintf('%04d-%02d-%02d', $selectedYear, $selectedMonth, $d);

        if(isset($monthDataByDate[$dateStr]))
        {
            $monthlyHistory[] = $monthDataByDate[$dateStr];
        }
        else
        {
            $monthlyHistory[] = [
                'attendance_date' => $dateStr,
                'status'          => '',
                'in_time'         => '',
                'out_time'        => '',
                'working_hours'   => ''
            ];
        }
    }
}

// ---- ADMIN: Aaj kis kis ne attendance lagayi hai uski list ----
if($isAdmin)
{
    $adminListStmt = $conn->prepare(
        "SELECT u.id, u.name, a.in_time, a.out_time, a.working_hours, a.status
         FROM users u
         LEFT JOIN attendance a
                ON a.user_id = u.id AND a.attendance_date = ?
         ORDER BY u.name ASC"
    );
    $adminListStmt->execute([$today]);
    $allTodayAttendance = $adminListStmt->fetchAll(PDO::FETCH_ASSOC);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mark Attendance</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">
<style>
body { background:#f8f9fa; }
.wrapper { display:flex; }
.main-content { flex:1; }
.time-box { background:#fff; border-radius:12px; padding:25px; text-align:center; border:2px solid var(--border); }
.time-box.filled { border-color:<?php echo $accentColor; ?>; background:var(--tan-soft); }
.time-display { font-size:1.8rem; font-weight:bold; color:<?php echo $accentColor; ?>; }
.clock-icon { width:70px; height:70px; border-radius:50%; background:<?php echo $accentColor; ?>; color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.8rem; margin:0 auto 15px; }
.att-tab { flex:1; padding:12px; border:2px solid var(--border); background:#fff; border-radius:10px; cursor:pointer; font-weight:600; font-size:0.95rem; transition:all 0.2s; color:#555; }
.att-tab.active-today { border-color:<?php echo $accentColor; ?>; background:var(--tan-soft); color:<?php echo $accentColor; ?>; }
.att-tab.active-prev  { border-color:#b98221; background:#f7ecd6; color:#b98221; }

.status-btn { flex:1; padding:10px; border:2px solid var(--border); background:#fff; border-radius:8px; cursor:pointer; font-weight:600; transition:all 0.2s; color:#555; }
.status-btn.active-present { border-color:#4f7a52; background:#e6efe1; color:#4f7a52; }
.status-btn.active-absent  { border-color:#a8433a; background:#f6e3e0; color:#a8433a; }

.badge-present{ background:#4f7a52; }
.badge-absent{ background:#a8433a; }

.history-row-blank td { color:#adb5bd; }
</style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="wrapper">

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="container mt-5">

            <?php if($isAdmin) { ?>

                <!-- ===== ADMIN VIEW: Aaj Kis Kis Ne Attendance Lagayi ===== -->
                <div class="row justify-content-center">
                    <div class="col-md-10">
                        <div class="card shadow-lg border-0">
                            <div class="card-body">

                                <h4 class="mb-1">Today's Attendance — All Users</h4>
                                <p class="text-muted mb-3"><?php echo date('l, d F Y'); ?></p>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Name</th>
                                                <th>In Time</th>
                                                <th>Out Time</th>
                                                <th>Working Hours</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            if(count($allTodayAttendance) > 0)
                                            {
                                                $i = 1;
                                                foreach($allTodayAttendance as $row)
                                                {
                                                    echo "<tr>";
                                                    echo "<td>" . $i++ . "</td>";
                                                    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                                                    echo "<td>" . (!empty($row['in_time']) ? date('h:i:s A', strtotime($row['in_time'])) : '-') . "</td>";
                                                    echo "<td>" . (!empty($row['out_time']) ? date('h:i:s A', strtotime($row['out_time'])) : '-') . "</td>";
                                                    echo "<td>" . htmlspecialchars($row['working_hours'] ?? '-') . "</td>";

                                                    if(!empty($row['out_time']))
                                                    {
                                                        echo "<td><span class='badge badge-present'>Completed</span></td>";
                                                    }
                                                    elseif(!empty($row['in_time']))
                                                    {
                                                        echo "<td><span class='badge bg-warning text-dark'>In Progress</span></td>";
                                                    }
                                                    else
                                                    {
                                                        echo "<td><span class='badge badge-absent'>Not Marked</span></td>";
                                                    }

                                                    echo "</tr>";
                                                }
                                            }
                                            else
                                            {
                                                echo "<tr><td colspan='6' class='text-center text-muted'>No users found</td></tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            <?php } else { ?>

                <!-- ===== USER VIEW: Mark Own Attendance ===== -->
                <div class="row justify-content-center">
                    <div class="col-md-7">
                        <div class="card shadow-lg border-0">
                            <div class="card-body">

                                <h4 class="text-center mb-1">Mark Attendance</h4>
                                <p class="text-center text-muted mb-3"><?php echo date('l, d F Y'); ?></p>

                                <?php if(!empty($message)) { ?>
                                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
                                <?php } ?>

                                <!-- TAB BUTTONS -->
                                <div class="d-flex gap-3 mb-4">
                                    <button type="button" class="att-tab active-today" id="tab-today" onclick="switchTab('today')">
                                        📅 Today's Attendance
                                    </button>
                                    <button type="button" class="att-tab" id="tab-prev" onclick="switchTab('prev')">
                                        🕐 Previous Day
                                    </button>
                                </div>

                                <!-- ===== TODAY SECTION ===== -->
                                <div id="section-today">
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <div class="time-box <?php echo !empty($todayAttendance['in_time']) ? 'filled' : ''; ?>">
                                                    <div class="clock-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                                                    <h6>In Time</h6>
                                                    <?php if(!empty($todayAttendance['in_time'])) { ?>
                                                        <div class="time-display"><?php echo date('h:i:s A', strtotime($todayAttendance['in_time'])); ?></div>
                                                    <?php } else { ?>
                                                        <button type="submit" name="mark_in" class="btn btn-<?php echo $themeColor; ?> mt-2">Mark In Time</button>
                                                    <?php } ?>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="time-box <?php echo !empty($todayAttendance['out_time']) ? 'filled' : ''; ?>">
                                                    <div class="clock-icon"><i class="bi bi-box-arrow-right"></i></div>
                                                    <h6>Out Time</h6>
                                                    <?php if(!empty($todayAttendance['out_time'])) { ?>
                                                        <div class="time-display"><?php echo date('h:i:s A', strtotime($todayAttendance['out_time'])); ?></div>
                                                    <?php } else { ?>
                                                        <button type="submit" name="mark_out" class="btn btn-<?php echo $themeColor; ?> mt-2"
                                                            <?php echo empty($todayAttendance['in_time']) ? 'disabled' : ''; ?>>
                                                            Mark Out Time
                                                        </button>
                                                        <?php if(empty($todayAttendance['in_time'])) { ?>
                                                            <div class="text-muted small mt-2">Mark In Time First.</div>
                                                        <?php } ?>
                                                    <?php } ?>
                                                </div>
                                            </div>
                                        </div>
                                    </form>

                                    <?php if(!empty($todayAttendance['working_hours'])) { ?>
                                        <div class="alert alert-success text-center mt-2">
                                            <i class="bi bi-clock-history me-2"></i>
                                            Working Hour of Today: <strong><?php echo htmlspecialchars($todayAttendance['working_hours']); ?></strong>
                                        </div>
                                    <?php } ?>

                                    <?php if(!empty($todayAttendance['status'])) { ?>
                                        <div class="text-center mt-2">
                                            <span class="badge fs-6 <?php echo $todayAttendance['status'] == 'Present' ? 'bg-success' : 'bg-danger'; ?>">
                                                <?php echo $todayAttendance['status']; ?>
                                            </span>
                                        </div>
                                    <?php } ?>
                                </div>

                                <!-- ===== PREVIOUS DAY SECTION ===== -->
                                <div id="section-prev" style="display:none;">
                                    <form method="POST" id="prevForm">
                                        <input type="hidden" name="prev_status" id="prev_status_input" value="Present">

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Select Date</label>
                                            <input type="date"
                                                   name="prev_date"
                                                   class="form-control"
                                                   max="<?php echo date('Y-m-d', strtotime('-1 day')); ?>"
                                                   value="<?php echo isset($_POST['prev_date']) ? htmlspecialchars($_POST['prev_date']) : date('Y-m-d', strtotime('-1 day')); ?>"
                                                   required>
                                        </div>

                                        <!-- Present / Absent Toggle -->
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Status</label>
                                            <div class="d-flex gap-3">
                                                <button type="button" class="status-btn active-present" id="btn-present" onclick="setStatus('Present')">
                                                    ✅ Present
                                                </button>
                                                <button type="button" class="status-btn" id="btn-absent" onclick="setStatus('Absent')">
                                                    ❌ Absent
                                                </button>
                                            </div>
                                        </div>

                                        <!-- In/Out Time — sirf Present pe show ho -->
                                        <div id="time-fields">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <div class="time-box">
                                                        <div class="clock-icon" style="background:#fd7e14;">
                                                            <i class="bi bi-box-arrow-in-right"></i>
                                                        </div>
                                                        <h6>In Time</h6>
                                                        <input type="time"
                                                               name="prev_in"
                                                               class="form-control mt-2 text-center fw-bold"
                                                               style="font-size:1.1rem;"
                                                               value="<?php echo isset($_POST['prev_in']) ? htmlspecialchars($_POST['prev_in']) : '09:00'; ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <div class="time-box">
                                                        <div class="clock-icon" style="background:#fd7e14;">
                                                            <i class="bi bi-box-arrow-right"></i>
                                                        </div>
                                                        <h6>Out Time</h6>
                                                        <input type="time"
                                                               name="prev_out"
                                                               class="form-control mt-2 text-center fw-bold"
                                                               style="font-size:1.1rem;"
                                                               value="<?php echo isset($_POST['prev_out']) ? htmlspecialchars($_POST['prev_out']) : '18:00'; ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Absent message -->
                                        <div id="absent-msg" style="display:none;"></div>

                                        <div class="d-grid mt-2">
                                            <button type="submit" name="submit_prev" id="save-btn" class="btn btn-warning fw-bold" style="color:#fff;">
                                                <i class="bi bi-save me-2"></i> Save Attendance
                                            </button>
                                        </div>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== MONTHLY ATTENDANCE HISTORY ===== -->
                <div class="row justify-content-center mt-4">
                    <div class="col-md-7">
                        <div class="card shadow-lg border-0">
                            <div class="card-body">

                                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 gap-2">
                                    <h5 class="mb-0">My Attendance History</h5>

                                    <form method="GET" class="d-flex gap-2">
                                        <select name="att_month" class="form-select form-select-sm">
                                            <?php
                                            $monthNames = [
                                                1=>'January', 2=>'February', 3=>'March', 4=>'April',
                                                5=>'May', 6=>'June', 7=>'July', 8=>'August',
                                                9=>'September', 10=>'October', 11=>'November', 12=>'December'
                                            ];
                                            foreach($monthNames as $num => $name)
                                            {
                                                $sel = ($num == $selectedMonth) ? 'selected' : '';
                                                echo "<option value='$num' $sel>$name</option>";
                                            }
                                            ?>
                                        </select>

                                        <select name="att_year" class="form-select form-select-sm">
                                            <?php
                                            $currentYear = (int) date('Y');
                                            for($y = $currentYear; $y >= $currentYear - 3; $y--)
                                            {
                                                $sel = ($y == $selectedYear) ? 'selected' : '';
                                                echo "<option value='$y' $sel>$y</option>";
                                            }
                                            ?>
                                        </select>

                                        <button type="submit" class="btn btn-sm btn-<?php echo $themeColor; ?>">
                                            <i class="bi bi-search"></i> View
                                        </button>
                                    </form>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Status</th>
                                                <th>In Time</th>
                                                <th>Out Time</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($monthlyHistory as $h) { ?>
                                                <?php
                                                $isBlank = empty($h['status']);
                                                $rowClass = $isBlank ? 'history-row-blank' : '';
                                                ?>
                                                <tr class="<?php echo $rowClass; ?>">
                                                    <td><?php echo date('d M Y (D)', strtotime($h['attendance_date'])); ?></td>
                                                    <td>
                                                        <?php if($isBlank) { ?>
                                                            &nbsp;
                                                        <?php } elseif($h['status'] == 'Present') { ?>
                                                            <span class="badge badge-present">Present</span>
                                                        <?php } else { ?>
                                                            <span class="badge badge-absent">Absent</span>
                                                        <?php } ?>
                                                    </td>
                                                    <td><?php echo !empty($h['in_time']) ? date('h:i A', strtotime($h['in_time'])) : ''; ?></td>
                                                    <td><?php echo !empty($h['out_time']) ? date('h:i A', strtotime($h['out_time'])) : ''; ?></td>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            <?php } ?>

        </div>
    </div>

</div>

<?php if(!$isAdmin) { ?>
<script>
<?php if(isset($_POST['submit_prev'])) { echo "switchTab('prev');"; } ?>

function switchTab(tab) {
    document.getElementById('section-today').style.display = tab === 'today' ? 'block' : 'none';
    document.getElementById('section-prev').style.display  = tab === 'prev'  ? 'block' : 'none';
    document.getElementById('tab-today').className = 'att-tab' + (tab === 'today' ? ' active-today' : '');
    document.getElementById('tab-prev').className  = 'att-tab' + (tab === 'prev'  ? ' active-prev'  : '');
}

function setStatus(status) {
    document.getElementById('prev_status_input').value = status;

    var btnPresent  = document.getElementById('btn-present');
    var btnAbsent   = document.getElementById('btn-absent');
    var timeFields  = document.getElementById('time-fields');
    var absentMsg   = document.getElementById('absent-msg');
    var saveBtn     = document.getElementById('save-btn');

    btnPresent.className = 'status-btn';
    btnAbsent.className  = 'status-btn';

    if(status === 'Present') {
        btnPresent.classList.add('active-present');
        timeFields.style.display = 'block';
        absentMsg.style.display  = 'none';
        saveBtn.className = 'btn btn-warning fw-bold';
        saveBtn.style.color = '#fff';
        saveBtn.innerHTML = '<i class="bi bi-save me-2"></i> Save Attendance';
    } else {
        btnAbsent.classList.add('active-absent');
        timeFields.style.display = 'none';
        absentMsg.style.display  = 'block';
        saveBtn.className = 'btn btn-danger fw-bold';
        saveBtn.style.color = '#fff';
        saveBtn.innerHTML = '<i class="bi bi-x-circle me-2"></i> Mark Absent';
    }
}

var savedStatus = "<?php echo isset($_POST['prev_status']) ? $_POST['prev_status'] : 'Present'; ?>";
setStatus(savedStatus);
</script>
<?php } ?>

<?php include 'footer.php'; ?>