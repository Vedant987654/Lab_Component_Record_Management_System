<?php
include "db.php";

$message = "";
$type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = $conn->prepare("SELECT id FROM users WHERE username=?");
    $check->bind_param("s", $username);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $message = "Username already exists!";
        $type = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'student')");
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();

        $message = "Registration successful!";
        $type = "success";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            background: #f0f4fb;
        }

        /* LEFT PANEL */
        .left {
            width: 420px;
            min-height: 100vh;
            background: #0f2057;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 48px 40px;
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .left::before {
            content: '';
            position: absolute;
            width: 320px; height: 320px;
            border-radius: 50%;
            background: rgba(126,179,255,0.07);
            top: -80px; right: -80px;
        }

        .left::after {
            content: '';
            position: absolute;
            width: 220px; height: 220px;
            border-radius: 50%;
            background: rgba(126,179,255,0.06);
            bottom: -60px; left: -60px;
        }

        .left-content {
            position: relative;
            z-index: 1;
            text-align: center;
        }

        .brand-icon {
            width: 64px; height: 64px;
            background: rgba(255,255,255,0.12);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 28px;
            margin: 0 auto 24px;
            border: 1px solid rgba(255,255,255,0.15);
        }

        .brand-name {
            font-family: 'Syne', sans-serif;
            font-size: 26px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.5px;
            margin-bottom: 10px;
        }

        .brand-name span { color: #7eb3ff; }

        .brand-desc {
            color: #7ea8d8;
            font-size: 14px;
            line-height: 1.7;
            max-width: 280px;
        }

        .divider {
            width: 40px; height: 2px;
            background: rgba(126,179,255,0.4);
            margin: 24px auto;
            border-radius: 2px;
        }

        .feature-list {
            list-style: none;
            text-align: left;
            width: 100%;
            max-width: 260px;
        }

        .feature-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #a8c4e8;
            font-size: 13.5px;
            padding: 7px 0;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }

        .feature-list li:last-child { border-bottom: none; }

        .feat-dot {
            width: 7px; height: 7px;
            background: #7eb3ff;
            border-radius: 50%;
            flex-shrink: 0;
        }

        /* RIGHT PANEL */
        .right {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 24px;
        }

        .form-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid #dde6f5;
            padding: 40px 38px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 4px 24px rgba(15,32,87,0.08);
        }

        .form-head {
            margin-bottom: 28px;
        }

        .form-head h2 {
            font-family: 'Syne', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: #0f2057;
            letter-spacing: -0.4px;
            margin-bottom: 6px;
        }

        .form-head p {
            color: #7a94b8;
            font-size: 13.5px;
        }

        /* INPUT */
        .input-box {
            position: relative;
            margin-bottom: 20px;
        }

        .input-box label {
            display: block;
            font-size: 12.5px;
            font-weight: 500;
            color: #4a6080;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .input-box input {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #dde6f5;
            border-radius: 10px;
            outline: none;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            color: #1e2d4d;
            background: #f8faff;
            transition: all 0.2s;
        }

        .input-box input:focus {
            border-color: #1a3c8f;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(26,60,143,0.08);
        }

        .hint {
            font-size: 12px;
            color: #9ab0cc;
            margin-top: -12px;
            margin-bottom: 18px;
        }

        /* BUTTON */
        .btn {
            width: 100%;
            padding: 13px;
            background: #0f2057;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.2s;
            letter-spacing: 0.2px;
        }

        .btn:hover {
            background: #1a3c8f;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(15,32,87,0.2);
        }

        /* MESSAGE */
        .msg {
            padding: 11px 14px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13.5px;
            font-weight: 500;
        }

        .error { background: #fff0f0; color: #b91c1c; border: 1px solid #fecaca; }
        .success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

        /* FOOTER */
        .form-footer {
            text-align: center;
            margin-top: 22px;
            font-size: 13.5px;
            color: #7a94b8;
        }

        .form-footer a {
            color: #1a3c8f;
            font-weight: 500;
            text-decoration: none;
        }

        .form-footer a:hover { text-decoration: underline; }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 14px;
            font-size: 13px;
            color: #9ab0cc;
            text-decoration: none;
        }

        .back-link:hover { color: #1a3c8f; }

        @media (max-width: 768px) {
            .left { display: none; }
            body { justify-content: center; }
        }
    </style>
</head>
<body>

<!-- LEFT PANEL -->
<div class="left">
    <div class="left-content">
        <div class="brand-icon">🔬</div>
        <div class="brand-name">Lab<span>System</span></div>
        <p class="brand-desc">Academic lab component management made simple and accountable.</p>
        <div class="divider"></div>
        <ul class="feature-list">
            <li><span class="feat-dot"></span> Track issued components</li>
            <li><span class="feat-dot"></span> Monitor due dates</li>
            <li><span class="feat-dot"></span> View issue history</li>
            <li><span class="feat-dot"></span> Secure student portal</li>
        </ul>
    </div>
</div>

<!-- RIGHT PANEL -->
<div class="right">
    <div class="form-card">

        <div class="form-head">
            <h2>Student Registration</h2>
            <p>Create your account to access the lab portal</p>
        </div>

        <?php if ($message != ""): ?>
            <div class="msg <?php echo $type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="input-box">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter your username" required>
            </div>

            <div class="input-box">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min. 6 characters" required>
            </div>

            <div class="hint">Use a strong password (min 6 characters)</div>

            <button class="btn">Create Account</button>

        </form>

        <div class="form-footer">
            Already have an account? <a href="student_login.php">Login here</a>
        </div>

        <div style="text-align:center;">
            <a href="index.php" class="back-link">← Back to Home</a>
        </div>

    </div>
</div>

</body>
</html>