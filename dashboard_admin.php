<?php
session_start();
include "db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

/* ─────────────────────────────
   ACTIVE TAB & FILTER
───────────────────────────── */
$activeTab = $_GET['tab'] ?? 'requests';
$filter    = $_GET['status'] ?? '';

/* ─────────────────────────────
   FETCH REQUESTS (FULL FIXED)
───────────────────────────── */
/* ─────────────────────────────
   FETCH REQUESTS (FIXED - PROPER ROLL NO & EMAIL)
───────────────────────────── */
$sql = "
SELECT 
    r.id,
    u.username,
    u.roll_no,
    u.email,
    r.component_name,
    r.status,
    r.created_at
FROM requests r
LEFT JOIN users u ON r.student_id = u.id
";

$params = [];
$types = "";

/* add filter safely */
if (!empty($filter)) {
    $sql .= " WHERE r.status = ?";
    $params[] = $filter;
    $types .= "s";
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $conn->prepare($sql);

/* bind only if filter exists */
if (!empty($filter)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$requests = $stmt->get_result();

/* ─────────────────────────────
   RETURN COMPONENT
───────────────────────────── */
if (isset($_POST['return_component'])) {
    $id = (int)$_POST['req_id'];

    $stmt = $conn->prepare("
        UPDATE requests 
        SET status='returned', actual_return_date=NOW() 
        WHERE id=?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $stmt2 = $conn->prepare("
        UPDATE components c
        JOIN requests r ON c.id = r.component_id
        SET c.stock_available = c.stock_available + 1
        WHERE r.id = ?
    ");
    $stmt2->bind_param("i", $id);
    $stmt2->execute();

    header("Location: dashboard_admin.php?tab=issued&returned=1");
    exit();
}

/* ─────────────────────────────
   ADD STOCK
───────────────────────────── */
if (isset($_POST['add_stock'])) {
    $cid = (int)$_POST['comp_id'];
    $qty = (int)$_POST['qty'];

    if ($qty > 0) {
        $stmt = $conn->prepare("
            UPDATE components 
            SET total_stock = total_stock + ?, 
                stock_available = stock_available + ? 
            WHERE id=?
        ");
        $stmt->bind_param("iii", $qty, $qty, $cid);
        $stmt->execute();
    }

    header("Location: dashboard_admin.php?tab=inventory");
    exit();
}

/* ─────────────────────────────
   REMOVE STOCK
───────────────────────────── */
if (isset($_POST['remove_stock'])) {
    $cid = (int)$_POST['comp_id'];
    $qty = (int)$_POST['qty'];

    if ($qty > 0) {
        $stmt = $conn->prepare("
            UPDATE components 
            SET total_stock = GREATEST(0, total_stock-?), 
                stock_available = GREATEST(0, stock_available-?) 
            WHERE id=?
        ");
        $stmt->bind_param("iii", $qty, $qty, $cid);
        $stmt->execute();
    }

    header("Location: dashboard_admin.php?tab=inventory");
    exit();
}

/* ─────────────────────────────
   ADD COMPONENT
───────────────────────────── */
if (isset($_POST['add_component'])) {
    $name = trim($_POST['component_name']);
    $code = trim($_POST['component_code'] ?? '');
    $qty  = (int)($_POST['total_qty'] ?? 0);

    if ($name !== '') {
        $stmt = $conn->prepare("
            INSERT INTO components 
            (component_name, component_code, total_stock, stock_available)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("ssii", $name, $code, $qty, $qty);
        $stmt->execute();
    }

    header("Location: dashboard_admin.php?tab=inventory");
    exit();
}

/* ─────────────────────────────
   DELETE COMPONENT
───────────────────────────── */
if (isset($_POST['delete_component'])) {
    $id = (int)$_POST['comp_id'];

    $stmt = $conn->prepare("DELETE FROM components WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: dashboard_admin.php?tab=inventory");
    exit();
}

/* ─────────────────────────────
   APPROVE REQUEST
───────────────────────────── */
if (isset($_POST['update_status'])) {
    $id   = (int)$_POST['req_id'];
    $mode = $_POST['mode'];

    if ($mode === "spot") {
        $status   = "issued";
        $schedule = date("Y-m-d H:i:s");
    } else {
        $status   = "approved";
        $date     = $_POST['scheduled_date'];
        $time     = $_POST['scheduled_time'];
        $schedule = $date . " " . $time;
    }

    $stmt = $conn->prepare("
        UPDATE requests 
        SET status=?, scheduled_date=? 
        WHERE id=?
    ");
    $stmt->bind_param("ssi", $status, $schedule, $id);
    $stmt->execute();

    header("Location: dashboard_admin.php");
    exit();
}

/* ─────────────────────────────
   REJECT REQUEST
───────────────────────────── */
if (isset($_POST['reject_req'])) {
    $id = (int)$_POST['req_id'];

    $stmt = $conn->prepare("
        UPDATE requests 
        SET status='rejected' 
        WHERE id=?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: dashboard_admin.php");
    exit();
}

/* ─────────────────────────────
   SUMMARY
───────────────────────────── */
$totalComponents = $conn->query("SELECT COUNT(*) c FROM components")->fetch_assoc()['c'];
$totalIssued     = $conn->query("SELECT COUNT(*) c FROM requests WHERE status='issued'")->fetch_assoc()['c'];
$totalUsers      = $conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'];
$totalPending    = $conn->query("SELECT COUNT(*) c FROM requests WHERE status='pending'")->fetch_assoc()['c'];

/* ─────────────────────────────
   ISSUED RECORDS (FIXED SAFE)
───────────────────────────── */
$issuedRecords = $conn->query("
SELECT 
    r.id,
    COALESCE(r.student_name, u.username, 'N/A') AS student_name,
    COALESCE(NULLIF(TRIM(r.roll_no), ''), NULLIF(TRIM(u.roll_no), ''), '') AS roll_no,
    COALESCE(NULLIF(TRIM(r.email), ''), NULLIF(TRIM(u.email), ''), '') AS email,
    r.component_name,
    r.component_id,
    r.created_at AS issue_date,
    r.scheduled_date AS return_date,
    r.actual_return_date,
    r.status,
    CASE 
        WHEN r.scheduled_date IS NULL THEN 0
        ELSE DATEDIFF(CURDATE(), DATE(r.scheduled_date))
    END AS days_overdue
FROM requests r
LEFT JOIN users u ON r.student_id = u.id
ORDER BY r.created_at DESC
");

/* ─────────────────────────────
   COMPONENTS
───────────────────────────── */
$components = $conn->query("
    SELECT c.*,
    (SELECT COUNT(*) FROM requests r 
     WHERE r.component_id = c.id AND r.status='issued') AS issued_count
    FROM components c
    ORDER BY c.component_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Lab System</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<style>
:root {
    --navy:   #0b1b3a;
    --blue:   #1e3a8a;
    --accent: #3b82f6;
    --light:  #eff4ff;
    --bg:     #f1f5fb;
    --white:  #ffffff;
    --border: #e2e8f0;
    --text:   #1e293b;
    --muted:  #64748b;
    --green:  #16a34a;
    --orange: #ea580c;
    --red:    #dc2626;
    --radius: 14px;
    --shadow: 0 2px 12px rgba(11,27,58,.08);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

/* ── TOPBAR ── */
.topbar {
    background: var(--navy); padding: 0 28px; height: 60px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 100;
}
.topbar-brand {
    font-family: 'Space Mono', monospace; font-size: 15px; color: #fff;
    letter-spacing: .04em; display: flex; align-items: center; gap: 10px;
}
.topbar-brand span {
    background: var(--accent); width: 28px; height: 28px; border-radius: 8px;
    display: grid; place-items: center; font-size: 13px;
}
.topbar-nav { display: flex; align-items: center; gap: 4px; }
.nav-tab {
    font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 500;
    color: #94a3b8; background: none; border: none; padding: 8px 16px;
    border-radius: 8px; cursor: pointer; text-decoration: none;
    transition: background .15s, color .15s;
}
.nav-tab:hover { background: rgba(255,255,255,.1); color: #fff; }
.nav-tab.active { background: rgba(59,130,246,.25); color: #93c5fd; }
.topbar-right { display: flex; align-items: center; gap: 12px; }
.admin-chip { font-size: 12px; color: #94a3b8; background: rgba(255,255,255,.07); padding: 4px 12px; border-radius: 20px; }
.logout-btn {
    font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 500;
    background: rgba(255,255,255,.12); color: #fff; border: 1px solid rgba(255,255,255,.18);
    padding: 6px 16px; border-radius: 8px; text-decoration: none; transition: background .2s;
}
.logout-btn:hover { background: rgba(255,255,255,.2); }

/* ── MAIN ── */
.main { padding: 28px 28px 60px; max-width: 1380px; margin: auto; }

/* ── TAB SECTIONS ── */
.tab-section { display: none; }
.tab-section.active { display: block; }

/* ── STAT CARDS ── */
.stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }
.stat-card {
    background: var(--white); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 20px 22px; display: flex; align-items: center; gap: 16px;
}
.stat-icon { width: 46px; height: 46px; border-radius: 12px; display: grid; place-items: center; font-size: 20px; flex-shrink: 0; }
.ic-blue   { background: #eff6ff; }
.ic-green  { background: #f0fdf4; }
.ic-amber  { background: #fff7ed; }
.ic-purple { background: #f5f3ff; }
.stat-label { font-size: 12px; color: var(--muted); font-weight: 400; margin-bottom: 3px; }
.stat-num   { font-size: 26px; font-weight: 600; font-family: 'Space Mono', monospace; line-height: 1; }

/* ── SECTION HEADER ── */
.sec-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
.sec-title { font-size: 15px; font-weight: 600; }

/* ── FILTERS ── */
.filters { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
.filter-btn {
    font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 500;
    padding: 6px 16px; border-radius: 8px; text-decoration: none;
    border: 1px solid var(--border); color: var(--muted); background: var(--white); transition: all .15s;
}
.filter-btn:hover, .filter-btn.active { background: var(--navy); color: #fff; border-color: var(--navy); }

/* ── TABLE CARD ── */
.table-card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-bottom: 28px; overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
thead th {
    background: var(--navy); color: #cbd5e1; font-size: 11px; font-weight: 500;
    letter-spacing: .07em; text-transform: uppercase; padding: 13px 16px; text-align: left; white-space: nowrap;
}
tbody tr { border-bottom: 1px solid #f1f5f9; transition: background .12s; }
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: #f8faff; }
tbody tr.overdue-row { background: #fff5f5; }
tbody tr.overdue-row:hover { background: #fee2e2; }
td { padding: 13px 16px; font-size: 13.5px; color: var(--text); vertical-align: middle; }

/* STATUS BADGE */
.badge { display: inline-block; font-size: 11px; font-weight: 600; letter-spacing: .04em; padding: 4px 11px; border-radius: 20px; }
.badge-pending  { background: #fff7ed; color: #c2410c; }
.badge-approved { background: #eff6ff; color: #1d4ed8; }
.badge-issued   { background: #f0fdf4; color: #15803d; }
.badge-returned { background: #f5f3ff; color: #7c3aed; }
.badge-rejected { background: #fef2f2; color: #b91c1c; }
.badge-overdue  { background: #fef2f2; color: #b91c1c; }

/* ACTION BUTTONS */
.action-wrap { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
.btn {
    font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 500;
    padding: 6px 13px; border: none; border-radius: 7px;
    cursor: pointer; transition: opacity .15s, transform .1s; white-space: nowrap;
}
.btn:hover { opacity: .87; }
.btn:active { transform: scale(.97); }
.btn-approve  { background: #1e3a8a; color: #fff; }
.btn-reject   { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
.btn-return   { background: #16a34a; color: #fff; }
.btn-fine     { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
.btn-stock-add { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size:12px; padding:5px 11px; border-radius:7px; cursor:pointer; font-family:'DM Sans',sans-serif; font-weight:500; }
.btn-stock-rem { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size:12px; padding:5px 11px; border-radius:7px; cursor:pointer; font-family:'DM Sans',sans-serif; font-weight:500; }

/* ── INVENTORY TWO-COL ── */
.two-col-inv { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-bottom: 28px; }
.panel { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; }
.panel h3 { font-size: 14px; font-weight: 600; margin-bottom: 16px; }
.inv-form { display: flex; flex-direction: column; gap: 10px; }
.inv-form input[type=text], .inv-form input[type=number] {
    width: 100%; padding: 9px 14px; border: 1px solid var(--border); border-radius: 8px;
    font-size: 13px; font-family: 'DM Sans', sans-serif; outline: none; transition: border .15s;
}
.inv-form input:focus { border-color: var(--accent); }
.inv-form label { font-size: 12px; font-weight: 500; color: var(--muted); margin-bottom: 2px; display:block; }
.btn-add {
    font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 500;
    background: var(--accent); color: #fff; border: none; padding: 10px 18px;
    border-radius: 8px; cursor: pointer; transition: background .15s;
}
.btn-add:hover { background: var(--blue); }

/* FINE PILL */
.fine-pill { display: inline-block; background: #fef2f2; color: #b91c1c; font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 20px; }

/* ── OLD COMPONENTS PANEL ── */
.add-form { display: flex; gap: 8px; }
.add-form input[type=text] { flex: 1; padding: 9px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; font-family: 'DM Sans', sans-serif; outline: none; transition: border .15s; }
.add-form input[type=text]:focus { border-color: var(--accent); }
.comp-list { margin-top: 16px; display: flex; flex-direction: column; gap: 6px; }
.comp-row { display: flex; align-items: center; justify-content: space-between; padding: 9px 13px; background: var(--bg); border-radius: 8px; font-size: 13px; }
.comp-name { font-weight: 500; }
.comp-id { font-size: 11px; color: var(--muted); font-family: 'Space Mono', monospace; }
.btn-del { font-size: 11px; font-weight: 500; background: none; border: 1px solid #fecaca; color: #b91c1c; padding: 4px 10px; border-radius: 6px; cursor: pointer; transition: background .12s; }
.btn-del:hover { background: #fef2f2; }

/* ── MODAL OVERLAY ── */
.overlay { display: none; position: fixed; inset: 0; background: rgba(11,27,58,.55); backdrop-filter: blur(3px); z-index: 200; align-items: center; justify-content: center; }
.overlay.open { display: flex; }
.modal { background: var(--white); border-radius: 18px; width: 420px; padding: 28px; animation: popIn .22s ease; box-shadow: 0 24px 60px rgba(11,27,58,.22); }
@keyframes popIn { from { transform: scale(.94) translateY(10px); opacity: 0; } to { transform: scale(1) translateY(0); opacity: 1; } }
.modal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
.modal-title { font-size: 16px; font-weight: 600; }
.modal-close { width: 30px; height: 30px; border-radius: 8px; border: 1px solid var(--border); background: none; cursor: pointer; font-size: 16px; display: grid; place-items: center; color: var(--muted); transition: background .12s; }
.modal-close:hover { background: var(--bg); }

/* OPTION CARDS */
.option-cards { display: flex; flex-direction: column; gap: 12px; margin-bottom: 22px; }
.option-card { border: 2px solid var(--border); border-radius: 12px; padding: 16px 18px; cursor: pointer; transition: border-color .15s, background .15s; display: flex; align-items: flex-start; gap: 14px; }
.option-card:hover { border-color: var(--accent); background: #f8faff; }
.option-card.selected { border-color: var(--accent); background: #eff6ff; }
.option-card input[type=radio] { display: none; }
.option-icon { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; font-size: 18px; flex-shrink: 0; margin-top: 1px; }
.oi-schedule { background: #eff6ff; }
.oi-spot     { background: #f0fdf4; }
.option-text-label { font-size: 14px; font-weight: 600; margin-bottom: 3px; }
.option-text-desc  { font-size: 12px; color: var(--muted); line-height: 1.5; }

/* SCHEDULE FIELDS */
.schedule-fields { display: none; flex-direction: column; gap: 10px; margin-bottom: 18px; padding: 14px; background: var(--bg); border-radius: 10px; }
.schedule-fields.show { display: flex; }
.field-label { font-size: 12px; font-weight: 500; color: var(--muted); margin-bottom: 4px; }
.field-input { font-family: 'DM Sans', sans-serif; font-size: 13px; width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; outline: none; background: var(--white); transition: border .15s; }
.field-input:focus { border-color: var(--accent); }
.field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.btn-confirm { font-family: 'DM Sans', sans-serif; width: 100%; padding: 12px; background: var(--navy); color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: background .15s; }
.btn-confirm:hover { background: var(--blue); }

/* Fine Modal */
.fine-box { background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 18px; text-align: center; margin: 10px 0 20px; }
.fine-amount { font-size: 32px; font-weight: 700; font-family: 'Space Mono', monospace; color: #b91c1c; }
.fine-meta { font-size: 12px; color: #c2410c; margin-top: 4px; }

/* Stock Modal */
.stock-modal { width: 360px; }
.qty-input { width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px; font-family:'DM Sans',sans-serif; margin: 8px 0 16px; outline:none; }
.qty-input:focus { border-color: var(--accent); }

/* Notify Toast */
.toast { position: fixed; bottom: 28px; right: 28px; background: #16a34a; color: #fff; padding: 14px 22px; border-radius: 12px; font-size: 14px; font-weight: 500; box-shadow: 0 8px 24px rgba(22,163,74,.35); z-index: 999; transform: translateY(80px); opacity: 0; transition: all .35s cubic-bezier(.34,1.56,.64,1); }
.toast.show { transform: translateY(0); opacity: 1; }

/* ── EMPTY ── */
.empty { text-align: center; padding: 48px 20px; color: var(--muted); font-size: 14px; }

/* ── RESPONSIVE ── */
@media (max-width: 900px) {
    .stats { grid-template-columns: repeat(2,1fr); }
    .two-col-inv { grid-template-columns: 1fr; }
}
@media (max-width: 600px) {
    .main { padding: 16px; }
    .stats { grid-template-columns: repeat(2,1fr); gap: 10px; }
    .modal { width: 95vw; padding: 20px; }
    .topbar-nav { display: none; }
}
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <div class="topbar-brand">
        <span>🔬</span> Lab Management
    </div>
    <nav class="topbar-nav">
        <a href="?tab=requests"  class="nav-tab <?= $activeTab === 'requests'  ? 'active' : '' ?>">📋 Requests</a>
        <a href="?tab=issued"    class="nav-tab <?= $activeTab === 'issued'    ? 'active' : '' ?>">📤 Issued Records</a>
        <a href="?tab=inventory" class="nav-tab <?= $activeTab === 'inventory' ? 'active' : '' ?>">🗃️ Inventory</a>
    </nav>
    <div class="topbar-right">
        <span class="admin-chip">Administrator</span>
        <a class="logout-btn" href="logout.php">Sign out</a>
    </div>
</div>

<div class="main">

    <!-- STAT CARDS -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-icon ic-blue">📦</div>
            <div>
                <div class="stat-label">Components</div>
                <div class="stat-num"><?= $totalComponents ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-green">✅</div>
            <div>
                <div class="stat-label">Issued</div>
                <div class="stat-num"><?= $totalIssued ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-amber">⏳</div>
            <div>
                <div class="stat-label">Pending</div>
                <div class="stat-num"><?= $totalPending ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon ic-purple">👥</div>
            <div>
                <div class="stat-label">Students</div>
                <div class="stat-num"><?= $totalUsers ?></div>
            </div>
        </div>
    </div>


    <!-- ══════════════ TAB: REQUESTS ══════════════ -->
    <div class="tab-section <?= $activeTab === 'requests' ? 'active' : '' ?>" id="tab-requests">
        <div class="sec-header">
            <span class="sec-title">Requests</span>
        </div>
        <div class="filters">
            <a href="?tab=requests"                 class="filter-btn <?= ($filter==='' && $activeTab==='requests') ? 'active' : '' ?>">All</a>
            <a href="?tab=requests&status=pending"  class="filter-btn <?= $filter==='pending'  ? 'active' : '' ?>">Pending</a>
            <a href="?tab=requests&status=approved" class="filter-btn <?= $filter==='approved' ? 'active' : '' ?>">Approved</a>
            <a href="?tab=requests&status=issued"   class="filter-btn <?= $filter==='issued'   ? 'active' : '' ?>">Issued</a>
            <a href="?tab=requests&status=returned" class="filter-btn <?= $filter==='returned' ? 'active' : '' ?>">Returned</a>
        </div>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Component</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $hasRows = false;
                while ($r = $requests->fetch_assoc()):
                    $hasRows = true;
                ?>
                <tr>
                    <td style="color:var(--muted);font-family:'Space Mono',monospace;font-size:12px"><?= $r['id'] ?></td>
                    <td style="font-weight:500"><?= htmlspecialchars($r['username']) ?></td>
                    <td><?= htmlspecialchars($r['component_name'] ?? '—') ?></td>
                    <td><span class="badge badge-<?= htmlspecialchars($r['status']) ?>"><?= ucfirst(htmlspecialchars($r['status'])) ?></span></td>
                    <td>
                        <div class="action-wrap">
                            <?php if ($r['status'] === 'pending' || $r['status'] === 'approved'): ?>
                            <button class="btn btn-approve"
                                onclick="openModal(<?= (int)$r['id'] ?>, '<?= htmlspecialchars($r['username']) ?>', '<?= htmlspecialchars($r['component_name'] ?? '') ?>')">
                                Approve
                            </button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Reject this request?')">
                                <input type="hidden" name="req_id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-reject" name="reject_req">Reject</button>
                            </form>
                            <?php else: ?>
                            <span style="font-size:12px;color:var(--muted);">—</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if (!$hasRows): ?>
                <tr><td colspan="5"><div class="empty">No requests found.</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>


    <!-- ══════════════ TAB: ISSUED RECORDS ══════════════ -->
    <div class="tab-section <?= $activeTab === 'issued' ? 'active' : '' ?>" id="tab-issued">
        <div class="sec-header">
            <span class="sec-title">Issued Records</span>
        </div>
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Component Name</th>
                        <th>Component ID</th>
                        <th>Issue Date</th>
                        <th>Return Date</th>
                        <th>Overdue / Fine</th>
                        <th>Return Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $hasIssued = false;
                while ($ir = $issuedRecords->fetch_assoc()):
                    $hasIssued = true;
                    $daysOverdue = (int)$ir['days_overdue'];
                    $isOverdue   = ($ir['status'] === 'issued' && $daysOverdue > 0);
                    $fine        = $isOverdue ? $daysOverdue * 10 : 0;
                    $isReturned  = ($ir['status'] === 'returned');
                ?>
                <tr class="<?= $isOverdue ? 'overdue-row' : '' ?>">
                    <td style="color:var(--muted);font-family:'Space Mono',monospace;font-size:12px"><?= $ir['id'] ?></td>
                    <td style="font-weight:500"><?= htmlspecialchars($ir['student_name']) ?></td>
                    <td><?= htmlspecialchars($ir['component_name'] ?? '—') ?></td>
                    <td style="font-family:'Space Mono',monospace;font-size:12px;color:var(--muted)"><?= htmlspecialchars($ir['component_id'] ?? '—') ?></td>
                    <td style="color:var(--muted);font-size:12.5px"><?= $ir['issue_date'] ? date('d M Y', strtotime($ir['issue_date'])) : '—' ?></td>
                    <td style="color:var(--muted);font-size:12.5px"><?= $ir['return_date'] ? date('d M Y', strtotime($ir['return_date'])) : '—' ?></td>
                    <td>
                        <?php if ($isOverdue): ?>
                            <span class="badge badge-overdue">⚠️ Overdue</span><br>
                            <span class="fine-pill" style="margin-top:4px;display:inline-block">₹<?= $fine ?> (<?= $daysOverdue ?> days)</span>
                        <?php elseif ($isReturned && $ir['return_date'] && $ir['actual_return_date']): ?>
                            <?php
                            $lateDays = max(0, (int)((strtotime($ir['actual_return_date']) - strtotime($ir['return_date'])) / 86400));
                            $lateFine = $lateDays * 10;
                            ?>
                            <?php if ($lateFine > 0): ?>
                                <span class="fine-pill">₹<?= $lateFine ?> charged</span>
                            <?php else: ?>
                                <span style="color:var(--green);font-size:12px;font-weight:600">✓ On time</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:12px">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isReturned): ?>
                            <span class="badge badge-returned">Returned</span>
                        <?php else: ?>
                            <span class="badge badge-issued">Not Returned</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-wrap">
                            <?php if ($isOverdue): ?>
                            <button class="btn btn-fine"
                                onclick="showFine(<?= $fine ?>, <?= $daysOverdue ?>, '<?= htmlspecialchars($ir['student_name']) ?>')">
                                View Fine
                            </button>
                            <?php endif; ?>
                            <?php if (!$isReturned): ?>
                            <form method="POST" style="display:inline"
                                  onsubmit="return confirm('Mark this component as returned?')">
                                <input type="hidden" name="req_id" value="<?= (int)$ir['id'] ?>">
                                <button class="btn btn-return" name="return_component">↩ Return</button>
                            </form>
                            <?php endif; ?>
                            <?php if ($isReturned): ?>
                            <span style="font-size:12px;color:var(--muted)">—</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if (!$hasIssued): ?>
                <tr><td colspan="9"><div class="empty">No issued records found.</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>


    <!-- ══════════════ TAB: INVENTORY ══════════════ -->
    <div class="tab-section <?= $activeTab === 'inventory' ? 'active' : '' ?>" id="tab-inventory">
        <div class="sec-header">
            <span class="sec-title">Inventory Management</span>
        </div>

        <div class="two-col-inv">
            <!-- ADD NEW COMPONENT TYPE -->
            <div class="panel">
                <h3>➕ Add New Component Type</h3>
                <form method="POST" class="inv-form">
                    <div>
                        <label>Component Name</label>
                        <input type="text" name="component_name" placeholder="e.g. Arduino Uno" required>
                    </div>
                    <div>
                        <label>Component ID / Code</label>
                        <input type="text" name="component_code" placeholder="e.g. ARD-001">
                    </div>
                    <div>
                        <label>Total Stock Quantity</label>
                        <input type="number" name="total_qty" placeholder="e.g. 10" min="0" required>
                    </div>
                    <button class="btn-add" name="add_component" type="submit">+ Add Component</button>
                </form>
            </div>

            <!-- COMPONENT STOCK OVERVIEW -->
            <div class="panel" style="padding:0;overflow:hidden">
                <div style="padding:18px 22px 14px;border-bottom:1px solid var(--border)">
                    <h3 style="margin:0">📊 Component Stock Overview</h3>
                </div>
                <div style="overflow-x:auto">
                <table>
                    <thead>
                        <tr>
                            <th>Component Name</th>
                            <th>Total Stock</th>
                            <th>Issued</th>
                            <th>Remaining</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $hasComp = false;
                    while ($c = $components->fetch_assoc()):
                        $hasComp = true;
                        $remaining = max(0, (int)$c['stock_available']);
                    ?>
                    <tr>
                        <td>
                            <span class="comp-name"><?= htmlspecialchars($c['component_name']) ?></span><br>
                            <span class="comp-id">#<?= htmlspecialchars($c['component_code'] ?? $c['id']) ?></span>
                        </td>
                        <td style="font-family:'Space Mono',monospace;font-size:13px"><?= (int)$c['total_stock'] ?></td>
                        <td>
                            <span class="badge badge-issued"><?= (int)$c['issued_count'] ?></span>
                        </td>
                        <td>
                            <?php if ($remaining <= 2): ?>
                                <span style="color:var(--red);font-weight:600;font-family:'Space Mono',monospace"><?= $remaining ?> ⚠️</span>
                            <?php else: ?>
                                <span style="color:var(--green);font-weight:600;font-family:'Space Mono',monospace"><?= $remaining ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-wrap">
                                <button class="btn-stock-add"
                                    onclick="openStockModal(<?= (int)$c['id'] ?>, '<?= htmlspecialchars($c['component_name']) ?>', 'add')">
                                    + Add Stock
                                </button>
                                <button class="btn-stock-rem"
                                    onclick="openStockModal(<?= (int)$c['id'] ?>, '<?= htmlspecialchars($c['component_name']) ?>', 'remove')">
                                    − Remove
                                </button>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this component?')">
                                    <input type="hidden" name="comp_id" value="<?= (int)$c['id'] ?>">
                                    <button class="btn-del" name="delete_component">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if (!$hasComp): ?>
                    <tr><td colspan="5"><div class="empty">No components in inventory.</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>


</div><!-- /main -->

<!-- Toast Notification -->
<div class="toast" id="toast">✅ Component successfully returned!</div>

<!-- ═══════════════ APPROVE MODAL ═══════════════ -->
<div class="overlay" id="overlay" onclick="handleOverlayClick(event)">
<div class="modal" id="modal">
    <div class="modal-head">
        <div>
            <div class="modal-title">Approve Request</div>
            <div id="modal-sub" style="font-size:12px;color:var(--muted);margin-top:3px"></div>
        </div>
        <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <form method="POST" id="approveForm">
        <input type="hidden" name="req_id" id="req_id">
        <div class="option-cards">
            <label class="option-card selected" id="card-schedule" onclick="selectMode('schedule')">
                <input type="radio" name="mode" value="schedule" id="mode-schedule" checked>
                <div class="option-icon oi-schedule">📅</div>
                <div>
                    <div class="option-text-label">Schedule Pickup</div>
                    <div class="option-text-desc">Set a specific date and time for the student to collect the component.</div>
                </div>
            </label>
            <label class="option-card" id="card-spot" onclick="selectMode('spot')">
                <input type="radio" name="mode" value="spot" id="mode-spot">
                <div class="option-icon oi-spot">⚡</div>
                <div>
                    <div class="option-text-label">Issue On the Spot</div>
                    <div class="option-text-desc">Mark as issued immediately — no scheduling needed.</div>
                </div>
            </label>
        </div>
        <div class="schedule-fields show" id="schedule-fields">
            <div class="field-row">
                <div>
                    <div class="field-label">Pickup Date</div>
                    <input type="date" name="scheduled_date" class="field-input" id="inp-date">
                </div>
                <div>
                    <div class="field-label">Pickup Time</div>
                    <input type="time" name="scheduled_time" class="field-input" id="inp-time">
                </div>
            </div>
        </div>
        <button type="submit" class="btn-confirm" name="update_status">Confirm Approval</button>
    </form>
</div>
</div>

<!-- ═══════════════ FINE MODAL ═══════════════ -->
<div class="overlay" id="fine-overlay" onclick="if(event.target===this)this.classList.remove('open')">
<div class="modal" style="width:360px">
    <div class="modal-head">
        <div class="modal-title">💰 Fine Details</div>
        <button class="modal-close" onclick="document.getElementById('fine-overlay').classList.remove('open')">✕</button>
    </div>
    <div class="fine-box">
        <div class="fine-amount" id="fine-amt">₹0</div>
        <div class="fine-meta" id="fine-meta">0 days overdue × ₹10/day</div>
    </div>
    <div style="font-size:13px;color:var(--muted);text-align:center;margin-bottom:18px">
        Student: <strong id="fine-student" style="color:var(--text)"></strong>
    </div>
    <button class="btn-confirm" onclick="document.getElementById('fine-overlay').classList.remove('open')">Close</button>
</div>
</div>

<!-- ═══════════════ STOCK MODAL ═══════════════ -->
<div class="overlay" id="stock-overlay" onclick="if(event.target===this)this.classList.remove('open')">
<div class="modal stock-modal">
    <div class="modal-head">
        <div>
            <div class="modal-title" id="stock-modal-title">Adjust Stock</div>
            <div id="stock-modal-sub" style="font-size:12px;color:var(--muted);margin-top:3px"></div>
        </div>
        <button class="modal-close" onclick="document.getElementById('stock-overlay').classList.remove('open')">✕</button>
    </div>
    <form method="POST" id="stockForm">
        <input type="hidden" name="comp_id" id="stock-comp-id">
        <div class="field-label" style="margin-bottom:4px">Quantity</div>
        <input type="number" name="qty" class="qty-input" min="1" placeholder="Enter quantity" required>
        <button type="submit" class="btn-confirm" id="stock-submit-btn" name="add_stock">Confirm</button>
    </form>
</div>
</div>


<script>
// ── APPROVE MODAL ──
function openModal(id, student, component) {
    document.getElementById('req_id').value = id;
    document.getElementById('modal-sub').textContent = student + ' · ' + (component || 'Unknown component');
    selectMode('schedule');
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('inp-date').min = today;
    document.getElementById('overlay').classList.add('open');
}
function closeModal() { document.getElementById('overlay').classList.remove('open'); }
function handleOverlayClick(e) { if (e.target === document.getElementById('overlay')) closeModal(); }
function selectMode(mode) {
    const cards  = { schedule: document.getElementById('card-schedule'), spot: document.getElementById('card-spot') };
    const radios = { schedule: document.getElementById('mode-schedule'), spot: document.getElementById('mode-spot') };
    const fields = document.getElementById('schedule-fields');
    Object.keys(cards).forEach(k => cards[k].classList.toggle('selected', k === mode));
    radios[mode].checked = true;
    if (mode === 'schedule') {
        fields.classList.add('show');
        document.getElementById('inp-date').required = true;
        document.getElementById('inp-time').required = true;
    } else {
        fields.classList.remove('show');
        document.getElementById('inp-date').required = false;
        document.getElementById('inp-time').required = false;
    }
}

// ── FINE MODAL ──
function showFine(fine, days, student) {
    document.getElementById('fine-amt').textContent = '₹' + fine;
    document.getElementById('fine-meta').textContent = days + ' days overdue × ₹10/day';
    document.getElementById('fine-student').textContent = student;
    document.getElementById('fine-overlay').classList.add('open');
}

// ── STOCK MODAL ──
function openStockModal(compId, compName, action) {
    document.getElementById('stock-comp-id').value = compId;
    document.getElementById('stock-modal-sub').textContent = compName;
    const btn = document.getElementById('stock-submit-btn');
    if (action === 'add') {
        document.getElementById('stock-modal-title').textContent = '➕ Add Stock';
        btn.textContent = 'Add Stock';
        btn.name = 'add_stock';
    } else {
        document.getElementById('stock-modal-title').textContent = '➖ Remove Stock';
        btn.textContent = 'Remove Stock';
        btn.name = 'remove_stock';
    }
    document.getElementById('stock-overlay').classList.add('open');
}

// ── TOAST ──
<?php if (isset($_GET['returned'])): ?>
window.addEventListener('load', () => showToast());
<?php endif; ?>
function showToast() {
    const t = document.getElementById('toast');
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3500);
}

// ── KEYBOARD ──
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        closeModal();
        document.getElementById('fine-overlay').classList.remove('open');
        document.getElementById('stock-overlay').classList.remove('open');
    }
});
</script>
</body>
</html>