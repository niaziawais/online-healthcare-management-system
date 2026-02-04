<?php
session_start();
require_once "config.php";

// ---------- 1. Auth Check ----------
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?role=user");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// doctor_id required in URL
if (!isset($_GET['doctor_id'])) {
    header("Location: user_dashboard.php");
    exit;
}

$doctor_id = (int)$_GET['doctor_id'];

$success = "";
$error   = "";

// ---------- 2. Fetch Doctor (Approved) ----------
$dsql = "SELECT * FROM doctor WHERE id = ? AND permission = 'Approved' LIMIT 1";
$dstmt = mysqli_prepare($conn, $dsql);
mysqli_stmt_bind_param($dstmt, "i", $doctor_id);
mysqli_stmt_execute($dstmt);
$dres = mysqli_stmt_get_result($dstmt);

if (mysqli_num_rows($dres) == 0) {
    echo "Doctor not found or not approved.";
    exit;
}

$doctor = mysqli_fetch_assoc($dres);

// ---------- 3. Fetch ONE Schedule Row for this Doctor ----------
$ssch_stmt = mysqli_prepare($conn, "SELECT * FROM schedule WHERE d_id = ? LIMIT 1");
mysqli_stmt_bind_param($ssch_stmt, "i", $doctor_id);
mysqli_stmt_execute($ssch_stmt);
$ssch_res = mysqli_stmt_get_result($ssch_stmt);
$schedule = mysqli_fetch_assoc($ssch_res);

// Build slots list from Day_Time1..Day_Time7
$timeSlots = [];
$sid       = 0;

if ($schedule) {
    $sid = (int)$schedule['s_id'];

    for ($i = 1; $i <= 7; $i++) {
        $field = "Day_Time" . $i;
        if (!empty($schedule[$field])) {
            $timeSlots[] = $schedule[$field];
        }
    }
}

// ---------- 4. Handle Form Submit ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_date = trim($_POST['booking_date'] ?? "");
    $booking_time = trim($_POST['booking_time'] ?? "");

    if (!$schedule || $sid === 0) {
        $error = "This doctor has no schedule set yet.";
    } elseif ($booking_date === "" || $booking_time === "") {
        $error = "Please select both booking date and time slot.";
    } else {
        $perm = "Pending";
        $sql  = "INSERT INTO appointment (booking_date, booking_time, permission, date, pid, sid)
                 VALUES (?, ?, ?, CURDATE(), ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            $error = "Error booking appointment (prepare failed): " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "sssii",
                $booking_date,
                $booking_time,
                $perm,
                $user_id,
                $sid
            );
            if (mysqli_stmt_execute($stmt)) {
                $success = "Appointment booked successfully. Status: Pending.";
            } else {
                $error = "Error booking appointment: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Appointment | Healthcare</title>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *{
            box-sizing:border-box;
            margin:0;
            padding:0;
        }
        body{
            font-family:"Segoe UI", Arial, sans-serif;
            background:linear-gradient(135deg,#0f172a,#1d4ed8);
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:20px;
        }
        .page-wrapper{
            width:100%;
            max-width:980px;
            display:grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
            gap:18px;
        }
        @media(max-width:850px){
            .page-wrapper{
                grid-template-columns:1fr;
            }
        }

        /* TOP BAR INSIDE CARD */
        .topbar{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:15px;
        }
        .topbar-title{
            font-size:18px;
            font-weight:600;
            color:#0f172a;
            display:flex;
            align-items:center;
            gap:8px;
        }
        .topbar-title span.badge{
            background:#dbeafe;
            color:#1d4ed8;
            border-radius:999px;
            padding:2px 8px;
            font-size:11px;
        }
        .topbar-links a{
            font-size:13px;
            color:#2563eb;
            text-decoration:none;
            margin-left:10px;
        }
        .topbar-links a:hover{
            text-decoration:underline;
        }

        /* CARDS */
        .card{
            background:#f9fafb;
            border-radius:14px;
            padding:16px 18px 18px;
            box-shadow:0 10px 25px rgba(15,23,42,0.35);
            border:1px solid rgba(148,163,184,0.3);
        }
        .card-light{
            background:#ffffff;
            box-shadow:0 8px 18px rgba(15,23,42,0.20);
        }

        .doctor-header{
            display:flex;
            align-items:center;
            gap:12px;
            margin-bottom:10px;
        }
        .doctor-avatar{
            width:48px;
            height:48px;
            border-radius:999px;
            background:linear-gradient(135deg,#22c55e,#16a34a);
            display:flex;
            align-items:center;
            justify-content:center;
            color:#fff;
            font-size:22px;
            font-weight:600;
        }
        .doctor-info h2{
            font-size:18px;
            margin-bottom:2px;
            color:#0f172a;
        }
        .doctor-info span.spec{
            font-size:13px;
            color:#6b7280;
        }
        .doctor-meta{
            margin-top:8px;
            font-size:13px;
            color:#374151;
            line-height:1.5;
        }

        .chip{
            display:inline-flex;
            align-items:center;
            gap:5px;
            padding:3px 9px;
            border-radius:999px;
            font-size:11px;
            background:#ecfdf5;
            color:#166534;
            margin-top:6px;
        }
        .chip i{
            font-size:10px;
        }

        .section-title{
            font-size:14px;
            font-weight:600;
            margin-top:10px;
            margin-bottom:3px;
            color:#111827;
        }
        .slots-list{
            margin-top:6px;
            padding-left:18px;
            font-size:12px;
            color:#4b5563;
            max-height:140px;
            overflow-y:auto;
        }
        .slots-list li{
            margin-bottom:2px;
        }

        /* FORM STYLES */
        h3.form-title{
            font-size:16px;
            font-weight:600;
            margin-bottom:5px;
            color:#0f172a;
        }
        .form-subtitle{
            font-size:12px;
            color:#6b7280;
            margin-bottom:10px;
        }
        label{
            display:block;
            margin-top:10px;
            margin-bottom:3px;
            font-size:13px;
            font-weight:600;
            color:#374151;
        }
        input[type="date"],
        select{
            width:100%;
            padding:8px 9px;
            border-radius:8px;
            border:1px solid #cbd5f5;
            font-size:13px;
            outline:none;
            transition:border 0.15s, box-shadow 0.15s;
            background:#f9fafb;
        }
        input[type="date"]:focus,
        select:focus{
            border-color:#2563eb;
            box-shadow:0 0 0 2px rgba(37,99,235,0.2);
            background:#ffffff;
        }

        .btn{
            margin-top:14px;
            width:100%;
            padding:9px 12px;
            border:none;
            border-radius:999px;
            font-size:14px;
            font-weight:600;
            cursor:pointer;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:6px;
            background:linear-gradient(135deg,#1d4ed8,#2563eb);
            color:#ffffff;
        }
        .btn:hover{
            background:linear-gradient(135deg,#1e40af,#1d4ed8);
        }

        .msg{
            margin-top:10px;
            padding:8px 9px;
            border-radius:8px;
            font-size:13px;
            display:flex;
            align-items:flex-start;
            gap:6px;
        }
        .msg i{
            margin-top:2px;
        }
        .success{
            background:#ecfdf5;
            color:#166534;
            border:1px solid #bbf7d0;
        }
        .error{
            background:#fef2f2;
            color:#b91c1c;
            border:1px solid #fecaca;
        }

        .no-schedule{
            margin-top:12px;
            font-size:13px;
            color:#b91c1c;
            background:#fef2f2;
            border-radius:8px;
            padding:8px 9px;
            border:1px solid #fecaca;
        }
    </style>
</head>
<body>

<div class="page-wrapper">

    <!-- LEFT: DOCTOR CARD -->
    <div class="card">
        <div class="topbar">
            <div class="topbar-title">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Book Appointment</span>
                <span class="badge">Patient Portal</span>
            </div>
            <div class="topbar-links">
                <a href="user_dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
                <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
        </div>

        <div class="doctor-header">
            <div class="doctor-avatar">
                <?php
                $initial = strtoupper(substr($doctor['f_name'], 0, 1));
                echo htmlspecialchars($initial);
                ?>
            </div>
            <div class="doctor-info">
                <h2>
                    <?php echo htmlspecialchars($doctor['f_name']." ".$doctor['l_name']); ?>
                </h2>
                <span class="spec">
                    <i class="fa-solid fa-user-doctor"></i>
                    <?php echo htmlspecialchars($doctor['specialist']); ?>
                </span>
                <div class="chip">
                    <i class="fa-solid fa-circle"></i> Online booking available
                </div>
            </div>
        </div>

        <div class="doctor-meta">
            <div>
                <i class="fa-solid fa-phone"></i>
                <strong>Contact:</strong>
                <?php echo htmlspecialchars($doctor['contact']); ?>
            </div>
            <div>
                <i class="fa-regular fa-envelope"></i>
                <strong>Email:</strong>
                <?php echo htmlspecialchars($doctor['email']); ?>
            </div>
        </div>

        <div style="margin-top:10px;">
            <div class="section-title">
                Weekly Schedule
            </div>
            <?php if (!$schedule || count($timeSlots) === 0): ?>
                <p style="font-size:13px;color:#9ca3af;">
                    This doctor has not set any available slots yet.
                </p>
            <?php else: ?>
                <ul class="slots-list">
                    <?php foreach ($timeSlots as $slot): ?>
                        <li><i class="fa-regular fa-clock"></i> <?php echo htmlspecialchars($slot); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <!-- RIGHT: BOOKING FORM -->
    <div class="card card-light">
        <h3 class="form-title">
            <i class="fa-solid fa-clipboard-list"></i> Appointment Details
        </h3>
        <div class="form-subtitle">
            Choose your preferred date and time slot. The doctor will approve or reschedule if required.
        </div>

        <?php if ($success): ?>
            <div class="msg success">
                <i class="fa-solid fa-circle-check"></i>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="msg error">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <?php if (!$schedule || count($timeSlots) === 0): ?>
            <div class="no-schedule">
                <i class="fa-solid fa-ban"></i>
                This doctor has not set any schedule yet. Please try again later or contact support.
            </div>
        <?php else: ?>
            <form method="post" action="">
                <label for="booking_date">Booking Date</label>
                <input type="date" id="booking_date" name="booking_date" required>

                <label for="booking_time">Time Slot</label>
                <select id="booking_time" name="booking_time" required>
                    <option value="">-- Select Time Slot --</option>
                    <?php foreach ($timeSlots as $slot): ?>
                        <option value="<?php echo htmlspecialchars($slot); ?>">
                            <?php echo htmlspecialchars($slot); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn">
                    <i class="fa-solid fa-check"></i>
                    Confirm Booking
                </button>
            </form>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
