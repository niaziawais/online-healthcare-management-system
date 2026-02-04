<?php
session_start();
require_once "config.php";

// ---- 1. Role detect (GET ya POST se) ----
$allowedRoles = ['admin', 'doctor', 'user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'user';
} else {
    $role = $_GET['role'] ?? 'user';
}

if (!in_array($role, $allowedRoles)) {
    $role = 'user';
}

$roleTitle = ucfirst($role) . " Login";

$error = "";

// ---- 2. Login process ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($role === 'admin') {
        $sql  = "SELECT * FROM admin WHERE email = ? AND admin_pswd = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $email, $password);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $_SESSION['admin_id']    = $row['admin_id'];
            $_SESSION['admin_email'] = $row['email'];
            header("Location: admin_dashboard.php");
            exit;
        } else {
            $error = "Invalid admin email or password.";
        }

    } elseif ($role === 'doctor') {
        // sirf Approved doctors
        $sql  = "SELECT * FROM doctor WHERE email = ? AND pswd = ? AND permission = 'Approved'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $email, $password);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $_SESSION['doctor_id']   = $row['id'];
            $_SESSION['doctor_name'] = $row['f_name'] . " " . $row['l_name'];
            header("Location: doctor_dashboard.php");
            exit;
        } else {
            $error = "Invalid doctor credentials OR account not approved yet.";
        }

    } else { // user (patient)
        $sql  = "SELECT * FROM user WHERE email = ? AND pswd = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $email, $password);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $_SESSION['user_id']   = $row['id'];
            $_SESSION['user_name'] = $row['f_name'] . " " . $row['l_name'];
            header("Location: user_dashboard.php");
            exit;
        } else {
            $error = "Invalid patient email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($roleTitle); ?></title>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }
        body{
            font-family:"Segoe UI", Arial, sans-serif;
            background:radial-gradient(circle at top,#22c1c3,#0f172a 55%,#020617 100%);
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            color:#e5e7eb;
        }
        .card{
            width:360px;
            background:rgba(15,23,42,0.96);
            border-radius:18px;
            padding:24px 26px 20px;
            box-shadow:
                0 18px 40px rgba(15,23,42,0.85),
                0 0 0 1px rgba(30,64,175,0.8);
            border:1px solid rgba(148,163,184,0.55);
        }
        .badge{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:5px 10px;
            border-radius:999px;
            border:1px solid rgba(96,165,250,0.7);
            background:rgba(15,23,42,0.9);
            color:#bfdbfe;
            font-size:11px;
            text-transform:uppercase;
            letter-spacing:.08em;
            margin-bottom:10px;
        }
        .badge i{
            color:#38bdf8;
        }
        h2{
            margin:0 0 4px 0;
            font-size:20px;
            color:#f9fafb;
        }
        .role-tag{
            font-size:12px;
            color:#9ca3af;
            margin-bottom:14px;
        }
        .role-tag span{
            color:#38bdf8;
            font-weight:600;
        }
        label{
            display:block;
            margin-top:10px;
            font-weight:500;
            font-size:13px;
            color:#e5e7eb;
        }
        input[type="email"],
        input[type="password"]{
            width:100%;
            padding:8px 10px;
            margin-top:5px;
            border-radius:8px;
            border:1px solid rgba(55,65,81,0.9);
            background:rgba(15,23,42,0.9);
            color:#e5e7eb;
            font-size:13px;
            outline:none;
        }
        input[type="email"]:focus,
        input[type="password"]:focus{
            border-color:#38bdf8;
            box-shadow:0 0 0 1px rgba(56,189,248,0.4);
        }
        .btn{
            width:100%;
            margin-top:16px;
            padding:9px 10px;
            border:none;
            border-radius:999px;
            background:linear-gradient(135deg,#2563eb,#22c55e);
            color:#f9fafb;
            font-size:14px;
            font-weight:600;
            cursor:pointer;
            display:flex;
            align-items:center;
            justify-content:center;
            gap:8px;
            box-shadow:0 10px 22px rgba(37,99,235,0.55);
            transition:all .15s ease;
        }
        .btn:hover{
            transform:translateY(-1px);
            box-shadow:0 12px 26px rgba(37,99,235,0.7);
        }
        .error{
            background:rgba(248,113,113,0.08);
            color:#fecaca;
            border:1px solid rgba(248,113,113,0.7);
            padding:7px 9px;
            border-radius:8px;
            margin-top:10px;
            font-size:12px;
            display:flex;
            align-items:flex-start;
            gap:6px;
        }
        .error i{
            margin-top:2px;
        }
        .back{
            margin-top:12px;
            text-align:center;
            font-size:12px;
            color:#9ca3af;
        }
        .back a{
            color:#38bdf8;
            text-decoration:none;
        }
        .back a:hover{
            text-decoration:underline;
        }
        .role-switch{
            margin-top:12px;
            font-size:11px;
            color:#9ca3af;
            text-align:center;
        }
        .role-switch a{
            color:#93c5fd;
            text-decoration:none;
            margin:0 4px;
        }
        .role-switch a:hover{
            text-decoration:underline;
        }
    </style>
</head>
<body>
<div class="card">
    <div class="badge">
        <i class="fa-solid fa-lock"></i>
        Secure <?php echo htmlspecialchars(ucfirst($role)); ?> Login
    </div>

    <h2><?php echo htmlspecialchars($roleTitle); ?></h2>
    <p class="role-tag">
        You are logging in as <span><?php echo htmlspecialchars(ucfirst($role)); ?></span>
    </p>

    <?php if ($error): ?>
        <div class="error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <input type="hidden" name="role" value="<?php echo htmlspecialchars($role); ?>">

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit" class="btn">
            <i class="fa-solid fa-right-to-bracket"></i>
            <span>Login as <?php echo htmlspecialchars(ucfirst($role)); ?></span>
        </button>
    </form>

    <div class="role-switch">
        Switch role:
        <a href="login.php?role=admin">Admin</a> •
        <a href="login.php?role=doctor">Doctor</a> •
        <a href="login.php?role=user">Patient</a>
    </div>

    <div class="back">
        <a href="index.php">⟵ Back to Home</a>
    </div>
</div>
</body>
</html>
