<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php?role=doctor");
    exit;
}

$doctor_id   = (int)$_SESSION['doctor_id'];
$doctor_name = $_SESSION['doctor_name'] ?? "";

// ---------- 1. Fetch Doctor Info (Safe Query) ----------
$doc_sql  = "SELECT * FROM doctor WHERE id = ? LIMIT 1";
$doc_stmt = mysqli_prepare($conn, $doc_sql);
mysqli_stmt_bind_param($doc_stmt, "i", $doctor_id);
mysqli_stmt_execute($doc_stmt);
$doc_res = mysqli_stmt_get_result($doc_stmt);

if (mysqli_num_rows($doc_res) === 0) {
    echo "Doctor not found.";
    exit;
}

$doc = mysqli_fetch_assoc($doc_res);

// ---------- 2. Fetch Appointments of this Doctor ----------
$app_sql = "
    SELECT a.app_id,
           a.booking_date,
           a.booking_time,
           a.permission,
           u.f_name AS uf,
           u.l_name AS ul
    FROM appointment a
    JOIN schedule s ON a.sid = s.s_id
    JOIN user u     ON a.pid = u.id
    WHERE s.d_id = ?
    ORDER BY a.app_id DESC
";
$app_stmt = mysqli_prepare($conn, $app_sql);
mysqli_stmt_bind_param($app_stmt, "i", $doctor_id);
mysqli_stmt_execute($app_stmt);
$apps = mysqli_stmt_get_result($app_stmt);

// ---------- 3. Fetch Schedule Summary for this Doctor ----------
$sch_sql = "SELECT * FROM schedule WHERE d_id = ?";
$sch_stmt = mysqli_prepare($conn, $sch_sql);
mysqli_stmt_bind_param($sch_stmt, "i", $doctor_id);
mysqli_stmt_execute($sch_stmt);
$sch_res = mysqli_stmt_get_result($sch_stmt);

$schedules = [];
while ($row = mysqli_fetch_assoc($sch_res)) {
    $schedules[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Dashboard | Healthcare</title>
    <!-- Font Awesome Icons -->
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
            align-items:flex-start;
            justify-content:center;
            padding:20px;
        }
        .page-wrapper{
            width:100%;
            max-width:1150px;
            display:flex;
            flex-direction:column;
            gap:18px;
        }

        /* TOP NAV BAR */
        .topbar{
            background:rgba(15,23,42,0.9);
            color:#e5e7eb;
            border-radius:14px;
            padding:10px 16px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            box-shadow:0 14px 30px rgba(15,23,42,0.6);
            border:1px solid rgba(148,163,184,0.4);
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
        .topbar-badge{
            font-size:11px;
            padding:2px 8px;
            border-radius:999px;
            background:rgba(37,99,235,0.2);
            color:#bfdbfe;
        }
        .topbar-right{
            display:flex;
            align-items:center;
            gap:12px;
            font-size:13px;
        }
        .topbar-right span.name{
            color:#e5e7eb;
        }
        .topbar-right a{
            color:#bfdbfe;
            text-decoration:none;
            font-size:13px;
            display:inline-flex;
            align-items:center;
            gap:5px;
            padding:5px 9px;
            border-radius:999px;
            border:1px solid transparent;
        }
        .topbar-right a:hover{
            border-color:#60a5fa;
            background:rgba(15,23,42,0.7);
        }

        /* GRID LAYOUT - main content */
        .grid{
            display:grid;
            grid-template-columns: minmax(0,0.9fr) minmax(0,1.1fr);
            gap:16px;
        }
        @media(max-width:960px){
            .grid{
                grid-template-columns:1fr;
            }
        }

        .card{
            background:#f9fafb;
            border-radius:14px;
            padding:16px 18px 18px;
            box-shadow:0 10px 25px rgba(15,23,42,0.35);
            border:1px solid rgba(148,163,184,0.35);
        }
        .card-light{
            background:#ffffff;
            box-shadow:0 8px 18px rgba(15,23,42,0.25);
        }

        .card-title{
            font-size:15px;
            font-weight:600;
            color:#111827;
            margin-bottom:8px;
            display:flex;
            align-items:center;
            gap:6px;
        }
        .card-title i{
            color:#2563eb;
        }
        .muted{
            font-size:12px;
            color:#6b7280;
        }

        /* PROFILE CARD */
        .profile-header{
            display:flex;
            align-items:center;
            gap:12px;
            margin-bottom:10px;
        }
        .avatar{
            width:50px;
            height:50px;
            border-radius:999px;
            background:linear-gradient(135deg,#22c55e,#16a34a);
            display:flex;
            align-items:center;
            justify-content:center;
            color:#fff;
            font-size:22px;
            font-weight:600;
        }
        .profile-main h2{
            font-size:18px;
            color:#0f172a;
            margin-bottom:2px;
        }
        .profile-main .spec{
            font-size:13px;
            color:#6b7280;
        }
        .pill{
            display:inline-flex;
            align-items:center;
            gap:4px;
            margin-top:6px;
            padding:3px 9px;
            border-radius:999px;
            font-size:11px;
            background:#ecfdf5;
            color:#166534;
        }
        .profile-details{
            margin-top:10px;
            font-size:13px;
            color:#374151;
            line-height:1.5;
        }

        /* SCHEDULE TABLE */
        table{
            width:100%;
            border-collapse:collapse;
            background:#ffffff;
            border-radius:12px;
            overflow:hidden;
            margin-top:8px;
            box-shadow:0 4px 12px rgba(15,23,42,0.12);
        }
        th, td{
            padding:8px 9px;
            border-bottom:1px solid #e5e7eb;
            font-size:13px;
            vertical-align:top;
        }
        th{
            background:#f3f4f6;
            text-align:left;
            color:#111827;
            font-weight:600;
        }
        tr:nth-child(even) td{
            background:#f9fafb;
        }
        ul.slot-list{
            margin:0;
            padding-left:16px;
        }
        ul.slot-list li{
            font-size:12px;
            color:#374151;
            margin-bottom:1px;
        }

        .btn-small{
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:6px 10px;
            border-radius:999px;
            border:none;
            text-decoration:none;
            background:#2563eb;
            color:#ffffff;
            font-size:12px;
            margin-top:6px;
        }
        .btn-small:hover{
            background:#1d4ed8;
        }

        /* BADGES */
        .badge{
            padding:3px 8px;
            border-radius:999px;
            font-size:11px;
            color:#fff;
            display:inline-block;
        }
        .badge-pending{ background:#f59e0b; }
        .badge-approved{ background:#22c55e; }
        .badge-other{ background:#6b7280; }

        /* Appointment action buttons */
        .btn-link{
            font-size:11px;
            padding:4px 7px;
            border-radius:999px;
            text-decoration:none;
            color:#fff;
            display:inline-flex;
            align-items:center;
            gap:4px;
            margin-right:4px;
        }
        .btn-approve{ background:#16a34a; }
        .btn-pending{ background:#f59e0b; }
        .btn-cancel{  background:#dc2626; }
        .btn-link:hover{
            opacity:0.9;
        }

        /* APPOINTMENTS TITLE */
        .section-heading{
            margin-top:2px;
            margin-bottom:6px;
            font-size:15px;
            font-weight:600;
            color:#111827;
            display:flex;
            align-items:center;
            gap:6px;
        }
        .section-heading i{
            color:#0ea5e9;
        }
        .empty-row{
            font-size:13px;
            color:#6b7280;
            text-align:center;
        }
    </style>
</head>
<body>

<div class="page-wrapper">
    <!-- TOP BAR -->
    <div class="topbar">
        <div class="topbar-left">
            <i class="fa-solid fa-stethoscope"></i>
            <div>
                <div class="topbar-title">Doctor Dashboard</div>
                <div class="topbar-badge">Healthcare Management Panel</div>
            </div>
        </div>
        <div class="topbar-right">
            <span class="name">
                <i class="fa-regular fa-user"></i>
                <?php echo htmlspecialchars($doctor_name); ?>
            </span>
            <a href="doctor_schedule.php">
                <i class="fa-regular fa-calendar-check"></i> Manage Schedule
            </a>
            <a href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>
    </div>

    <!-- MAIN GRID -->
    <div class="grid">
        <!-- LEFT COLUMN: PROFILE + SCHEDULE -->
        <div class="card">
            <!-- Profile -->
            <div class="card-title">
                <i class="fa-solid fa-id-card-clip"></i> Profile
            </div>

            <div class="profile-header">
                <div class="avatar">
                    <?php
                    $initial = strtoupper(substr($doc['f_name'], 0, 1));
                    echo htmlspecialchars($initial);
                    ?>
                </div>
                <div class="profile-main">
                    <h2><?php echo htmlspecialchars($doc['f_name']." ".$doc['l_name']); ?></h2>
                    <div class="spec">
                        <i class="fa-solid fa-user-doctor"></i>
                        <?php echo htmlspecialchars($doc['specialist']); ?>
                    </div>
                    <div class="pill">
                        <i class="fa-solid fa-circle"></i>
                        <?php echo htmlspecialchars($doc['permission']); ?>
                    </div>
                </div>
            </div>

            <div class="profile-details">
                <div>
                    <i class="fa-regular fa-envelope"></i>
                    <strong>Email:</strong> <?php echo htmlspecialchars($doc['email']); ?>
                </div>
                <div>
                    <i class="fa-solid fa-phone"></i>
                    <strong>Contact:</strong> <?php echo htmlspecialchars($doc['contact']); ?>
                </div>
                <div>
                    <i class="fa-regular fa-calendar-days"></i>
                    <strong>Registered:</strong> <?php echo htmlspecialchars($doc['date']); ?>
                </div>
            </div>

            <!-- Schedule Summary -->
            <div style="margin-top:16px;">
                <div class="card-title">
                    <i class="fa-regular fa-calendar"></i> My Schedule
                </div>

                <?php if (count($schedules) === 0): ?>
                    <p class="muted">
                        You have not set any schedule yet.
                        <br>
                        <a href="doctor_schedule.php" class="btn-small">
                            <i class="fa-solid fa-plus"></i> Create / Update Schedule
                        </a>
                    </p>
                <?php else: ?>
                    <p class="muted">
                        Below are your current schedule slots.
                        To change them, click:
                        <a href="doctor_schedule.php" class="btn-small">
                            <i class="fa-regular fa-calendar-check"></i> Manage Schedule
                        </a>
                    </p>
                    <table>
                        <tr>
                            <th>Schedule ID</th>
                            <th>Weekly Slots</th>
                        </tr>
                        <?php foreach ($schedules as $sch): ?>
                            <tr>
                                <td>#<?php echo (int)$sch['s_id']; ?></td>
                                <td>
                                    <ul class="slot-list">
                                        <?php
                                        for ($i = 1; $i <= 7; $i++) {
                                            $field = "Day_Time".$i;
                                            if (!empty($sch[$field])) {
                                                echo "<li><i class='fa-regular fa-clock'></i> "
                                                     .htmlspecialchars($sch[$field])."</li>";
                                            }
                                        }
                                        ?>
                                    </ul>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT COLUMN: APPOINTMENTS -->
        <div class="card card-light">
            <div class="section-heading">
                <i class="fa-solid fa-clipboard-list"></i> My Appointments
            </div>
            <p class="muted" style="margin-bottom:8px;">
                Review your patient bookings and update their status (Approved / Pending / Canceled).
            </p>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Patient</th>
                    <th>Booking Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Change Status</th>
                </tr>
                <?php if (mysqli_num_rows($apps) == 0): ?>
                    <tr>
                        <td colspan="6" class="empty-row">
                            <i class="fa-regular fa-calendar-xmark"></i>
                            No appointments yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php while($a = mysqli_fetch_assoc($apps)): ?>
                        <tr>
                            <td><?php echo (int)$a['app_id']; ?></td>
                            <td><?php echo htmlspecialchars($a['uf']." ".$a['ul']); ?></td>
                            <td><?php echo htmlspecialchars($a['booking_date']); ?></td>
                            <td><?php echo htmlspecialchars($a['booking_time']); ?></td>
                            <td>
                                <?php
                                $perm  = $a['permission'];
                                $class = 'badge-other';
                                if ($perm === 'Approved')  $class = 'badge-approved';
                                elseif ($perm === 'Pending')  $class = 'badge-pending';
                                elseif ($perm === 'Canceled') $class = 'badge-other';
                                ?>
                                <span class="badge <?php echo $class; ?>">
                                    <?php echo htmlspecialchars($perm); ?>
                                </span>
                            </td>
                            <td>
                                <a class="btn-link btn-approve"
                                   href="update_appointment_status.php?app_id=<?php echo (int)$a['app_id']; ?>&status=Approved"
                                   onclick="return confirm('Approve this appointment?');">
                                    <i class="fa-solid fa-check"></i> Approve
                                </a>

                                <a class="btn-link btn-pending"
                                   href="update_appointment_status.php?app_id=<?php echo (int)$a['app_id']; ?>&status=Pending"
                                   onclick="return confirm('Mark as Pending?');">
                                    <i class="fa-solid fa-clock-rotate-left"></i> Pending
                                </a>

                                <a class="btn-link btn-cancel"
                                   href="update_appointment_status.php?app_id=<?php echo (int)$a['app_id']; ?>&status=Canceled"
                                   onclick="return confirm('Cancel this appointment?');">
                                    <i class="fa-solid fa-xmark"></i> Cancel
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

</body>
</html>
