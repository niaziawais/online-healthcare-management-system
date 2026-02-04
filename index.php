<?php
// index.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Healthcare System</title>
    <!-- Font Awesome for icons -->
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
            flex-direction:column;      /* 👈 taake upar text + neeche card aa sake */
            justify-content:center;
            align-items:center;
            color:#e5e7eb;
        }

        /* 🔹 Big Developer Text (OUTSIDE CARD, CENTER) */
        .dev-main{
            font-size:22px;
            font-weight:700;
            letter-spacing:0.12em;
            text-transform:uppercase;
            color:#e5e7eb;
            text-align:center;
            margin-bottom:18px;
            text-shadow:0 4px 18px rgba(15,23,42,0.9);
        }
        .dev-main span{
            color:#38bdf8;
        }

        .wrapper{
            width:100%;
            max-width:1000px;
            padding:20px;
            display:flex;
            justify-content:center;
        }
        .card{
            width:100%;
            display:grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
            gap:24px;
            padding:24px 26px;
            border-radius:18px;
            background:rgba(15,23,42,0.92);
            border:1px solid rgba(148,163,184,0.45);
            box-shadow:
                0 24px 50px rgba(15,23,42,0.7),
                0 0 0 1px rgba(15,23,42,0.9);
        }
        @media(max-width:800px){
            .card{
                grid-template-columns:1fr;
            }
        }

        /* Left section: branding */
        .left{
            border-right:1px solid rgba(55,65,81,0.7);
            padding-right:18px;
        }
        @media(max-width:800px){
            .left{
                border-right:none;
                border-bottom:1px solid rgba(55,65,81,0.7);
                padding-right:0;
                padding-bottom:16px;
                margin-bottom:4px;
            }
        }
        .logo-badge{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:6px 11px;
            border-radius:999px;
            background:rgba(15,23,42,0.9);
            border:1px solid rgba(56,189,248,0.6);
            font-size:11px;
            text-transform:uppercase;
            letter-spacing:.06em;
            color:#a5f3fc;
            margin-bottom:10px;
        }
        .logo-badge i{
            color:#22c55e;
        }
        h1{
            font-size:26px;
            color:#f9fafb;
            margin-bottom:6px;
        }
        .subtitle{
            font-size:13px;
            color:#9ca3af;
            margin-bottom:14px;
        }
        .highlights{
            display:flex;
            flex-wrap:wrap;
            gap:10px;
            margin-bottom:12px;
        }
        .chip{
            font-size:11px;
            padding:4px 10px;
            border-radius:999px;
            background:rgba(15,23,42,0.85);
            border:1px solid rgba(148,163,184,0.6);
            color:#e5e7eb;
            display:inline-flex;
            align-items:center;
            gap:6px;
        }
        .chip i{
            font-size:11px;
            color:#38bdf8;
        }
        .small-note{
            font-size:11px;
            color:#6b7280;
        }

        /* Right section: auth options */
        .right{
            padding-left:8px;
        }
        .section-title{
            font-size:13px;
            font-weight:600;
            color:#e5e7eb;
            margin-bottom:6px;
            display:flex;
            align-items:center;
            gap:6px;
        }
        .section-title i{
            color:#38bdf8;
        }
        .btn-group{
            margin-bottom:14px;
        }
        .btn{
            display:flex;
            align-items:center;
            justify-content:center;
            gap:8px;
            width:100%;
            padding:9px 10px;
            margin:4px 0;
            border:none;
            border-radius:999px;
            cursor:pointer;
            font-size:13px;
            font-weight:500;
            text-decoration:none;
            transition:all .15s ease;
        }
        .btn span.role{
            font-weight:600;
        }
        .btn-main{
            background:linear-gradient(135deg,#2563eb,#22c55e);
            color:#f9fafb;
            box-shadow:0 8px 20px rgba(37,99,235,0.45);
        }
        .btn-main:hover{
            transform:translateY(-1px);
            box-shadow:0 10px 24px rgba(37,99,235,0.6);
        }
        .btn-outline{
            background:rgba(15,23,42,0.95);
            color:#e5e7eb;
            border:1px solid rgba(148,163,184,0.7);
        }
        .btn-outline:hover{
            border-color:#60a5fa;
            background:rgba(15,23,42,1);
        }
        .btn-alt{
            background:rgba(22,163,74,0.12);
            color:#bbf7d0;
            border:1px solid rgba(34,197,94,0.5);
        }
        .btn-alt:hover{
            background:rgba(22,163,74,0.25);
        }
        .btn-alt-blue{
            background:rgba(37,99,235,0.12);
            color:#bfdbfe;
            border:1px solid rgba(59,130,246,0.5);
        }
        .btn-alt-blue:hover{
            background:rgba(37,99,235,0.22);
        }

        .hint{
            font-size:11px;
            color:#6b7280;
            margin-top:2px;
        }
    </style>
</head>
<body>

<!-- 🔹 BIG TEXT OUTSIDE THE CARD -->
<div class="dev-main">
    Developed By <span>Awais Khan</span>
</div>

<div class="wrapper">
    <div class="card">

        <!-- LEFT SIDE: BRANDING -->
        <div class="left">
            <div class="logo-badge">
                <i class="fa-solid fa-heart-pulse"></i>
                Smart Healthcare Portal
            </div>
            <h1>Welcome to Healthcare System</h1>
            <p class="subtitle">
                A simple appointment & scheduling portal for admins, doctors, and patients.
            </p>

            <div class="highlights">
                <div class="chip">
                    <i class="fa-solid fa-user-shield"></i>
                    Admin controls doctors & appointments
                </div>
                <div class="chip">
                    <i class="fa-solid fa-user-doctor"></i>
                    Doctors manage schedule & patients
                </div>
                <div class="chip">
                    <i class="fa-solid fa-hospital-user"></i>
                    Patients book online appointments
                </div>
            </div>

            <p class="small-note">
                Tip: Start by creating doctor & user accounts, then log in as Admin to approve doctors.
            </p>
        </div>

        <!-- RIGHT SIDE: LOGIN + SIGNUP -->
        <div class="right">
            <div class="section-title">
                <i class="fa-solid fa-right-to-bracket"></i>
                Login
            </div>
            <div class="btn-group">
                <a href="login.php?role=admin" class="btn btn-main">
                    <i class="fa-solid fa-user-gear"></i>
                    <span class="role">Admin Login</span>
                </a>
                <a href="login.php?role=doctor" class="btn btn-outline">
                    <i class="fa-solid fa-user-doctor"></i>
                    <span class="role">Doctor Login</span>
                </a>
                <a href="login.php?role=user" class="btn btn-outline">
                    <i class="fa-solid fa-hospital-user"></i>
                    <span class="role">Patient Login</span>
                </a>
            </div>

            <div class="section-title" style="margin-top:4px;">
                <i class="fa-solid fa-user-plus"></i>
                Sign Up
            </div>
            <div class="btn-group">
                <a href="register_doctor.php" class="btn btn-alt-blue">
                    <i class="fa-solid fa-stethoscope"></i>
                    <span class="role">Doctor Sign Up</span>
                </a>
                <a href="register_user.php" class="btn btn-alt">
                    <i class="fa-solid fa-user"></i>
                    <span class="role">Patient Sign Up</span>
                </a>
            </div>

            <p class="hint">
                Need help? Login as <strong>Admin</strong> (default admin in DB) to manage approvals & view stats.
            </p>
        </div>

    </div>
</div>
</body>
</html>
