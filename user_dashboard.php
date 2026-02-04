<?php
session_start();
require_once "config.php";

// 1. Auth check for user (patient)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?role=user");
    exit;
}

$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? "";

// 2. Fetch user info
$u_sql  = "SELECT * FROM user WHERE id = ? LIMIT 1";
$u_stmt = mysqli_prepare($conn, $u_sql);
mysqli_stmt_bind_param($u_stmt, "i", $user_id);
mysqli_stmt_execute($u_stmt);
$u_res = mysqli_stmt_get_result($u_stmt);

if (mysqli_num_rows($u_res) === 0) {
    echo "User not found.";
    exit;
}
$user = mysqli_fetch_assoc($u_res);

// 3. Fetch approved doctors list
$doc_sql = "SELECT id, f_name, l_name, specialist, email, contact 
            FROM doctor 
            WHERE permission='Approved' 
            ORDER BY specialist, f_name";
$docs    = mysqli_query($conn, $doc_sql);

// 4. Fetch user's appointments
$app_sql = "
    SELECT a.app_id,
           a.booking_date,
           a.booking_time,
           a.permission,
           d.f_name AS df,
           d.l_name AS dl,
           d.specialist
    FROM appointment a
    JOIN schedule s ON a.sid = s.s_id
    JOIN doctor   d ON s.d_id = d.id
    WHERE a.pid = ?
    ORDER BY a.app_id DESC
";
$app_stmt = mysqli_prepare($conn, $app_sql);
mysqli_stmt_bind_param($app_stmt, "i", $user_id);
mysqli_stmt_execute($app_stmt);
$apps = mysqli_stmt_get_result($app_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Dashboard</title>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{
            font-family:"Segoe UI", Arial, sans-serif;
            background:#020617;
            color:#e5e7eb;
        }
        .header{
            background:linear-gradient(90deg,#2563eb,#22c55e);
            padding:14px 26px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            box-shadow:0 8px 20px rgba(15,23,42,0.6);
        }
        .header-left{
            display:flex;
            align-items:center;
            gap:10px;
            font-size:18px;
            font-weight:600;
            color:#f9fafb;
        }
        .header-left i{
            font-size:20px;
        }
        .header-right{
            font-size:13px;
        }
        .header-right span{
            margin-right:10px;
            color:#e0f2fe;
        }
        .header-right a{
            color:#0f172a;
            background:#f9fafb;
            padding:6px 10px;
            border-radius:999px;
            text-decoration:none;
            font-weight:600;
            font-size:12px;
        }
        .header-right a:hover{
            background:#e5e7eb;
        }

        .page{
            max-width:1100px;
            margin:18px auto 26px;
            padding:0 16px;
        }
        .grid{
            display:grid;
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.2fr);
            gap:18px;
        }
        @media(max-width:900px){
            .grid{
                grid-template-columns:1fr;
            }
        }

        .card{
            background:rgba(15,23,42,0.96);
            border-radius:14px;
            padding:16px 18px;
            box-shadow:0 10px 26px rgba(15,23,42,0.9);
            border:1px solid rgba(148,163,184,0.4);
        }
        .card h3{
            font-size:16px;
            margin-bottom:8px;
            color:#f9fafb;
            display:flex;
            align-items:center;
            gap:8px;
        }
        .card h3 i{
            color:#38bdf8;
        }
        .muted{
            font-size:12px;
            color:#9ca3af;
            margin-bottom:8px;
        }

        .profile p{
            font-size:13px;
            margin:3px 0;
        }
        .tag{
            display:inline-block;
            margin-top:6px;
            padding:3px 8px;
            border-radius:999px;
            font-size:11px;
            background:rgba(37,99,235,0.12);
            border:1px solid rgba(59,130,246,0.6);
            color:#bfdbfe;
        }

        table{
            width:100%;
            border-collapse:collapse;
            margin-top:6px;
            font-size:12px;
        }
        th, td{
            padding:7px 8px;
            border-bottom:1px solid rgba(31,41,55,0.9);
        }
        th{
            text-align:left;
            background:rgba(15,23,42,0.95);
            position:sticky;
            top:0;
            z-index:1;
        }
        tr:nth-child(even){
            background:rgba(15,23,42,0.6);
        }
        tr:nth-child(odd){
            background:rgba(15,23,42,0.85);
        }

        .badge{
            padding:3px 8px;
            border-radius:999px;
            font-size:11px;
            color:#fff;
            display:inline-block;
        }
        .badge-pending{background:#f59e0b;}
        .badge-approved{background:#22c55e;}
        .badge-other{background:#6b7280;}

        .btn-small{
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:5px 10px;
            border-radius:999px;
            font-size:11px;
            text-decoration:none;
            border:none;
            cursor:pointer;
        }
        .btn-book{
            background:rgba(34,197,94,0.12);
            border:1px solid rgba(34,197,94,0.6);
            color:#bbf7d0;
        }
        .btn-book:hover{
            background:rgba(22,163,74,0.3);
        }

        .scroll-table{
            max-height:300px;
            overflow:auto;
            margin-top:4px;
            border-radius:10px;
            border:1px solid rgba(31,41,55,1);
        }

        /* small footer line */
        .footer{
            text-align:center;
            font-size:11px;
            color:#6b7280;
            margin-top:8px;
        }
    </style>
</head>
<body>
<div class="header">
    <div class="header-left">
        <i class="fa-solid fa-hospital-user"></i>
        <span>Patient Dashboard</span>
    </div>
    <div class="header-right">
        <span>Welcome, <?php echo htmlspecialchars($user_name); ?></span>
        <a href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
    </div>
</div>

<div class="page">
    <div class="grid">
        <!-- Left: Profile + Appointments -->
        <div>
            <div class="card profile">
                <h3><i class="fa-solid fa-user"></i> Your Profile</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($user['f_name'].' '.$user['l_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>Contact:</strong> <?php echo htmlspecialchars($user['contact']); ?></p>
                <p><strong>Gender:</strong> <?php echo htmlspecialchars($user['gender']); ?></p>
                <p><strong>Marital Status:</strong> <?php echo htmlspecialchars($user['maritialstatus']); ?></p>
                <span class="tag">Patient Account</span>
            </div>

            <div class="card" style="margin-top:14px;">
                <h3><i class="fa-solid fa-calendar-check"></i> My Appointments</h3>
                <p class="muted">Here are your recent appointment bookings with doctors.</p>
                <div class="scroll-table">
                    <table>
                        <tr>
                            <th>ID</th>
                            <th>Doctor</th>
                            <th>Specialist</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                        <?php if (mysqli_num_rows($apps) === 0): ?>
                            <tr>
                                <td colspan="6">No appointments booked yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php while($a = mysqli_fetch_assoc($apps)): ?>
                                <tr>
                                    <td><?php echo (int)$a['app_id']; ?></td>
                                    <td><?php echo htmlspecialchars($a['df'].' '.$a['dl']); ?></td>
                                    <td><?php echo htmlspecialchars($a['specialist']); ?></td>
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
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Doctor list + book button -->
        <div>
            <div class="card">
                <h3><i class="fa-solid fa-user-doctor"></i> Available Doctors</h3>
                <p class="muted">Choose a doctor and click “Book Appointment” to select date & time.</p>
                <div class="scroll-table" style="max-height:370px;">
                    <table>
                        <tr>
                            <th>Doctor</th>
                            <th>Specialist</th>
                            <th>Contact</th>
                            <th>Action</th>
                        </tr>
                        <?php if (mysqli_num_rows($docs) === 0): ?>
                            <tr>
                                <td colspan="4">No approved doctors are available yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php while($d = mysqli_fetch_assoc($docs)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($d['f_name'].' '.$d['l_name']); ?></td>
                                    <td><?php echo htmlspecialchars($d['specialist']); ?></td>
                                    <td><?php echo htmlspecialchars($d['contact']); ?></td>
                                    <td>
                                        <a class="btn-small btn-book"
                                           href="book_appointment.php?doctor_id=<?php echo (int)$d['id']; ?>">
                                            <i class="fa-solid fa-calendar-plus"></i> Book
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        Healthcare System &mdash; Patient Panel
    </div>
</div>
</body>
</html>
