<?php
session_start();

if(isset($_SESSION['name'])) {
    if($_SESSION['role_id'] == 1) {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: user_dashboard.php");
    }
    exit();
}

include 'db.php';

$error = "";

if(isset($_POST['login'])) {
    $name      = trim($_POST['name']);
    $password  = trim($_POST['password']);
    $role_type = $_POST['role_type'] ?? 'admin'; // 'admin' ya 'user'

    $stmt = $conn->prepare("SELECT * FROM users WHERE name=?");
    $stmt->execute([$name]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $passwordOk = false;

    if($user) {
        $stored = (string)$user['password'];

        // Passwords should be stored as bcrypt hashes. To stay compatible with
        // any existing plain-text rows, we also accept a direct match and
        // silently upgrade that row to a proper hash on successful login.
        if(password_get_info($stored)['algo'] !== null && password_verify($password, $stored)) {
            $passwordOk = true;
        } elseif(hash_equals($stored, $password)) {
            $passwordOk = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $upd->execute([$newHash, $user['id']]);
        }
    }

    if($passwordOk) {

        // Role check — DB ka role_id aur selected button match karna chahiye
        if($role_type == 'admin' && $user['role_id'] != 1) {
            $error = "You are not an Admin.";
        } elseif($role_type == 'user' && $user['role_id'] == 1) {
            $error = "Admins must login from the Admin panel.";
        } else {
            session_regenerate_id(true);
            $_SESSION['name']    = $user['name'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role_id'] = $user['role_id'];

            if($user['role_id'] == 1) {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: user_dashboard.php");
            }
            exit();
        }

    } else {
        $error = "Invalid name or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login · HRMS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/theme.css">
<style>
html, body{ height:100%; }
body{
    background:var(--ink);
    display:flex;
    align-items:center;
    justify-content:center;
    padding:24px;
}

.login-shell{
    width:100%;
    max-width:960px;
    border-radius:22px;
    overflow:hidden;
    box-shadow:0 30px 80px rgba(0,0,0,.45);
    display:flex;
    min-height:560px;
    background:var(--card);
}

/* ---- Brand / hero side ---- */
.login-brand{
    flex:1;
    background:
        radial-gradient(circle at 20% 15%, rgba(176,138,84,.35), transparent 45%),
        linear-gradient(160deg, #1e1a15 0%, #2c2419 55%, #1e1a15 100%);
    color:var(--paper);
    padding:48px 44px;
    display:flex;
    flex-direction:column;
    justify-content:space-between;
    position:relative;
}
.login-brand .mark{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:46px; height:46px;
    border:1.5px solid var(--tan);
    border-radius:12px;
    color:var(--tan);
    font-size:1.3rem;
    margin-bottom:26px;
}
.login-brand h1{
    color:#fff;
    font-size:2rem;
    line-height:1.25;
    margin-bottom:14px;
}
.login-brand p{
    color:#cabfa9;
    font-size:.98rem;
    max-width:340px;
}
.login-brand .stat{
    display:flex;
    gap:28px;
    margin-top:auto;
    padding-top:28px;
    border-top:1px solid rgba(255,255,255,.12);
}
.login-brand .stat b{ display:block; font-size:1.3rem; color:#fff; }
.login-brand .stat span{ font-size:.78rem; color:#a9977c; letter-spacing:.4px; text-transform:uppercase; }

/* ---- Form side ---- */
.login-form-side{
    flex:1;
    padding:48px 44px;
    display:flex;
    flex-direction:column;
    justify-content:center;
    background:var(--paper);
}
.login-form-side h2{ font-size:1.5rem; margin-bottom:4px; }
.login-form-side .sub{ color:var(--muted); margin-bottom:26px; font-size:.92rem; }

.role-btn{
    flex:1;
    padding:11px;
    border:1.5px solid var(--border);
    background:#fff;
    border-radius:10px;
    cursor:pointer;
    font-weight:600;
    font-size:.92rem;
    transition:all .15s ease;
    color:var(--ink-soft);
}
.role-btn.active-admin{
    border-color:var(--admin);
    background:var(--admin);
    color:#fff;
}
.role-btn.active-user{
    border-color:var(--user);
    background:var(--user);
    color:#fff;
}

@media (max-width: 860px){
    .login-shell{ flex-direction:column; min-height:auto; }
    .login-brand{ padding:36px 30px; }
    .login-brand .stat{ display:none; }
}
</style>
</head>
<body>

<div class="login-shell">

    <!-- ===== Brand side ===== -->
    <div class="login-brand">
        <div>
            <div class="mark"><i class="bi bi-diamond"></i></div>
            <h1>Manage your<br>workforce, effortlessly.</h1>
            <p>One place for attendance, leave, roles and people — built for teams that value clarity over clutter.</p>
        </div>
        <div class="stat">
            <div><b>24/7</b><span>Access</span></div>
            <div><b>100%</b><span>Secure</span></div>
            <div><b>Simple</b><span>Workflow</span></div>
        </div>
    </div>

    <!-- ===== Form side ===== -->
    <div class="login-form-side">

        <h2>Welcome back</h2>
        <div class="sub">Sign in to continue to your dashboard.</div>

        <?php if($error) { ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <form method="POST" autocomplete="off">

            <!-- Role Select -->
            <div class="mb-4">
                <label class="form-label">Login As</label>
                <div class="d-flex gap-2">
                    <button type="button" class="role-btn active-admin" id="btn-admin" onclick="setRole('admin')">
                        <i class="bi bi-shield-lock me-1"></i> Admin
                    </button>
                    <button type="button" class="role-btn" id="btn-user" onclick="setRole('user')">
                        <i class="bi bi-person me-1"></i> Employee
                    </button>
                </div>
                <input type="hidden" name="role_type" id="role_type" value="admin">
            </div>

            <div class="mb-3">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" required autofocus
                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <button type="submit" name="login" class="btn btn-login w-100 py-2">Sign In</button>

        </form>
    </div>

</div>

<script>
var savedRole = "<?php echo isset($_POST['role_type']) ? $_POST['role_type'] : 'admin'; ?>";
setRole(savedRole);

function setRole(role) {
    document.getElementById('role_type').value = role;

    var adminBtn = document.getElementById('btn-admin');
    var userBtn  = document.getElementById('btn-user');

    adminBtn.className = 'role-btn';
    userBtn.className  = 'role-btn';

    if(role === 'admin') {
        adminBtn.classList.add('active-admin');
    } else {
        userBtn.classList.add('active-user');
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
