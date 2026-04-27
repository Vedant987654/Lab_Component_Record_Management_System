<?php ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f0f4fb;
            color: #1e2d4d;
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 230px;
            min-height: 100vh;
            background: #0f2057;
            position: fixed;
            top: 0; left: 0;
            padding: 32px 16px;
            display: flex;
            flex-direction: column;
        }

        .logo {
            font-family: 'Syne', sans-serif;
            font-size: 21px;
            font-weight: 800;
            color: #fff;
            text-align: center;
            margin-bottom: 40px;
            letter-spacing: -0.4px;
        }

        .logo span { color: #7eb3ff; }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            margin-bottom: 6px;
            border-radius: 10px;
            color: #a8c0e8;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s;
        }

        .sidebar a:hover {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }

        .sidebar a.active {
            background: rgba(255,255,255,0.15);
            color: #fff;
            font-weight: 500;
        }

        /* MAIN */
        .main {
            margin-left: 230px;
            padding: 36px 38px 60px;
            width: 100%;
        }

        /* HEADER */
        .header {
            background: #0f2057;
            padding: 34px 36px;
            border-radius: 16px;
            margin-bottom: 28px;
            position: relative;
            overflow: hidden;
        }

        .header::after {
            content: '';
            position: absolute;
            right: -30px; top: -30px;
            width: 180px; height: 180px;
            background: radial-gradient(circle, rgba(126,179,255,0.15) 0%, transparent 70%);
            pointer-events: none;
        }

        .header h1 {
            font-family: 'Syne', sans-serif;
            font-size: 30px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.6px;
            margin-bottom: 10px;
        }

        .header p {
            color: #a8c0e8;
            font-size: 14.5px;
            line-height: 1.7;
            max-width: 540px;
        }

        /* GRID */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .card {
            background: #fff;
            padding: 24px 22px;
            border-radius: 14px;
            border: 1px solid #dde6f5;
            border-left: 4px solid #1a3c8f;
            transition: all 0.25s;
            box-shadow: 0 2px 12px rgba(15,32,87,0.06);
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(15,32,87,0.13);
            border-left-color: #3b72d9;
        }

        .card h3 {
            font-family: 'Syne', sans-serif;
            font-size: 15px;
            font-weight: 700;
            color: #0f2057;
            margin-bottom: 8px;
        }

        .card p {
            color: #5a7199;
            font-size: 13.5px;
            line-height: 1.6;
        }

        /* INFO */
        .info {
            background: #fff;
            padding: 28px 30px;
            border-radius: 14px;
            border: 1px solid #dde6f5;
            margin-bottom: 28px;
            box-shadow: 0 2px 12px rgba(15,32,87,0.06);
        }

        .info h2 {
            font-family: 'Syne', sans-serif;
            font-size: 19px;
            font-weight: 700;
            color: #0f2057;
            margin-bottom: 12px;
        }

        .info p {
            color: #4a6080;
            font-size: 14px;
            line-height: 1.8;
        }

        .highlight {
            margin-top: 20px;
            padding: 14px 20px;
            background: #eef3fd;
            border-left: 4px solid #1a3c8f;
            border-radius: 0 10px 10px 0;
            color: #1a3c8f;
            font-size: 13.5px;
            font-style: italic;
        }

        /* FOOTER */
        .footer {
            text-align: center;
            color: #8da8cc;
            font-size: 12.5px;
            padding-top: 22px;
            border-top: 1px solid #dde6f5;
        }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main { margin-left: 0; padding: 20px 16px 40px; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="logo">Lab<span>System</span></div>

    <a href="index.php" class="active">🏠 Home</a>
    <a href="student_login.php">👨‍🎓 Student Login</a>
    <a href="admin_login.php">👨‍💼 Admin Login</a>
    <a href="student_register.php">📝 Register</a>
</div>

<!-- MAIN -->
<div class="main">

    <!-- HEADER -->
    <div class="header">
        <h1>Lab Management System</h1>
        <p>
            A smart and structured platform to manage laboratory components,
            monitor usage, and maintain complete accountability in academic labs.
        </p>
    </div>

    <!-- FEATURE CARDS -->
    <div class="grid">
        <div class="card">
            <h3>📦 Inventory Control</h3>
            <p>Track available, issued, and remaining components instantly.</p>
        </div>

        <div class="card">
            <h3>📄 Issue Records</h3>
            <p>Maintain detailed logs of issued components with student data.</p>
        </div>

        <div class="card">
            <h3>⏰ Due Tracking</h3>
            <p>Identify overdue returns without manual checking.</p>
        </div>

        <div class="card">
            <h3>🔐 Role Access</h3>
            <p>Separate dashboards for admin and students for better control.</p>
        </div>
    </div>

    <!-- INFO -->
    <div class="info">
        <h2>📘 About This System</h2>
        <p>
            Traditional lab environments often rely on manual registers, making it difficult
            to track component usage efficiently. This system replaces that process with a
            digital workflow that ensures every item is recorded, monitored, and traceable.
        </p>
        <div class="highlight">
            "Every component has a record. Every record has accountability."
        </div>
    </div>

    <div class="footer">
        © 2026 Lab Management System | Designed for Academic Efficiency
    </div>

</div>

</body>
</html>