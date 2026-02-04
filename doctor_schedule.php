<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php?role=doctor");
    exit;
}

$doctor_id   = (int)$_SESSION['doctor_id'];
$doctor_name = $_SESSION['doctor_name'] ?? "";

$success = "";
$error   = "";

// Default values (in case no schedule exists yet)
$schedule_id = null;
$Day_Time1 = $Day_Time2 = $Day_Time3 = $Day_Time4 = "";
$Day_Time5 = $Day_Time6 = $Day_Time7 = "";

// ---------- 1. LOAD CURRENT SCHEDULE (IF ANY) ----------
$load_sql = "SELECT * FROM schedule WHERE d_id = ? LIMIT 1";
$load_stmt = mysqli_prepare($conn, $load_sql);
mysqli_stmt_bind_param($load_stmt, "i", $doctor_id);
mysqli_stmt_execute($load_stmt);
$load_res = mysqli_stmt_get_result($load_stmt);

if ($row = mysqli_fetch_assoc($load_res)) {
    $schedule_id = (int)$row['s_id'];
    $Day_Time1 = $row['Day_Time1'];
    $Day_Time2 = $row['Day_Time2'];
    $Day_Time3 = $row['Day_Time3'];
    $Day_Time4 = $row['Day_Time4'];
    $Day_Time5 = $row['Day_Time5'];
    $Day_Time6 = $row['Day_Time6'];
    $Day_Time7 = $row['Day_Time7'];
}

// ---------- 2. HANDLE FORM SUBMIT ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get values from form (empty allowed)
    $Day_Time1 = trim($_POST['Day_Time1'] ?? "");
    $Day_Time2 = trim($_POST['Day_Time2'] ?? "");
    $Day_Time3 = trim($_POST['Day_Time3'] ?? "");
    $Day_Time4 = trim($_POST['Day_Time4'] ?? "");
    $Day_Time5 = trim($_POST['Day_Time5'] ?? "");
    $Day_Time6 = trim($_POST['Day_Time6'] ?? "");
    $Day_Time7 = trim($_POST['Day_Time7'] ?? "");

    // at least one slot should not be empty
    if (
        $Day_Time1 === "" &&
        $Day_Time2 === "" &&
        $Day_Time3 === "" &&
        $Day_Time4 === "" &&
        $Day_Time5 === "" &&
        $Day_Time6 === "" &&
        $Day_Time7 === ""
    ) {
        $error = "Please add at least one day & time slot.";
    } else {

        // If schedule already exists → UPDATE
        if ($schedule_id !== null) {
            $upd_sql = "
                UPDATE schedule
                SET Day_Time1 = ?, Day_Time2 = ?, Day_Time3 = ?, Day_Time4 = ?,
                    Day_Time5 = ?, Day_Time6 = ?, Day_Time7 = ?
                WHERE s_id = ? AND d_id = ?
                LIMIT 1
            ";
            $upd_stmt = mysqli_prepare($conn, $upd_sql);
            mysqli_stmt_bind_param(
                $upd_stmt,
                "sssssssii",
                $Day_Time1,
                $Day_Time2,
                $Day_Time3,
                $Day_Time4,
                $Day_Time5,
                $Day_Time6,
                $Day_Time7,
                $schedule_id,
                $doctor_id
            );

            if (mysqli_stmt_execute($upd_stmt)) {
                $success = "Schedule updated successfully.";
            } else {
                $error = "Error updating schedule: " . mysqli_error($conn);
            }

        } else {
            // No schedule yet → INSERT NEW
            $ins_sql = "
                INSERT INTO schedule
                    (Day_Time1, Day_Time2, Day_Time3, Day_Time4,
                     Day_Time5, Day_Time6, Day_Time7, d_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $ins_stmt = mysqli_prepare($conn, $ins_sql);
            mysqli_stmt_bind_param(
                $ins_stmt,
                "sssssssi",
                $Day_Time1,
                $Day_Time2,
                $Day_Time3,
                $Day_Time4,
                $Day_Time5,
                $Day_Time6,
                $Day_Time7,
                $doctor_id
            );

            if (mysqli_stmt_execute($ins_stmt)) {
                $success     = "Schedule created successfully.";
                $schedule_id = mysqli_insert_id($conn);
            } else {
                $error = "Error creating schedule: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Schedule | Doctor</title>
    <!-- Font Awesome -->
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
            background:linear-gradient(135deg,#0f172a,#1d4ed8);
            min-height:100vh;
            display:flex;
            justify-content:center;
            align-items:flex-start;
            padding:24px;
        }
        .page-wrapper{
            width:100%;
            max-width:800px;
        }

        /* TOP BAR */
        .topbar{
            background:rgba(15,23,42,0.95);
            color:#e5e7eb;
            border-radius:14px;
            padding:10px 16px;
            display:flex;
            justify-content:space-between;
            align-items:center;
            box-shadow:0 14px 30px rgba(15,23,42,0.6);
            border:1px solid rgba(148,163,184,0.4);
            margin-bottom:16px;
        }
        .topbar-left{
            display:flex;
            align-items:center;
            gap:10px;
        }
        .topbar-left i{
            font-size:18px;
        }
        .topbar-title{
            font-size:17px;
            font-weight:600;
        }
        .topbar-sub{
            font-size:11px;
            color:#9ca3af;
        }
        .topbar-right{
            display:flex;
            align-items:center;
            gap:10px;
            font-size:13px;
        }
        .topbar-right span{
            display:flex;
            align-items:center;
            gap:6px;
        }
        .topbar-right a{
            color:#bfdbfe;
            text-decoration:none;
            font-size:13px;
            display:inline-flex;
            align-items:center;
            gap:5px;
            padding:5px 10px;
            border-radius:999px;
            border:1px solid transparent;
        }
        .topbar-right a:hover{
            border-color:#60a5fa;
            background:rgba(15,23,42,0.7);
        }

        /* CARD */
        .card{
            background:#f9fafb;
            border-radius:14px;
            padding:20px 20px 18px;
            box-shadow:0 12px 28px rgba(15,23,42,0.45);
            border:1px solid rgba(148,163,184,0.45);
        }
        .card-header{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:8px;
        }
        .card-title{
            font-size:16px;
            font-weight:600;
            color:#111827;
            display:flex;
            align-items:center;
            gap:8px;
        }
        .card-title i{
            color:#2563eb;
        }
        .tag{
            font-size:11px;
            padding:2px 8px;
            border-radius:999px;
            background:#dbeafe;
            color:#1d4ed8;
        }
        .note{
            font-size:12px;
            color:#6b7280;
            margin-bottom:12px;
            line-height:1.5;
        }

        /* FORM */
        form label{
            display:block;
            margin-top:10px;
            font-weight:600;
            font-size:13px;
            color:#111827;
        }
        form small{
            font-size:11px;
            color:#6b7280;
        }
        .day-row{
            display:flex;
            align-items:center;
            gap:10px;
            margin-top:8px;
        }
        .day-label-pill{
            min-width:80px;
            font-size:11px;
            padding:6px 10px;
            border-radius:999px;
            background:#111827;
            color:#e5e7eb;
            display:inline-flex;
            align-items:center;
            gap:6px;
            justify-content:center;
        }
        .day-label-pill i{
            font-size:11px;
        }
        input[type="text"]{
            flex:1;
            padding:8px 10px;
            border-radius:8px;
            border:1px solid #d1d5db;
            font-size:13px;
            outline:none;
            transition:all .15s ease;
            background:#ffffff;
        }
        input[type="text"]:focus{
            border-color:#2563eb;
            box-shadow:0 0 0 1px #bfdbfe;
        }

        .btn{
            margin-top:16px;
            padding:10px 16px;
            border:none;
            border-radius:999px;
            background:#2563eb;
            color:#fff;
            cursor:pointer;
            font-size:14px;
            display:inline-flex;
            align-items:center;
            gap:8px;
        }
        .btn i{
            font-size:13px;
        }
        .btn:hover{
            background:#1d4ed8;
        }

        .msg{
            margin-top:10px;
            padding:9px 10px;
            border-radius:10px;
            font-size:13px;
            display:flex;
            align-items:flex-start;
            gap:8px;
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
        .msg i{
            margin-top:2px;
        }
    </style>
</head>
<body>

<div class="page-wrapper">
    <!-- TOP BAR -->
    <div class="topbar">
        <div class="topbar-left">
            <i class="fa-regular fa-calendar-check"></i>
            <div>
                <div class="topbar-title">Manage Weekly Schedule</div>
                <div class="topbar-sub">Set your available days & time slots for patient appointments</div>
            </div>
        </div>
        <div class="topbar-right">
            <span>
                <i class="fa-regular fa-user"></i>
                <?php echo htmlspecialchars($doctor_name); ?>
            </span>
            <a href="doctor_dashboard.php">
                <i class="fa-solid fa-gauge"></i> Dashboard
            </a>
            <a href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>
    </div>

    <!-- MAIN CARD -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <i class="fa-solid fa-clock"></i>
                Your Weekly Availability
            </div>
            <span class="tag">
                <?php echo ($schedule_id !== null) ? "Editing Existing Schedule" : "New Schedule"; ?>
            </span>
        </div>
        <p class="note">
            Please enter your available time for each day.  
            Example: <strong>Saturday 9:00 AM To 9:00 PM</strong><br>
            You can leave some days empty if you are not available on those days.
        </p>

        <?php if ($success): ?>
            <div class="msg success">
                <i class="fa-regular fa-circle-check"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="msg error">
                <i class="fa-regular fa-circle-xmark"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <label>Weekly Slots</label>
            <small>Tip: Keep the format consistent so it looks clear to patients on the booking page.</small>

            <div class="day-row">
                <span class="day-label-pill">
                    <i class="fa-regular fa-calendar"></i> Saturday
                </span>
                <input type="text" name="Day_Time1"
                       value="<?php echo htmlspecialchars($Day_Time1); ?>"
                       placeholder="Saturday 9:00 AM To 9:00 PM">
            </div>

            <div class="day-row">
                <span class="day-label-pill">
                    <i class="fa-regular fa-calendar"></i> Sunday
                </span>
                <input type="text" name="Day_Time2"
                       value="<?php echo htmlspecialchars($Day_Time2); ?>"
                       placeholder="Sunday 9:00 AM To 9:00 PM">
            </div>

            <div class="day-row">
                <span class="day-label-pill">
                    <i class="fa-regular fa-calendar"></i> Monday
                </span>
                <input type="text" name="Day_Time3"
                       value="<?php echo htmlspecialchars($Day_Time3); ?>"
                       placeholder="Monday 9:00 AM To 9:00 PM">
            </div>

            <div class="day-row">
                <span class="day-label-pill">
                    <i class="fa-regular fa-calendar"></i> Tuesday
                </span>
                <input type="text" name="Day_Time4"
                       value="<?php echo htmlspecialchars($Day_Time4); ?>"
                       placeholder="Tuesday 9:00 AM To 9:00 PM">
            </div>

            <div class="day-row">
                <span class="day-label-pill">
                    <i class="fa-regular fa-calendar"></i> Wednesday
                </span>
                <input type="text" name="Day_Time5"
                       value="<?php echo htmlspecialchars($Day_Time5); ?>"
                       placeholder="Wednesday 9:00 AM To 9:00 PM">
            </div>

            <div class="day-row">
                <span class="day-label-pill">
                    <i class="fa-regular fa-calendar"></i> Thursday
                </span>
                <input type="text" name="Day_Time6"
                       value="<?php echo htmlspecialchars($Day_Time6); ?>"
                       placeholder="Thursday 9:00 AM To 9:00 PM">
            </div>

            <div class="day-row">
                <span class="day-label-pill">
                    <i class="fa-regular fa-calendar"></i> Friday
                </span>
                <input type="text" name="Day_Time7"
                       value="<?php echo htmlspecialchars($Day_Time7); ?>"
                       placeholder="Friday 9:00 AM To 9:00 PM">
            </div>

            <button type="submit" class="btn">
                <i class="fa-regular fa-floppy-disk"></i>
                <?php echo ($schedule_id !== null) ? "Update Schedule" : "Save Schedule"; ?>
            </button>
        </form>
    </div>
</div>

</body>
</html>
