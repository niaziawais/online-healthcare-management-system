<?php
session_start();
require_once "config.php";

$success = "";
$error   = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f_name        = trim($_POST['f_name']);
    $l_name        = trim($_POST['l_name']);
    $email         = trim($_POST['email']);
    $contact       = trim($_POST['contact']);
    $specialist    = trim($_POST['specialist']);
    $qualification = trim($_POST['qualification']);
    $dob           = $_POST['dob'];
    $gender        = $_POST['gender'];
    $bmdc_reg_num  = (int)($_POST['bmdc_reg_num'] ?? 0);
    $address       = trim($_POST['address']);
    $pswd          = trim($_POST['pswd']);
    $cpswd         = trim($_POST['cpswd']);

    if ($f_name == "" || $l_name == "" || $email == "" || $pswd == "" || $cpswd == "" || $specialist == "") {
        $error = "Please fill all required fields (*).";
    } elseif ($pswd !== $cpswd) {
        $error = "Password and Confirm Password do not match.";
    } else {
        // check existing email
        $check = mysqli_prepare($conn, "SELECT id FROM doctor WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        $res = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($res) > 0) {
            $error = "This email is already registered as a doctor.";
        } else {
            $permission = "Pending"; // admin approve karega
            $sql = "INSERT INTO doctor 
                        (f_name, l_name, email, contact, specialist, qualification, DOB, gender, bmdc_reg_num, address, pswd, date, permission)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "ssssssssisss",
                $f_name,
                $l_name,
                $email,
                $contact,
                $specialist,
                $qualification,
                $dob,
                $gender,
                $bmdc_reg_num,
                $address,
                $pswd,
                $permission
            );
            if (mysqli_stmt_execute($stmt)) {
                $success = "Doctor account created successfully! Please wait for admin approval.";
            } else {
                $error = "Something went wrong: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Registration • Healthcare System</title>

    <!-- Icons -->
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
            background:
                radial-gradient(circle at top,rgba(59,130,246,0.35),transparent 55%),
                radial-gradient(circle at bottom,rgba(34,197,94,0.35),transparent 55%),
                linear-gradient(135deg,#020617,#020617 40%,#0b1120 100%);
            color:#e5e7eb;
        }
        .wrapper{
            width:100%;
            max-width:960px;
            padding:24px;
        }
        .card{
            display:grid;
            grid-template-columns: minmax(0, 3fr) minmax(260px, 2fr);
            gap:0;
            border-radius:22px;
            overflow:hidden;
            background:rgba(15,23,42,0.96);
            box-shadow:
                0 26px 60px rgba(15,23,42,0.95),
                0 0 0 1px rgba(30,64,175,0.6);
            border:1px solid rgba(148,163,184,0.35);
        }
        @media (max-width: 820px){
            .card{
                grid-template-columns:1fr;
            }
        }

        /* Left side (form) */
        .card-main{
            padding:24px 26px 22px;
        }
        .badge-top{
            display:inline-flex;
            align-items:center;
            gap:6px;
            font-size:11px;
            padding:3px 9px;
            border-radius:999px;
            background:rgba(37,99,235,0.12);
            color:#bfdbfe;
            border:1px solid rgba(59,130,246,0.4);
            margin-bottom:10px;
        }
        .badge-top i{
            font-size:10px;
        }
        h1{
            font-size:22px;
            color:#f9fafb;
            margin-bottom:2px;
        }
        .subtitle{
            font-size:13px;
            color:#9ca3af;
            margin-bottom:16px;
        }

        .grid{
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:12px 14px;
        }
        @media (max-width: 640px){
            .grid{
                grid-template-columns:1fr;
            }
        }
        .full-row{
            grid-column:1 / -1;
        }

        label{
            display:block;
            font-size:12px;
            font-weight:600;
            color:#e5e7eb;
            margin-bottom:3px;
        }
        label span.req{
            color:#fb7185;
        }
        input[type="text"],
        input[type="email"],
        input[type="date"],
        input[type="number"],
        input[type="password"],
        select,
        textarea{
            width:100%;
            padding:8px 9px;
            border-radius:8px;
            border:1px solid rgba(148,163,184,0.8);
            background:#020617;
            color:#e5e7eb;
            font-size:13px;
            outline:none;
            transition:border .15s ease, box-shadow .15s ease, background .15s ease;
        }
        input::placeholder,
        textarea::placeholder{
            color:#6b7280;
            font-size:12px;
        }
        textarea{
            resize:vertical;
            min-height:60px;
        }
        input:focus,
        select:focus,
        textarea:focus{
            border-color:#60a5fa;
            box-shadow:0 0 0 1px rgba(37,99,235,0.6);
            background:#020617;
        }

        .hint{
            font-size:11px;
            color:#6b7280;
            margin-top:2px;
        }

        .msg{
            margin-bottom:10px;
            padding:8px 10px;
            border-radius:10px;
            font-size:13px;
            display:flex;
            align-items:flex-start;
            gap:8px;
        }
        .msg i{
            margin-top:2px;
            font-size:14px;
        }
        .success{
            background:rgba(22,163,74,0.13);
            color:#bbf7d0;
            border:1px solid rgba(22,163,74,0.4);
        }
        .error{
            background:rgba(220,38,38,0.12);
            color:#fecaca;
            border:1px solid rgba(239,68,68,0.55);
        }

        .btn-submit{
            margin-top:14px;
            width:100%;
            border:none;
            outline:none;
            border-radius:999px;
            padding:10px 16px;
            font-size:14px;
            font-weight:600;
            cursor:pointer;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:8px;
            background:linear-gradient(135deg,#2563eb,#22c55e);
            color:#f9fafb;
            box-shadow:0 12px 30px rgba(37,99,235,0.7);
            transition:transform .15s ease, box-shadow .15s ease, filter .15s ease;
        }
        .btn-submit:hover{
            transform:translateY(-1px);
            box-shadow:0 14px 36px rgba(37,99,235,0.9);
            filter:brightness(1.02);
        }

        .links{
            margin-top:10px;
            font-size:12px;
            text-align:center;
            color:#9ca3af;
        }
        .links a{
            color:#93c5fd;
            text-decoration:none;
        }
        .links a:hover{
            color:#bfdbfe;
        }

        /* Right side (info panel) */
        .card-side{
            background:radial-gradient(circle at top,#38bdf8,#2563eb 38%,#1d2334 100%);
            padding:22px 20px;
            color:#e0f2fe;
            position:relative;
            overflow:hidden;
        }
        .pill{
            font-size:11px;
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:4px 10px;
            border-radius:999px;
            background:rgba(15,23,42,0.4);
            border:1px solid rgba(191,219,254,0.7);
            margin-bottom:12px;
        }
        .pill i{
            font-size:11px;
        }
        .side-title{
            font-size:17px;
            font-weight:600;
            margin-bottom:6px;
        }
        .side-text{
            font-size:12px;
            color:#e0f2fe;
            margin-bottom:12px;
        }
        .side-list{
            list-style:none;
            margin:0;
            padding:0;
            font-size:12px;
        }
        .side-list li{
            display:flex;
            gap:8px;
            margin-bottom:7px;
        }
        .side-list li i{
            margin-top:2px;
        }
        .glass-tag{
            position:absolute;
            right:12px;
            bottom:10px;
            font-size:11px;
            padding:4px 9px;
            border-radius:999px;
            background:rgba(15,23,42,0.35);
            border:1px solid rgba(191,219,254,0.55);
            backdrop-filter:blur(10px);
            color:#e5e7eb;
        }
    </style>

    <script>
        function validateDocForm(){
            var p = document.getElementById('pswd').value.trim();
            var c = document.getElementById('cpswd').value.trim();
            if(p !== c){
                alert("Password and Confirm Password do not match");
                return false;
            }
            return true;
        }
    </script>
</head>
<body>
<div class="wrapper">
    <div class="card">
        <!-- LEFT: FORM -->
        <div class="card-main">
            <div class="badge-top">
                <i class="fa-solid fa-user-doctor"></i>
                Doctor Registration
            </div>
            <h1>Create Doctor Account</h1>
            <p class="subtitle">
                Join the healthcare panel. Fields marked with
                <span style="color:#fb7185">*</span> are required.
            </p>

            <?php if ($success): ?>
                <div class="msg success">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="msg error">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="" onsubmit="return validateDocForm();">
                <div class="grid">
                    <div>
                        <label>First Name <span class="req">*</span></label>
                        <input type="text" name="f_name" placeholder="e.g. Ahmed" required>
                    </div>
                    <div>
                        <label>Last Name <span class="req">*</span></label>
                        <input type="text" name="l_name" placeholder="e.g. Khan" required>
                    </div>

                    <div class="full-row">
                        <label>Email <span class="req">*</span></label>
                        <input type="email" name="email" placeholder="doctor@email.com" required>
                    </div>

                    <div>
                        <label>Contact</label>
                        <input type="text" name="contact" placeholder="+92... / 01...">
                    </div>
                    <div>
                        <label>Specialist <span class="req">*</span></label>
                        <input type="text" name="specialist"
                               placeholder="Medicine / Cardiologist / Dentist..." required>
                        <div class="hint">This will appear in patient search.</div>
                    </div>

                    <div class="full-row">
                        <label>Qualification</label>
                        <input type="text" name="qualification"
                               placeholder="MBBS, FCPS, MRCP (UK)...">
                    </div>

                    <div>
                        <label>Date of Birth</label>
                        <input type="date" name="dob">
                    </div>
                    <div>
                        <label>Gender</label>
                        <select name="gender">
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>

                    <div>
                        <label>BMDC Registration No.</label>
                        <input type="number" name="bmdc_reg_num" placeholder="123456">
                    </div>
                    <div></div>

                    <div class="full-row">
                        <label>Address / Chamber Address</label>
                        <textarea name="address" rows="3"
                                  placeholder="Hospital / Chamber full address"></textarea>
                    </div>

                    <div>
                        <label>Password <span class="req">*</span></label>
                        <input type="password" name="pswd" id="pswd" required>
                        <div class="hint">Use a strong password you don’t use elsewhere.</div>
                    </div>
                    <div>
                        <label>Confirm Password <span class="req">*</span></label>
                        <input type="password" name="cpswd" id="cpswd" required>
                    </div>
                </div>

                <button class="btn-submit" type="submit">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Create Doctor Account</span>
                </button>
            </form>

            <div class="links">
                Already registered?
                <a href="login.php?role=doctor">Login as Doctor</a><br>
                <a href="index.php">⟵ Back to Home</a>
            </div>
        </div>

        <!-- RIGHT: INFO PANEL -->
        <div class="card-side">
            <div class="pill">
                <i class="fa-solid fa-shield-heart"></i>
                Verified Practitioner Portal
            </div>
            <div class="side-title">Why create a doctor account?</div>
            <p class="side-text">
                Once approved by admin, you’ll be able to manage your patients, schedules,
                and online appointments in one place.
            </p>
            <ul class="side-list">
                <li>
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Define your weekly schedule so patients can book available slots.</span>
                </li>
                <li>
                    <i class="fa-solid fa-user-group"></i>
                    <span>View and manage all appointments – approve, keep pending, or cancel.</span>
                </li>
                <li>
                    <i class="fa-solid fa-lock"></i>
                    <span>Only <strong>admin-approved</strong> doctors can log in and see patients.</span>
                </li>
            </ul>
            <span class="glass-tag">
                Admin review required before first login
            </span>
        </div>
    </div>
</div>
</body>
</html>
