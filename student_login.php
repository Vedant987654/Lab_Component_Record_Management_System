<?php
session_start();
include "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($row['role'] != 'student') {
            $error = "Access denied!";
        } else if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            header("Location: dashboard_student.php");
            exit();
        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "Student not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --navy-950: #020918;
            --navy-900: #061029;
            --navy-800: #0b1f4a;
            --navy-700: #102d6e;
            --navy-600: #153c96;
            --navy-500: #1a4bbf;
            --navy-400: #3a6fd4;
            --navy-300: #6b9be8;
            --navy-200: #adc4f2;
            --navy-100: #dce8fb;
            --navy-50:  #f0f5fd;
            --white: #ffffff;
            --gray-50:  #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-400: #94a3b8;
            --gray-600: #475569;
            --gray-800: #1e293b;
        }

        body {
            min-height: 100vh;
            background: var(--gray-50);
            display: flex;
            align-items: stretch;
            font-family: 'DM Sans', sans-serif;
            overflow: hidden;
        }

        /* ── LEFT NAVY PANEL ── */
        .panel-left {
            width: 42%;
            min-height: 100vh;
            background: linear-gradient(160deg, var(--navy-700) 0%, var(--navy-900) 55%, var(--navy-950) 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px 52px;
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .pl-grid {
            position: absolute; inset: 0;
            background-image:
                linear-gradient(rgba(107,155,232,.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(107,155,232,.07) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
        }

        .pl-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(55px);
            pointer-events: none;
        }
        .orb-a { width:420px; height:420px; bottom:-100px; right:-80px;
                  background: radial-gradient(circle, rgba(26,75,191,.5) 0%, transparent 65%); }
        .orb-b { width:260px; height:260px; top:-50px; left:-50px;
                  background: radial-gradient(circle, rgba(173,196,242,.1) 0%, transparent 65%); }

        .pl-line {
            position: absolute; height:1px;
            background: linear-gradient(90deg, transparent, rgba(173,196,242,.18), transparent);
        }
        .pll-1 { width:80%; top:30%; left:0; }
        .pll-2 { width:55%; top:68%; left:22%; }

        .pl-content { position: relative; z-index: 2; }

        .pl-logo {
            width:52px; height:52px;
            background: rgba(255,255,255,.09);
            border: 1px solid rgba(173,196,242,.22);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px;
            margin-bottom: 40px;
            backdrop-filter: blur(8px);
        }

        .pl-tag {
            display: inline-flex; align-items: center; gap: 7px;
            background: rgba(26,75,191,.3);
            border: 1px solid rgba(107,155,232,.25);
            border-radius: 100px;
            padding: 5px 14px;
            font-family: 'Syne', sans-serif;
            font-size: 10px; font-weight: 700;
            color: var(--navy-200);
            letter-spacing: .1em; text-transform: uppercase;
            margin-bottom: 20px;
        }
        .tag-dot {
            width:5px; height:5px;
            background:#f59e0b; border-radius:50%;
            box-shadow: 0 0 6px #f59e0b;
        }

        .pl-heading {
            font-family: 'Syne', sans-serif;
            font-size: 34px; font-weight: 800;
            color: var(--white); line-height: 1.2;
            margin-bottom: 14px;
        }
        .pl-heading span { color: var(--navy-300); }

        .pl-desc {
            font-size: 13.5px;
            color: rgba(173,196,242,.55);
            line-height: 1.75; font-weight: 300;
            margin-bottom: 44px;
            max-width: 280px;
        }

        .feature-list { display: flex; flex-direction: column; gap: 11px; }

        .feature-item {
            display: flex; align-items: center; gap: 12px;
            font-size: 13px;
            color: rgba(173,196,242,.65);
        }

        .feature-icon {
            width:32px; height:32px;
            background: rgba(26,75,191,.3);
            border: 1px solid rgba(107,155,232,.18);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; flex-shrink: 0;
        }

        /* ── RIGHT WHITE PANEL ── */
        .panel-right {
            flex: 1;
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 40px;
            position: relative;
        }

        /* top accent bar */
        .panel-right::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 3px;
            background: linear-gradient(90deg, var(--navy-600), var(--navy-400), var(--navy-200));
        }

        /* subtle dot bg on right */
        .pr-dots {
            position: absolute; inset: 0;
            background-image: radial-gradient(circle, #e2e8f0 1px, transparent 1px);
            background-size: 26px 26px;
            opacity: .55;
            pointer-events: none;
        }

        .form-wrap {
            position: relative; z-index: 2;
            width: 100%; max-width: 390px;
            animation: fadeUp .55s cubic-bezier(.16,1,.3,1) both;
        }

        @keyframes fadeUp {
            from { opacity:0; transform:translateY(22px); }
            to   { opacity:1; transform:translateY(0); }
        }

        .form-eyebrow {
            font-size: 11.5px; font-weight: 500;
            letter-spacing: .08em; text-transform: uppercase;
            color: var(--navy-400);
            margin-bottom: 10px;
        }

        .form-title {
            font-family: 'Syne', sans-serif;
            font-size: 30px; font-weight: 800;
            color: var(--navy-900); line-height: 1.15;
            margin-bottom: 7px;
        }

        .form-sub {
            font-size: 13.5px;
            color: var(--gray-400); font-weight: 300;
            margin-bottom: 32px;
        }

        /* ERROR */
        .error-box {
            display: flex; align-items: center; gap: 10px;
            background: #fff1f2;
            border: 1.5px solid #fecdd3;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 22px;
            font-size: 13px; color: #be123c;
        }

        /* FIELDS */
        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            font-size: 12.5px; font-weight: 500;
            color: var(--gray-800);
            margin-bottom: 7px;
        }

        .input-wrap { position: relative; }

        .input-icon {
            position: absolute; left:14px; top:50%;
            transform: translateY(-50%);
            font-size: 15px; pointer-events: none; opacity: .35;
        }

        .field input {
            width: 100%;
            padding: 13px 14px 13px 42px;
            background: var(--gray-50);
            border: 1.5px solid var(--gray-200);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14.5px; color: var(--gray-800);
            outline: none;
            transition: border-color .2s, box-shadow .2s, background .2s;
        }

        .field input::placeholder { color: var(--gray-400); font-weight: 300; }

        .field input:hover {
            border-color: var(--navy-200);
            background: var(--white);
        }

        .field input:focus {
            border-color: var(--navy-400);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(26,75,191,.1);
        }

        /* BUTTON */
        .btn {
            width: 100%; padding: 14px;
            background: var(--navy-800);
            border: none; border-radius: 10px;
            font-family: 'Syne', sans-serif;
            font-size: 15px; font-weight: 700;
            color: var(--white); letter-spacing: .03em;
            cursor: pointer;
            transition: background .2s, transform .15s, box-shadow .2s;
            box-shadow: 0 4px 16px rgba(11,31,74,.22);
            margin-top: 8px;
        }

        .btn:hover {
            background: var(--navy-950);
            transform: translateY(-1px);
            box-shadow: 0 8px 26px rgba(11,31,74,.3);
        }
        .btn:active { transform: translateY(0); }

        /* DIVIDER */
        .divider {
            display: flex; align-items: center; gap: 10px;
            margin: 26px 0;
        }
        .divider-line { flex:1; height:1px; background: var(--gray-200); }
        .divider-text { font-size: 12px; color: var(--gray-400); white-space: nowrap; }

        /* REGISTER LINK BOX */
        .register-box {
            display: flex; align-items: center;
            justify-content: center; gap: 6px;
            padding: 14px;
            border: 1.5px solid var(--gray-200);
            border-radius: 10px;
            text-decoration: none;
            transition: border-color .2s, background .2s;
        }
        .register-box:hover {
            border-color: var(--navy-300);
            background: var(--navy-50);
        }
        .register-box span { font-size: 13.5px; color: var(--gray-600); }
        .register-box strong { font-size: 13.5px; font-weight: 600; color: var(--navy-700); }

        /* BRAND FOOTER */
        .brand {
            text-align: center; margin-top: 32px;
            font-size: 11px; color: var(--gray-400);
            letter-spacing: .06em; text-transform: uppercase;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .panel-left { display: none; }
            .panel-right { padding: 40px 24px; }
        }
    </style>
</head>
<body>

<!-- LEFT NAVY PANEL -->
<div class="panel-left">
    <div class="pl-grid"></div>
    <div class="pl-orb orb-a"></div>
    <div class="pl-orb orb-b"></div>
    <div class="pl-line pll-1"></div>
    <div class="pl-line pll-2"></div>

    <div class="pl-content">
        <div class="pl-logo">🔬</div>

        <div class="pl-tag"><span class="tag-dot"></span>Student Portal</div>

        <h2 class="pl-heading">Lab Component<br><span>Management</span></h2>
        <p class="pl-desc">Borrow, track and return laboratory components seamlessly through your student portal.</p>

        <div class="feature-list">
            <div class="feature-item">
                <div class="feature-icon">📦</div>
                Request components instantly
            </div>
            <div class="feature-item">
                <div class="feature-icon">📅</div>
                Track due dates &amp; returns
            </div>
            <div class="feature-item">
                <div class="feature-icon">📋</div>
                View your request history
            </div>
        </div>
    </div>
</div>

<!-- RIGHT WHITE PANEL -->
<div class="panel-right">
    <div class="pr-dots"></div>

    <div class="form-wrap">

        <div class="form-eyebrow">Welcome back</div>
        <h1 class="form-title">Sign in to your<br>account</h1>
        <p class="form-sub">Enter your credentials to continue</p>

        <?php if ($error != ""): ?>
        <div class="error-box">
            ⚠ <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">

            <div class="field">
                <label>Username</label>
                <div class="input-wrap">
                    <span class="input-icon">👤</span>
                    <input type="text" name="username" placeholder="Enter your username" required>
                </div>
            </div>

            <div class="field">
                <label>Password</label>
                <div class="input-wrap">
                    <span class="input-icon">🔒</span>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
            </div>

            <button class="btn" type="submit">Sign In →</button>

        </form>

        <div class="divider">
            <div class="divider-line"></div>
            <span class="divider-text">Don't have an account?</span>
            <div class="divider-line"></div>
        </div>

        <a href="student_register.php" class="register-box">
            <span>New student?</span>
            <strong>Create an account →</strong>
        </a>

        <div class="brand">Lab Component Management System</div>
    </div>
</div>

</body>
</html>