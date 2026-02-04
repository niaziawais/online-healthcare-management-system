<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php?role=admin");
    exit;
}

$updated   = false;
$error_msg = "";
$statusTxt = "";
$doctorId  = 0;

// Basic validation of query params
if (!isset($_GET['id']) || !isset($_GET['status'])) {
    $error_msg = "Invalid request. Missing required parameters.";
} else {
    $doctorId = (int)$_GET['id'];
    $status   = $_GET['status'];

    $allowed = ['Approved', 'Pending'];

    if ($doctorId <= 0 || !in_array($status, $allowed)) {
        $error_msg = "Invalid doctor or status value.";
    } else {
        $sql  = "UPDATE doctor SET permission = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            $error_msg = "Database error (prepare failed): " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "si", $status, $doctorId);
            if (mysqli_stmt_execute($stmt)) {
                $affected = mysqli_stmt_affected_rows($stmt);
                if ($affected > 0) {
                    $updated   = true;
                    $statusTxt = $status;
                } else {
                    $error_msg = "No changes were made. Doctor may not exist.";
                }
            } else {
                $error_msg = "Failed to update doctor status: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Status Update</title>
    <!-- Icons -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <meta http-equiv="refresh" content="2;url=admin_dashboard.php">

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }
        body{
            font-family:"Segoe UI", Arial, sans-serif;
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            background:
                radial-gradient(circle at top,rgba(59,130,246,0.30),transparent 55%),
                radial-gradient(circle at bottom,rgba(16,185,129,0.35),transparent 55%),
                linear-gradient(135deg,#020617,#020617 40%,#020617 100%);
            color:#e5e7eb;
        }
        .wrapper{
            width:100%;
            max-width:480px;
            padding:20px;
        }
        .card{
            background:rgba(15,23,42,0.96);
            border-radius:20px;
            padding:22px 22px 18px;
            box-shadow:
                0 26px 60px rgba(15,23,42,0.95),
                0 0 0 1px rgba(148,163,184,0.55);
            border:1px solid rgba(148,163,184,0.4);
            text-align:center;
            position:relative;
            overflow:hidden;
        }
        .chip{
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:4px 10px;
            border-radius:999px;
            font-size:11px;
            margin-bottom:8px;
            background:rgba(15,23,42,0.7);
            border:1px solid rgba(148,163,184,0.8);
            color:#c7d2fe;
        }
        .chip i{
            font-size:11px;
        }
        .icon-circle{
            width:44px;
            height:44px;
            border-radius:999px;
            display:flex;
            align-items:center;
            justify-content:center;
            margin:6px auto 10px;
            font-size:22px;
        }
        .icon-success{
            background:rgba(22,163,74,0.15);
            color:#4ade80;
            border:1px solid rgba(34,197,94,0.7);
        }
        .icon-error{
            background:rgba(220,38,38,0.15);
            color:#fecaca;
            border:1px solid rgba(248,113,113,0.8);
        }
        h1{
            font-size:18px;
            color:#f9fafb;
            margin-bottom:4px;
        }
        .text{
            font-size:13px;
            color:#9ca3af;
            margin-bottom:12px;
        }
        .status-pill{
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:4px 10px;
            border-radius:999px;
            font-size:11px;
            margin-bottom:10px;
        }
        .status-approved{
            background:rgba(22,163,74,0.18);
            color:#bbf7d0;
            border:1px solid rgba(22,163,74,0.6);
        }
        .status-pending{
            background:rgba(245,158,11,0.18);
            color:#fed7aa;
            border:1px solid rgba(245,158,11,0.7);
        }
        .status-unknown{
            background:rgba(148,163,184,0.2);
            color:#e5e7eb;
            border:1px solid rgba(148,163,184,0.8);
        }

        .redirect-info{
            font-size:11px;
            color:#6b7280;
            margin-top:4px;
            margin-bottom:14px;
        }
        .btn{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:6px;
            padding:8px 16px;
            border-radius:999px;
            border:none;
            outline:none;
            cursor:pointer;
            font-size:13px;
            font-weight:500;
            text-decoration:none;
            background:linear-gradient(135deg,#3b82f6,#22c55e);
            color:#f9fafb;
            box-shadow:0 10px 26px rgba(37,99,235,0.7);
            transition:transform .15s ease, box-shadow .15s ease, filter .15s ease;
        }
        .btn:hover{
            transform:translateY(-1px);
            box-shadow:0 14px 34px rgba(37,99,235,0.9);
            filter:brightness(1.03);
        }
        .corner-tag{
            position:absolute;
            right:10px;
            bottom:8px;
            font-size:10px;
            padding:3px 7px;
            border-radius:999px;
            background:rgba(15,23,42,0.8);
            border:1px solid rgba(148,163,184,0.7);
            color:#9ca3af;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="card">
        <div class="chip">
            <i class="fa-solid fa-user-shield"></i>
            Admin • Doctor Status Update
        </div>

        <?php if ($updated): ?>
            <div class="icon-circle icon-success">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h1>Status Updated</h1>
            <p class="text">
                Doctor ID <strong>#<?php echo htmlspecialchars($doctorId); ?></strong> 
                ka permission status successfully update ho gaya hai.
            </p>

            <?php
                $pillClass = 'status-unknown';
                $icon = 'fa-circle-info';
                if ($statusTxt === 'Approved') {
                    $pillClass = 'status-approved';
                    $icon = 'fa-check';
                } elseif ($statusTxt === 'Pending') {
                    $pillClass = 'status-pending';
                    $icon = 'fa-hourglass-half';
                }
            ?>
            <div class="status-pill <?php echo $pillClass; ?>">
                <i class="fa-solid <?php echo $icon; ?>"></i>
                New Status: <strong><?php echo htmlspecialchars($statusTxt); ?></strong>
            </div>

            <p class="redirect-info">
                You will be redirected to the Admin Dashboard in a moment...
            </p>
            <a href="admin_dashboard.php" class="btn">
                <i class="fa-solid fa-gauge"></i>
                Back to Admin Dashboard
            </a>

        <?php else: ?>
            <div class="icon-circle icon-error">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h1>Unable to Update</h1>
            <p class="text">
                <?php echo htmlspecialchars($error_msg ?: "Something went wrong while updating doctor status."); ?>
            </p>
            <p class="redirect-info">
                You will be redirected to the Admin Dashboard shortly, or click below.
            </p>
            <a href="admin_dashboard.php" class="btn">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Admin Dashboard
            </a>
        <?php endif; ?>

        <span class="corner-tag">
            Healthcare System • Admin
        </span>
    </div>
</div>
</body>
</html>
