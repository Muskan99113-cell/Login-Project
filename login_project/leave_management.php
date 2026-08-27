<?php

session_start();
date_default_timezone_set('Asia/Kolkata');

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

// ---- Role based theme (same pattern as gallery.php) ----
$isAdmin     = isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
$themeColor  = $isAdmin ? 'primary' : 'success';
$accentColor = $isAdmin ? '#1e1a15' : '#b08a54';
$accentDark  = $isAdmin ? '#35291a' : '#8c6a3c';
$pageTitle   = $isAdmin ? 'Admin Dashboard' : 'User Dashboard';

$message = "";

// ---- APPROVE / REJECT ----
if(isset($_POST['update_status']))
{
    $leave_id      = (int) $_POST['leave_id'];
    $status        = $_POST['status'];
    $admin_remarks = trim($_POST['admin_remarks']);

    $stmt = $conn->prepare("UPDATE leaves SET status=?, admin_remarks=? WHERE id=?");
    $stmt->execute([$status, $admin_remarks, $leave_id]);

    $message = "Leave application has been " . strtolower($status) . ".";
}

// ---- Status filter ----
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';

$sql = "SELECT l.*, u.name AS user_name
        FROM leaves l
        JOIN users u ON l.user_id = u.id";

if($filter !== 'All')
{
    $sql .= " WHERE l.status = " . $conn->quote($filter);
}

$sql .= " ORDER BY l.id DESC";

$stmt = $conn->query($sql);
$leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- Summary counts ----
$pendingCount  = $conn->query("SELECT COUNT(*) FROM leaves WHERE status='Pending'")->fetchColumn();
$approvedCount = $conn->query("SELECT COUNT(*) FROM leaves WHERE status='Approved'")->fetchColumn();
$rejectedCount = $conn->query("SELECT COUNT(*) FROM leaves WHERE status='Rejected'")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Leave Management</title>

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

.badge-pending{ background:#ffc107; color:#000; }
.badge-approved{ background:#198754; }
.badge-rejected{ background:#dc3545; }

.summary-card{
    background:#fff;
    border-radius:12px;
    padding:18px;
    text-align:center;
    border:1px solid #e9ecef;
}

.summary-card h3{
    font-weight:bold;
    margin-bottom:0;
}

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
                    This page is for Admin/HR only. Please go to
                    <a href="apply_leave.php">Apply Leave</a> to submit or check your own leave requests.
                </div>

            <?php } else { ?>

            <?php if(!empty($message)) { ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php } ?>

            <div class="row mb-4">

                <div class="col-md-4">
                    <div class="summary-card">
                        <h3 class="text-warning"><?php echo $pendingCount; ?></h3>
                        <small class="text-muted">Pending Requests</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="summary-card">
                        <h3 class="text-success"><?php echo $approvedCount; ?></h3>
                        <small class="text-muted">Approved</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="summary-card">
                        <h3 class="text-danger"><?php echo $rejectedCount; ?></h3>
                        <small class="text-muted">Rejected</small>
                    </div>
                </div>

            </div>

            <div class="card shadow-lg border-0">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">All Leave Requests</h5>

                        <div class="btn-group">
                            <a href="leave_management.php?filter=All" class="btn btn-sm <?php echo $filter=='All' ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
                            <a href="leave_management.php?filter=Pending" class="btn btn-sm <?php echo $filter=='Pending' ? 'btn-primary' : 'btn-outline-primary'; ?>">Pending</a>
                            <a href="leave_management.php?filter=Approved" class="btn btn-sm <?php echo $filter=='Approved' ? 'btn-primary' : 'btn-outline-primary'; ?>">Approved</a>
                            <a href="leave_management.php?filter=Rejected" class="btn btn-sm <?php echo $filter=='Rejected' ? 'btn-primary' : 'btn-outline-primary'; ?>">Rejected</a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Employee</th>
                                    <th>Type</th>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Days</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>

                                <?php

                                if(count($leaves) > 0)
                                {
                                    foreach($leaves as $leave)
                                    {
                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($leave['user_name']) . "</td>";
                                        echo "<td>" . htmlspecialchars($leave['leave_type']) . "</td>";
                                        echo "<td>" . date('d-M-Y', strtotime($leave['from_date'])) . "</td>";
                                        echo "<td>" . date('d-M-Y', strtotime($leave['to_date'])) . "</td>";
                                        echo "<td>" . $leave['total_days'] . "</td>";
                                        echo "<td>" . htmlspecialchars($leave['reason']) . "</td>";

                                        $badgeClass = "badge-pending";
                                        if($leave['status'] == 'Approved') $badgeClass = "badge-approved";
                                        if($leave['status'] == 'Rejected') $badgeClass = "badge-rejected";

                                        echo "<td><span class='badge $badgeClass'>" . htmlspecialchars($leave['status']) . "</span>";

                                        if(!empty($leave['admin_remarks']))
                                        {
                                            echo "<br><small class='text-muted'>" . htmlspecialchars($leave['admin_remarks']) . "</small>";
                                        }

                                        echo "</td>";

                                        echo "<td>";

                                        if($leave['status'] == 'Pending')
                                        {
                                            echo "
                                            <button type='button' class='btn btn-sm btn-success mb-1' data-bs-toggle='modal' data-bs-target='#actionModal" . $leave['id'] . "'>
                                                Take Action
                                            </button>

                                            <div class='modal fade' id='actionModal" . $leave['id'] . "' tabindex='-1'>
                                                <div class='modal-dialog'>
                                                    <div class='modal-content'>
                                                        <form method='POST'>
                                                            <div class='modal-header'>
                                                                <h6 class='modal-title'>Review Leave - " . htmlspecialchars($leave['user_name']) . "</h6>
                                                                <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                                                            </div>
                                                            <div class='modal-body'>
                                                                <input type='hidden' name='leave_id' value='" . $leave['id'] . "'>
                                                                <p><strong>" . htmlspecialchars($leave['leave_type']) . "</strong> | " .
                                                                   date('d-M-Y', strtotime($leave['from_date'])) . " to " .
                                                                   date('d-M-Y', strtotime($leave['to_date'])) . " (" . $leave['total_days'] . " days)</p>
                                                                <p class='text-muted'>" . htmlspecialchars($leave['reason']) . "</p>

                                                                <div class='mb-3'>
                                                                    <label class='form-label'>Remarks (optional)</label>
                                                                    <textarea name='admin_remarks' class='form-control' rows='2'></textarea>
                                                                </div>
                                                            </div>
                                                            <div class='modal-footer'>
                                                                <button type='submit' name='update_status' value='1' class='btn btn-danger' onclick=\"this.form.status.value='Rejected';\">Reject</button>
                                                                <input type='hidden' name='status' value='Approved'>
                                                                <button type='submit' name='update_status' value='1' class='btn btn-success' onclick=\"this.form.status.value='Approved';\">Approve</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            ";
                                        }
                                        else
                                        {
                                            echo "<span class='text-muted small'>—</span>";
                                        }

                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                }
                                else
                                {
                                    echo "<tr><td colspan='8' class='text-center text-muted'>No leave requests found</td></tr>";
                                }

                                ?>

                            </tbody>
                        </table>
                    </div>

                </div>
            </div>

            <?php } ?>

        </div>

    </div>

</div>

<?php include 'footer.php'; ?>