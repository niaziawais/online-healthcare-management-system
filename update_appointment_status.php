<?php
session_start();
require_once "config.php";

// ---------- 1. Auth Check ----------
if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php?role=doctor");
    exit;
}

$doctor_id = (int)$_SESSION['doctor_id'];
$doctor_name = $_SESSION['doctor_name'] ?? "Doctor";

$updated   = false;
$error_msg = "";
$statusTxt = "";
$appId     = 0;

// ---------- 2. Validate GET Params ----------
if (!isset($_GET['app_id']) || !isset($_GET['status'])) {
    $error_msg = "Invalid request. Missing appointment ID or status.";
} else {
    $appId = (int)$_GET['app_id'];
    $status = $_GET['status'];

    $allowed = ['Approved', 'Pending', 'Canceled'];
    if ($appId <= 0 || !in_array($status, $allowed)) {
        $error_msg = "Invalid appointment or status value.";
    } else {

        // ---------- 3. Check: does this appointment belong to this doctor? ----------
        $check_sql = "
            SELECT a.app_id
            FROM appointment a
            JOIN schedule s ON a.sid = s.s_id
            WHERE a.app_id = ? AND s.d_id = ?
            LIMIT 1
        ";
        $stmt = mysqli_prepare($conn, $check_sql);

        if (!$stmt) {
            $error_msg = "Database error (prepare failed): " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "ii", $appId, $doctor_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);

            if (!$res || mysqli_num_rows($res) == 0) {
                $error_msg = "You are not allowed to change this appointment's status.";
            } else {
                // ---------- 4. Update appointment status ----------
                $up_sql = "UPDATE appointment SET permission = ? WHERE app_id = ?";
                $st2 = mysqli_prepare($conn, $up_sql);
                if (!$st2) {
                    $error_msg = "Database error (prepare failed): " . mysqli_error($conn);
                } else {
                    mysqli_stmt_bind_param($st2, "si", $status, $appId);
                    if (mysqli_stmt_execute($st2)) {
                        $updated   = true;
                        $statusTxt = $status;
                    } else {
                        $error_msg = "Failed to update appointment: " . mysqli_error($conn);
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointment Status Update</title>

    <!-- Font Awesome icons -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Auto redirect to Doctor Dashboard after 2 seconds -->
    <meta http-equiv="refresh" content="2;url=doctor_dashboard.php">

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
                radial-gradient(circle at top,rgba(56,189,248,0.35),transparent 55%),
                radial-gradient(circle at bottom,rgba(34,197,94,0.35),transparent 55%),
                linear-gradient(135deg,#020617,#020617 40%,#020617 100%);
            color:#e5e7eb;
        }
        .wrapper{
            width:100%;
            max-width:480px;
            padding:20px;
        }
        .card{
            background:rgba(15,23,42,0.97);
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
            color:#bae6fd;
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
        .status-canceled{
            background:rgba(239,68,68,0.18);
            color:#fecaca;
            border:1px solid rgba(239,68,68,0.8);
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
            <i class="fa-solid fa-stethoscope"></i>
            Doctor • Appointment Status Update
        </div>

        <?php if ($updated): ?>
            <div class="icon-circle icon-success">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h1>Status Updated</h1>
            <p class="text">
                Appointment ID <strong>#<?php echo htmlspecialchars($appId); ?></strong> 
                ka status successfully update ho gaya hai, Dr. 
                <strong><?php echo htmlspecialchars($doctor_name); ?></strong>.
            </p>

            <?php
                $pillClass = 'status-unknown';
                $icon = 'fa-circle-info';
                $label = $statusTxt;

                if ($statusTxt === 'Approved') {
                    $pillClass = 'status-approved';
                    $icon = 'fa-check';
                } elseif ($statusTxt === 'Pending') {
                    $pillClass = 'status-pending';
                    $icon = 'fa-hourglass-half';
                } elseif ($statusTxt === 'Canceled') {
                    $pillClass = 'status-canceled';
                    $icon = 'fa-xmark';
                }
            ?>
            <div class="status-pill <?php echo $pillClass; ?>">
                <i class="fa-solid <?php echo $icon; ?>"></i>
                New Status: <strong><?php echo htmlspecialchars($label); ?></strong>
            </div>

            <p class="redirect-info">
                You will be redirected to your Doctor Dashboard shortly...
            </p>
            <a href="doctor_dashboard.php" class="btn">
                <i class="fa-solid fa-gauge-high"></i>
                Back to Doctor Dashboard
            </a>

        <?php else: ?>
            <div class="icon-circle icon-error">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h1>Unable to Update</h1>
            <p class="text">
                <?php echo htmlspecialchars($error_msg ?: "Something went wrong while updating appointment status."); ?>
            </p>
            <p class="redirect-info">
                You will be redirected to your Doctor Dashboard, or click the button below.
            </p>
            <a href="doctor_dashboard.php" class="btn">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Doctor Dashboard
            </a>
        <?php endif; ?>

        <span class="corner-tag">
            Healthcare System • Doctor Panel
        </span>
    </div>
</div>
</body>
</html>
