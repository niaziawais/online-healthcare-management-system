<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php?role=admin");
    exit;
}

// counts
$doctor_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM doctor"))[0];
$user_count   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM user"))[0];
$app_count    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM appointment"))[0];

// doctors list
$doctors = mysqli_query($conn, "SELECT * FROM doctor ORDER BY date DESC");

// recent appointments (join)
$app_sql = "
    SELECT a.app_id, a.booking_date, a.booking_time, a.permission,
           u.f_name AS uf, u.l_name AS ul,
           d.f_name AS df, d.l_name AS dl
    FROM appointment a
    JOIN user u ON a.pid = u.id
    JOIN schedule s ON a.sid = s.s_id
    JOIN doctor d ON s.d_id = d.id
    ORDER BY a.app_id DESC
    LIMIT 20
";
$apps = mysqli_query($conn, $app_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Healthcare</title>
    <!-- Font Awesome for icons (optional but makes it look pro) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *{
            box-sizing:border-box;
            margin:0;
            padding:0;
        }
        body{
            font-family: "Segoe UI", Arial, sans-serif;
            background:linear-gradient(135deg,#1e3c72,#2a5298);
            min-height:100vh;
            display:flex;
        }

        /* SIDEBAR */
        .sidebar{
            width:230px;
            background:#111827;
            color:#e5e7eb;
            display:flex;
            flex-direction:column;
            padding:20px 15px;
        }
        .sidebar .logo{
            font-size:20px;
            font-weight:bold;
            margin-bottom:25px;
            display:flex;
            align-items:center;
            gap:8px;
        }
        .sidebar .logo i{
            color:#22c55e;
        }
        .sidebar .menu a{
            display:block;
            padding:10px 12px;
            margin-bottom:6px;
            border-radius:6px;
            color:#9ca3af;
            text-decoration:none;
            font-size:14px;
        }
        .sidebar .menu a.active,
        .sidebar .menu a:hover{
            background:#1f2937;
            color:#fff;
        }
        .sidebar .bottom{
            margin-top:auto;
            font-size:12px;
            color:#6b7280;
            border-top:1px solid #1f2937;
            padding-top:10px;
        }

        /* MAIN WRAPPER */
        .main{
            flex:1;
            display:flex;
            flex-direction:column;
            color:#111827;
        }

        /* TOP NAVBAR */
        .topbar{
            background:#ffffff;
            padding:12px 25px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            box-shadow:0 2px 4px rgba(15,23,42,0.12);
            position:sticky;
            top:0;
            z-index:10;
        }
        .topbar-title{
            font-size:18px;
            font-weight:600;
            display:flex;
            align-items:center;
            gap:8px;
            color:#111827;
        }
        .topbar-title span.badge-admin{
            background:#e0f2fe;
            color:#0369a1;
            font-size:11px;
            padding:3px 8px;
            border-radius:999px;
        }
        .topbar-right{
            display:flex;
            align-items:center;
            gap:10px;
            font-size:14px;
        }
        .topbar-right .email{
            color:#4b5563;
        }
        .topbar-right a.btn-logout{
            padding:7px 14px;
            border-radius:999px;
            border:none;
            text-decoration:none;
            font-size:13px;
            background:#ef4444;
            color:#fff;
        }
        .topbar-right a.btn-logout:hover{
            background:#dc2626;
        }

        /* CONTENT AREA */
        .content{
            padding:20px 25px 30px;
            max-width:1200px;
            margin:0 auto;
        }

        .section-header{
            display:flex;
            justify-content:space-between;
            align-items:flex-end;
            margin-bottom:12px;
        }
        .section-header h2{
            font-size:20px;
            font-weight:600;
            color:#111827;
        }
        .section-header p{
            font-size:13px;
            color:#6b7280;
        }

        /* STATS CARDS */
        .stats-grid{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
            gap:15px;
            margin-bottom:25px;
        }
        .stat-card{
            background:#ffffff;
            border-radius:12px;
            padding:14px 15px;
            box-shadow:0 4px 10px rgba(15,23,42,0.08);
            display:flex;
            justify-content:space-between;
            align-items:center;
        }
        .stat-info h3{
            font-size:13px;
            text-transform:uppercase;
            color:#6b7280;
            letter-spacing:0.03em;
            margin-bottom:5px;
        }
        .stat-info .value{
            font-size:24px;
            font-weight:600;
            color:#111827;
        }
        .stat-icon{
            width:40px;
            height:40px;
            border-radius:999px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:18px;
            color:#fff;
        }
        .bg-blue{ background:#3b82f6; }
        .bg-emerald{ background:#10b981; }
        .bg-purple{ background:#8b5cf6; }

        /* TABLES */
        .card{
            background:#ffffff;
            border-radius:12px;
            box-shadow:0 4px 14px rgba(15,23,42,0.08);
            padding:15px 15px 5px;
            margin-bottom:22px;
        }
        .card h3{
            font-size:16px;
            margin-bottom:5px;
            color:#111827;
        }
        .card small{
            color:#6b7280;
            font-size:12px;
        }
        .table-wrapper{
            margin-top:10px;
            overflow-x:auto;
        }
        table{
            width:100%;
            border-collapse:collapse;
            font-size:13px;
        }
        thead{
            background:#f3f4f6;
        }
        th, td{
            padding:8px 10px;
            text-align:left;
            border-bottom:1px solid #e5e7eb;
            white-space:nowrap;
        }
        tbody tr:nth-child(even){
            background:#f9fafb;
        }
        tbody tr:hover{
            background:#eff6ff;
        }

        /* BADGES */
        .badge{
            padding:3px 9px;
            border-radius:999px;
            font-size:11px;
            display:inline-block;
            font-weight:500;
        }
        .badge-approved{
            background:#dcfce7;
            color:#166534;
        }
        .badge-pending{
            background:#fef9c3;
            color:#854d0e;
        }
        .badge-other{
            background:#e5e7eb;
            color:#374151;
        }

        /* BUTTON LINKS */
        .btn-link{
            display:inline-block;
            padding:4px 9px;
            border-radius:999px;
            font-size:11px;
            text-decoration:none;
            margin-right:4px;
            color:#fff;
        }
        .btn-approve{ background:#16a34a; }
        .btn-pending{ background:#f59e0b; }
        .btn-cancel{ background:#dc2626; }
        .btn-link:hover{
            opacity:0.9;
        }

        @media(max-width:768px){
            body{
                flex-direction:column;
            }
            .sidebar{
                width:100%;
                flex-direction:row;
                align-items:center;
                justify-content:space-between;
            }
            .sidebar .menu{
                display:flex;
                gap:5px;
            }
            .sidebar .bottom{
                display:none;
            }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div>
        <div class="logo">
            <i class="fa-solid fa-stethoscope"></i>
            <span>HealthCare Admin</span>
        </div>
        <div class="menu">
            <a href="admindashboard.php" class="active"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <!-- Agar baad me alag pages banao to yahan add kar sakte ho -->
            <!-- <a href="#"><i class="fa-solid fa-user-doctor"></i> Doctors</a> -->
            <!-- <a href="#"><i class="fa-solid fa-users"></i> Patients</a> -->
        </div>
    </div>
    <div class="bottom">
        &copy; <?php echo date("Y"); ?> Healthcare System
    </div>
</div>

<!-- MAIN AREA -->
<div class="main">

    <!-- TOP BAR -->
    <div class="topbar">
        <div class="topbar-title">
            <i class="fa-solid fa-gauge-high"></i>
            <span>Admin Dashboard</span>
            <span class="badge-admin">Super Admin</span>
        </div>
        <div class="topbar-right">
            <span class="email">
                <i class="fa-regular fa-envelope"></i>
                <?php echo htmlspecialchars($_SESSION['admin_email']); ?>
            </span>
            <a href="logout.php" class="btn-logout">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

        <!-- STATS -->
        <div class="section-header">
            <div>
                <h2>Overview</h2>
                <p>Quick summary of doctors, patients and appointments.</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Doctors</h3>
                    <div class="value"><?php echo $doctor_count; ?></div>
                </div>
                <div class="stat-icon bg-blue">
                    <i class="fa-solid fa-user-doctor"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Patients</h3>
                    <div class="value"><?php echo $user_count; ?></div>
                </div>
                <div class="stat-icon bg-emerald">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Appointments</h3>
                    <div class="value"><?php echo $app_count; ?></div>
                </div>
                <div class="stat-icon bg-purple">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
            </div>
        </div>

        <!-- MANAGE DOCTORS -->
        <div class="card">
            <div class="section-header">
                <div>
                    <h3>Manage Doctors</h3>
                    <small>Approve or set doctors as pending. Newly registered doctors will appear here.</small>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Specialist</th>
                        <th>Email</th>
                        <th>Permission</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($doctors) == 0): ?>
                        <tr><td colspan="6">No doctors found.</td></tr>
                    <?php else: ?>
                        <?php while($d = mysqli_fetch_assoc($doctors)): ?>
                            <tr>
                                <td><?php echo $d['id']; ?></td>
                                <td><?php echo htmlspecialchars($d['f_name']." ".$d['l_name']); ?></td>
                                <td><?php echo htmlspecialchars($d['specialist']); ?></td>
                                <td><?php echo htmlspecialchars($d['email']); ?></td>
                                <td>
                                    <?php
                                    $perm = $d['permission'];
                                    $class = 'badge-other';
                                    if ($perm == 'Approved') $class = 'badge-approved';
                                    elseif ($perm == 'Pending') $class = 'badge-pending';
                                    ?>
                                    <span class="badge <?php echo $class; ?>">
                                        <?php echo htmlspecialchars($perm); ?>
                                    </span>
                                </td>
                                <td>
                                    <a class="btn-link btn-approve"
                                       href="toggle_doctor_status.php?id=<?php echo $d['id']; ?>&status=Approved"
                                       onclick="return confirm('Approve this doctor?');">
                                        <i class="fa-solid fa-check"></i> Approve
                                    </a>
                                    <a class="btn-link btn-pending"
                                       href="toggle_doctor_status.php?id=<?php echo $d['id']; ?>&status=Pending"
                                       onclick="return confirm('Set this doctor as Pending?');">
                                        <i class="fa-solid fa-clock"></i> Pending
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RECENT APPOINTMENTS -->
        <div class="card">
            <div class="section-header">
                <div>
                    <h3>Recent Appointments</h3>
                    <small>Last 20 appointment records across system.</small>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Booking Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($apps) == 0): ?>
                        <tr><td colspan="6">No appointments found.</td></tr>
                    <?php else: ?>
                        <?php while($a = mysqli_fetch_assoc($apps)): ?>
                            <tr>
                                <td><?php echo $a['app_id']; ?></td>
                                <td><?php echo htmlspecialchars($a['uf']." ".$a['ul']); ?></td>
                                <td><?php echo htmlspecialchars($a['df']." ".$a['dl']); ?></td>
                                <td><?php echo htmlspecialchars($a['booking_date']); ?></td>
                                <td><?php echo htmlspecialchars($a['booking_time']); ?></td>
                                <td>
                                    <?php
                                    $perm = $a['permission'];
                                    $class = 'badge-other';
                                    if ($perm == 'Approved') $class = 'badge-approved';
                                    elseif ($perm == 'Pending') $class = 'badge-pending';
                                    elseif ($perm == 'Canceled') $class = 'badge-other';
                                    ?>
                                    <span class="badge <?php echo $class; ?>">
                                        <?php echo htmlspecialchars($perm); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /content -->
</div><!-- /main -->

</body>
</html>
