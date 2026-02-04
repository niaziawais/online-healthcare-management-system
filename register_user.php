<?php
session_start();
require_once "config.php"; // make sure $conn = mysqli_connect(...) is inside this

$success = "";
$error   = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Form se values lena
    $f_name  = trim($_POST['f_name'] ?? '');
    $l_name  = trim($_POST['l_name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $dob     = $_POST['dob'] ?? '';
    $gender  = $_POST['gender'] ?? '';
    $status  = trim($_POST['maritialstatus'] ?? '');
    $pswd    = trim($_POST['pswd'] ?? '');
    $cpswd   = trim($_POST['cpswd'] ?? '');

    // DOB column NOT NULL hai, agar user na de to 0000-00-00 daal dete hain
    if ($dob === '') {
        $dob = '0000-00-00';
    }

    // Basic validation
    if ($f_name === "" || $l_name === "" || $email === "" || $pswd === "" || $cpswd === "") {
        $error = "Please fill all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($pswd !== $cpswd) {
        $error = "Password and Confirm Password do not match.";
    } else {
        // Check karen email already registered to nahi
        $check = mysqli_prepare($conn, "SELECT id FROM user WHERE email = ?");
        if (!$check) {
            $error = "Database error (prepare failed): " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($check, "s", $email);
            mysqli_stmt_execute($check);
            $res = mysqli_stmt_get_result($check);

            if ($res && mysqli_num_rows($res) > 0) {
                $error = "This email is already registered.";
            } else {
                // New user insert karein
                $sql = "INSERT INTO user 
                        (f_name, l_name, email, contact, address, DOB, gender, maritialstatus, pswd, date)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())";

                $stmt = mysqli_prepare($conn, $sql);
                if (!$stmt) {
                    $error = "Database error (prepare failed): " . mysqli_error($conn);
                } else {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssssssss",
                        $f_name,
                        $l_name,
                        $email,
                        $contact,
                        $address,
                        $dob,
                        $gender,
                        $status,
                        $pswd
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $success = "Account created successfully! You can now login.";
                    } else {
                        $error = "Something went wrong while saving your data: " . mysqli_error($conn);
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
    <title>Patient Registration • Healthcare System</title>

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
                radial-gradient(circle at top,rgba(248,113,113,0.32),transparent 55%),
                radial-gradient(circle at bottom,rgba(244,114,182,0.35),transparent 55%),
                linear-gradient(135deg,#020617,#020617 40%,#111827 100%);
            color:#e5e7eb;
        }
        .wrapper{
            width:100%;
            max-width:900px;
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
                0 0 0 1px rgba(248,113,113,0.5);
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
            background:rgba(248,113,113,0.12);
            color:#fecaca;
            border:1px solid rgba(248,113,113,0.6);
            margin-bottom:10px;
        }
        .badge-top i{
            font-size:10px;
        }
        h1{
            font-size:22px;
            color:#f9fafb;
            margin-bottom:3px;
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
        textarea{
            resize:vertical;
            min-height:56px;
        }
        input::placeholder,
        textarea::placeholder{
            color:#6b7280;
            font-size:12px;
        }
        input:focus,
        select:focus,
        textarea:focus{
            border-color:#fb7185;
            box-shadow:0 0 0 1px rgba(248,113,113,0.75);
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
            background:linear-gradient(135deg,#f97316,#ec4899);
            color:#f9fafb;
            box-shadow:0 12px 30px rgba(248,113,113,0.78);
            transition:transform .15s ease, box-shadow .15s ease, filter .15s ease;
        }
        .btn-submit:hover{
            transform:translateY(-1px);
            box-shadow:0 14px 36px rgba(248,113,113,0.95);
            filter:brightness(1.03);
        }

        .links{
            margin-top:10px;
            font-size:12px;
            text-align:center;
            color:#9ca3af;
        }
        .links a{
            color:#fb7185;
            text-decoration:none;
        }
        .links a:hover{
            color:#fecaca;
        }

        /* Right side (info panel) */
        .card-side{
            background:radial-gradient(circle at top,#fb7185,#ec4899 38%,#1f2937 100%);
            padding:22px 20px;
            color:#fdf2f8;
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
            border:1px solid rgba(255,241,242,0.7);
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
            color:#fee2e2;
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
            border:1px solid rgba(255,241,242,0.55);
            backdrop-filter:blur(10px);
            color:#fee2e2;
        }
    </style>

    <script>
        function validateForm(){
            var p = document.getElementById('pswd').value;
            var c = document.getElementById('cpswd').value;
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
                <i class="fa-solid fa-user"></i>
                Patient Registration
            </div>
            <h1>Create Patient Account</h1>
            <p class="subtitle">
                Manage your appointments and doctor visits in one place.
                Fields with <span style="color:#fb7185">*</span> are required.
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

            <form method="post" action="" onsubmit="return validateForm();">
                <div class="grid">
                    <div>
                        <label>First Name <span class="req">*</span></label>
                        <input type="text" name="f_name" placeholder="e.g. Ayesha" required>
                    </div>
                    <div>
                        <label>Last Name <span class="req">*</span></label>
                        <input type="text" name="l_name" placeholder="e.g. Khan" required>
                    </div>

                    <div class="full-row">
                        <label>Email <span class="req">*</span></label>
                        <input type="email" name="email" placeholder="you@email.com" required>
                    </div>

                    <div>
                        <label>Contact</label>
                        <input type="text" name="contact" placeholder="+92... / 01...">
                    </div>
                    <div>
                        <label>Gender</label>
                        <select name="gender">
                            <option value="">-- Select --</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>

                    <div>
                        <label>Date of Birth</label>
                        <input type="date" name="dob">
                    </div>
                    <div>
                        <label>Marital Status</label>
                        <input type="text" name="maritialstatus" placeholder="single / married / etc">
                    </div>

                    <div class="full-row">
                        <label>Address</label>
                        <textarea name="address" rows="2"
                                  placeholder="House / Street / City"></textarea>
                    </div>

                    <div>
                        <label>Password <span class="req">*</span></label>
                        <input type="password" name="pswd" id="pswd" required>
                        <div class="hint">Minimum 6–8 characters recommended.</div>
                    </div>
                    <div>
                        <label>Confirm Password <span class="req">*</span></label>
                        <input type="password" name="cpswd" id="cpswd" required>
                    </div>
                </div>

                <button class="btn-submit" type="submit">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Create Patient Account</span>
                </button>
            </form>

            <div class="links">
                Already have an account?
                <a href="login.php?role=user">Login as Patient</a><br>
                <a href="index.php">⟵ Back to Home</a>
            </div>
        </div>

        <!-- RIGHT: INFO PANEL -->
        <div class="card-side">
            <div class="pill">
                <i class="fa-solid fa-heart-pulse"></i>
                Smart Healthcare Portal
            </div>
            <div class="side-title">What can you do as a patient?</div>
            <p class="side-text">
                Create a free account and manage all your consultations
                and doctor visits in a simple, organized way.
            </p>
            <ul class="side-list">
                <li>
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Book appointments with approved doctors as per their schedule.</span>
                </li>
                <li>
                    <i class="fa-solid fa-user-doctor"></i>
                    <span>View details of specialists and choose the right doctor for you.</span>
                </li>
                <li>
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Track your upcoming and past appointments from your dashboard.</span>
                </li>
            </ul>
            <span class="glass-tag">
                Your data is used only for appointment management
            </span>
        </div>
    </div>
</div>
</body>
</html>
