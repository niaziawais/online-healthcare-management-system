<?php
session_start();

// Saari sessions clear
$_SESSION = [];
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Logged Out • Healthcare System</title>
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
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            background:radial-gradient(circle at top,#22c1c3,#0f172a 55%,#020617 100%);
            color:#e5e7eb;
        }
        .wrapper{
            width:100%;
            max-width:440px;
            padding:20px;
        }
        .card{
            background:rgba(15,23,42,0.96);
            border-radius:20px;
            padding:26px 26px 22px;
            box-shadow:
                0 26px 60px rgba(15,23,42,0.9),
                0 0 0 1px rgba(30,64,175,0.5);
            border:1px solid rgba(148,163,184,0.4);
            text-align:center;
        }
        .icon-circle{
            width:60px;
            height:60px;
            border-radius:999px;
            background:radial-gradient(circle at 30% 0,#22c55e,#16a34a 60%,#052e16);
            display:flex;
            align-items:center;
            justify-content:center;
            margin:0 auto 14px;
            box-shadow:0 12px 25px rgba(34,197,94,0.45);
        }
        .icon-circle i{
            font-size:26px;
            color:#ecfdf5;
        }
        h1{
            font-size:22px;
            color:#f9fafb;
            margin-bottom:4px;
        }
        .subtitle{
            font-size:13px;
            color:#9ca3af;
            margin-bottom:16px;
        }
        .line{
            height:1px;
            background:linear-gradient(to right,transparent,rgba(148,163,184,0.4),transparent);
            margin:10px 0 16px;
        }
        .buttons{
            display:flex;
            flex-wrap:wrap;
            gap:10px;
            justify-content:center;
        }
        .btn{
            border:none;
            outline:none;
            border-radius:999px;
            padding:9px 18px;
            font-size:13px;
            font-weight:600;
            cursor:pointer;
            display:inline-flex;
            align-items:center;
            gap:6px;
            text-decoration:none;
            transition:all .15s ease;
        }
        .btn-primary{
            background:linear-gradient(135deg,#2563eb,#22c55e);
            color:#f9fafb;
            box-shadow:0 10px 24px rgba(37,99,235,0.6);
        }
        .btn-primary:hover{
            transform:translateY(-1px);
            box-shadow:0 12px 28px rgba(37,99,235,0.8);
        }
        .btn-ghost{
            background:transparent;
            color:#cbd5f5;
            border:1px solid rgba(148,163,184,0.6);
        }
        .btn-ghost:hover{
            background:rgba(15,23,42,0.85);
            border-color:rgba(191,219,254,0.9);
        }
        .foot-note{
            margin-top:14px;
            font-size:11px;
            color:#6b7280;
        }
        .foot-note a{
            color:#93c5fd;
            text-decoration:none;
        }
        .foot-note a:hover{
            color:#bfdbfe;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="card">
        <div class="icon-circle">
            <i class="fa-solid fa-door-open"></i>
        </div>
        <h1>You’ve been logged out</h1>
        <p class="subtitle">
            Your session has ended safely. You can return to the home page or login again with a different role.
        </p>

        <div class="line"></div>

        <div class="buttons">
            <a href="index.php" class="btn btn-primary">
                <i class="fa-solid fa-house"></i>
                <span>Back to Home</span>
            </a>
            <a href="login.php?role=user" class="btn btn-ghost">
                <i class="fa-solid fa-right-to-bracket"></i>
                <span>Login as Patient</span>
            </a>
        </div>

        <p class="foot-note">
            Tip: Close this tab if you’re on a public computer.  
            Need to sign in as <strong>Admin</strong> or <strong>Doctor</strong>? Go to
            <a href="index.php">Home</a> and choose your role.
        </p>
    </div>
</div>
</body>
</html>
