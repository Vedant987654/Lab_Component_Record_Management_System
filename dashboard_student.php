<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    session_destroy();
    header("Location: student_login.php");
    exit();
}

/* FETCH REQUESTS */
$stmt2 = $conn->prepare("SELECT * FROM requests WHERE student_id=? ORDER BY created_at DESC");
$stmt2->bind_param("i", $userId);
$stmt2->execute();
$requests = $stmt2->get_result();

/* COUNTS */
$stmt3 = $conn->prepare("SELECT COUNT(*) c FROM requests WHERE student_id=?");
$stmt3->bind_param("i", $userId);
$stmt3->execute();
$totalRequests = $stmt3->get_result()->fetch_assoc()['c'];

$stmt4 = $conn->prepare("SELECT COUNT(*) c FROM requests WHERE student_id=? AND status='pending'");
$stmt4->bind_param("i", $userId);
$stmt4->execute();
$pendingRequests = $stmt4->get_result()->fetch_assoc()['c'];

/* UPCOMING SCHEDULED PICKUP */
$stmt5 = $conn->prepare("
    SELECT * FROM requests 
    WHERE student_id=? AND status='approved' AND scheduled_date IS NOT NULL 
    ORDER BY scheduled_date ASC LIMIT 1
");
$stmt5->bind_param("i", $userId);
$stmt5->execute();
$upcoming = $stmt5->get_result()->fetch_assoc();

/* COMPONENTS — load into array so we can use in both PHP loop and JS */
$compResult    = $conn->query("SELECT * FROM components ORDER BY component_name");
$componentsList = [];
while ($row = $compResult->fetch_assoc()) $componentsList[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard — Lab System</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<style>
:root {
    --navy:   #0b1b3a;
    --blue:   #1e3a8a;
    --accent: #3b82f6;
    --bg:     #f0f4fa;
    --white:  #ffffff;
    --border: #e2e8f0;
    --text:   #1e293b;
    --muted:  #64748b;
    --r:      14px;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

/* ── TOPBAR ── */
.topbar {
    background: var(--navy); height: 58px; padding: 0 28px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 200;
    border-bottom: 1px solid rgba(255,255,255,.06);
}
.brand { font-family: 'Space Mono', monospace; font-size: 14px; color: #fff; display: flex; align-items: center; gap: 9px; letter-spacing: .03em; }
.brand-icon { background: var(--accent); width: 26px; height: 26px; border-radius: 7px; display: grid; place-items: center; font-size: 13px; }
.topbar-r { display: flex; align-items: center; gap: 10px; }
.u-chip { font-size: 12px; color: #94a3b8; background: rgba(255,255,255,.07); padding: 4px 12px; border-radius: 20px; }
.logout-a {
    font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 500;
    background: rgba(255,255,255,.1); color: #fff;
    border: 1px solid rgba(255,255,255,.15); padding: 5px 15px;
    border-radius: 8px; text-decoration: none; transition: background .2s;
}
.logout-a:hover { background: rgba(255,255,255,.2); }

/* ── LAYOUT ── */
.main { padding: 28px 28px 70px; max-width: 1120px; margin: auto; }
.pg-header { margin-bottom: 26px; }
.pg-header h1 { font-size: 21px; font-weight: 600; }
.pg-header p  { font-size: 13px; color: var(--muted); margin-top: 3px; }

/* ── STATS ── */
.stats { display: grid; grid-template-columns: repeat(3,1fr); gap: 14px; margin-bottom: 22px; }
.sc {
    background: var(--white); border: 1px solid var(--border);
    border-radius: var(--r); padding: 18px 20px;
    display: flex; align-items: center; gap: 14px;
}
.si { width: 42px; height: 42px; border-radius: 11px; display: grid; place-items: center; font-size: 19px; flex-shrink: 0; }
.si-b { background: #eff6ff; }
.si-a { background: #fff7ed; }
.si-t { background: #f0fdfa; }
.sl { font-size: 11px; color: var(--muted); margin-bottom: 3px; text-transform: uppercase; letter-spacing: .04em; }
.sv { font-size: 25px; font-weight: 600; font-family: 'Space Mono', monospace; line-height: 1; }
.req-btn {
    font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 600;
    background: var(--accent); color: #fff; border: none;
    padding: 9px 20px; border-radius: 9px; cursor: pointer; margin-top: 7px;
    transition: background .15s, transform .1s;
}
.req-btn:hover  { background: #2563eb; }
.req-btn:active { transform: scale(.97); }

/* ── PICKUP BANNER ── */
.pb {
    background: var(--navy); border-radius: var(--r);
    padding: 20px 24px; margin-bottom: 22px;
    display: flex; align-items: center; gap: 18px;
    position: relative; overflow: hidden;
    border: 1px solid rgba(59,130,246,.22);
}
.pb::before {
    content: ''; position: absolute; right: -30px; top: -40px;
    width: 160px; height: 160px;
    background: radial-gradient(circle, rgba(59,130,246,.16) 0%, transparent 70%);
    pointer-events: none;
}
.pb-icon { width: 50px; height: 50px; border-radius: 13px; background: rgba(59,130,246,.18); display: grid; place-items: center; font-size: 22px; flex-shrink: 0; z-index: 1; }
.pb-body { flex: 1; z-index: 1; }
.pb-eye  { font-size: 10px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #60a5fa; margin-bottom: 5px; }
.pb-name { font-size: 16px; font-weight: 600; color: #fff; margin-bottom: 10px; }
.pb-chips { display: flex; gap: 8px; flex-wrap: wrap; }
.pb-chip {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.11);
    border-radius: 20px; padding: 5px 12px;
    font-size: 12px; font-weight: 500; color: #e2e8f0;
}

/* ── TABLE ── */
.sec-ttl { font-size: 14px; font-weight: 600; margin-bottom: 12px; }
.tbl-card { background: var(--white); border: 1px solid var(--border); border-radius: var(--r); overflow: hidden; }
table { width: 100%; border-collapse: collapse; }
thead th {
    background: var(--navy); color: #94a3b8;
    font-size: 10.5px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase;
    padding: 12px 16px; text-align: left;
}
tbody tr { border-bottom: 1px solid #f1f5f9; transition: background .1s; }
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: #f8faff; }
td { padding: 12px 16px; font-size: 13.5px; vertical-align: middle; }

.comp-cell { display: flex; align-items: center; gap: 8px; }
.cid-tag {
    font-family: 'Space Mono', monospace; font-size: 10px; font-weight: 700;
    background: #f1f5f9; color: #475569;
    padding: 3px 7px; border-radius: 5px;
    border: 1px solid #e2e8f0; white-space: nowrap; flex-shrink: 0;
}
.cname { font-weight: 500; }

.badge { display: inline-block; font-size: 11px; font-weight: 600; letter-spacing: .03em; padding: 4px 10px; border-radius: 20px; }
.badge-pending  { background: #fff7ed; color: #c2410c; }
.badge-approved { background: #eff6ff; color: #1d4ed8; }
.badge-issued   { background: #f0fdf4; color: #15803d; }
.badge-returned { background: #f5f3ff; color: #7c3aed; }
.badge-rejected { background: #fef2f2; color: #b91c1c; }
.badge-overdue  { background: #fef2f2; color: #b91c1c; }

.sp { display: inline-flex; align-items: center; gap: 5px; background: #eff6ff; color: #1d4ed8; border-radius: 20px; padding: 4px 10px; font-size: 11px; font-weight: 500; white-space: nowrap; }
.sn { color: var(--muted); font-size: 12px; }
.empty { text-align: center; padding: 52px 20px; color: var(--muted); font-size: 14px; }

/* ── OVERLAY / MODAL ── */
.overlay {
    display: none; position: fixed; inset: 0;
    background: rgba(11,27,58,.6); backdrop-filter: blur(4px);
    z-index: 300; align-items: center; justify-content: center; padding: 16px;
}
.overlay.open { display: flex; }
.modal {
    background: var(--white); border-radius: 20px;
    width: 100%; max-width: 500px; max-height: 92vh; overflow-y: auto;
    padding: 28px; animation: popIn .2s ease;
    box-shadow: 0 28px 70px rgba(11,27,58,.28);
}
@keyframes popIn {
    from { transform: scale(.93) translateY(12px); opacity: 0; }
    to   { transform: scale(1) translateY(0); opacity: 1; }
}
.mhead { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 22px; }
.mttl { font-size: 17px; font-weight: 600; }
.msub { font-size: 12px; color: var(--muted); margin-top: 3px; }
.mcls {
    width: 30px; height: 30px; border-radius: 8px;
    border: 1px solid var(--border); background: none;
    cursor: pointer; font-size: 15px; display: grid; place-items: center; color: var(--muted); flex-shrink: 0;
}
.mcls:hover { background: var(--bg); }

.divider {
    font-size: 11px; font-weight: 700; letter-spacing: .08em;
    text-transform: uppercase; color: var(--muted);
    margin: 4px 0 14px; display: flex; align-items: center; gap: 8px;
}
.divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }

.field { margin-bottom: 13px; }
.field label { display: block; font-size: 12px; font-weight: 500; color: var(--muted); margin-bottom: 5px; }
.field input, .field select {
    font-family: 'DM Sans', sans-serif; width: 100%;
    padding: 10px 13px; border: 1px solid var(--border);
    border-radius: 9px; font-size: 13.5px; outline: none;
    background: var(--white); color: var(--text); transition: border .15s, box-shadow .15s;
}
.field input:focus, .field select:focus {
    border-color: var(--accent); box-shadow: 0 0 0 3px rgba(59,130,246,.1);
}
.frow { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

/* COMPONENT ID PREVIEW */
.cid-preview {
    margin-top: 8px; padding: 10px 14px;
    background: #f8fafc; border: 1px solid var(--border);
    border-radius: 9px; display: flex; align-items: center; gap: 10px;
    transition: opacity .2s;
}
.cid-preview.hidden { display: none; }
.cid-preview-badge {
    font-family: 'Space Mono', monospace; font-size: 13px; font-weight: 700;
    color: var(--accent); background: #eff6ff;
    border: 1px solid #bfdbfe; border-radius: 7px;
    padding: 4px 10px; white-space: nowrap; flex-shrink: 0;
}
.cid-preview-meta { font-size: 12px; color: var(--muted); line-height: 1.4; }
.cid-preview-meta strong { display: block; font-size: 13px; color: var(--text); font-weight: 500; }

.btn-row { display: flex; flex-direction: column; gap: 8px; margin-top: 10px; }
.btn-sub {
    font-family: 'DM Sans', sans-serif; width: 100%; padding: 13px;
    background: var(--navy); color: #fff; border: none;
    border-radius: 10px; font-size: 14px; font-weight: 600;
    cursor: pointer; transition: background .15s;
}
.btn-sub:hover { background: var(--blue); }
.btn-can {
    font-family: 'DM Sans', sans-serif; width: 100%; padding: 11px;
    background: none; color: var(--muted);
    border: 1px solid var(--border); border-radius: 10px; font-size: 13px; cursor: pointer;
}
.btn-can:hover { background: var(--bg); }

@media (max-width: 680px) {
    .stats { grid-template-columns: 1fr 1fr; }
    .main  { padding: 14px 14px 60px; }
    .frow  { grid-template-columns: 1fr; }
    .pb    { flex-direction: column; align-items: flex-start; gap: 12px; }
}
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <div class="brand">
        <div class="brand-icon">🔬</div>
        Lab System
    </div>
    <div class="topbar-r">
        <span class="u-chip"><?= htmlspecialchars($user['username']) ?></span>
        <a class="logout-a" href="logout.php">Sign out</a>
    </div>
</div>

<div class="main">

    <!-- PAGE HEADER -->
    <div class="pg-header">
        <h1>Welcome back, <?= htmlspecialchars($user['name'] ?? $user['username']) ?> 👋</h1>
        <p><?= date('l, d F Y') ?></p>
    </div>

    <!-- STATS -->
    <div class="stats">
        <div class="sc">
            <div class="si si-b">📋</div>
            <div><div class="sl">Total Requests</div><div class="sv"><?= $totalRequests ?></div></div>
        </div>
        <div class="sc">
            <div class="si si-a">⏳</div>
            <div><div class="sl">Pending</div><div class="sv"><?= $pendingRequests ?></div></div>
        </div>
        <div class="sc">
            <div class="si si-t">➕</div>
            <div>
                <div class="sl">Borrow a component</div>
                <button class="req-btn" onclick="openModal()">+ New Request</button>
            </div>
        </div>
    </div>

    <!-- PICKUP BANNER -->
    <?php if ($upcoming):
        $ts  = strtotime($upcoming['scheduled_date']);
        $dDt = $ts ? date('D, d M Y', $ts) : $upcoming['scheduled_date'];
        $dTm = $ts ? date('h:i A', $ts)    : '';
    ?>
    <div class="pb">
        <div class="pb-icon">📅</div>
        <div class="pb-body">
            <div class="pb-eye">Upcoming Pickup</div>
            <div class="pb-name"><?= htmlspecialchars($upcoming['component_name'] ?? 'Component') ?></div>
            <div class="pb-chips">
                <span class="pb-chip">📆 <?= htmlspecialchars($dDt) ?></span>
                <?php if ($dTm): ?>
                <span class="pb-chip">🕐 <?= htmlspecialchars($dTm) ?></span>
                <?php endif; ?>
                <span class="pb-chip">✅ Visit the lab at this time</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- REQUESTS TABLE -->
    <div class="sec-ttl">My Requests</div>
    <div class="tbl-card">
        <table>
            <thead>
                <tr>
                    <th>Component</th>
                    <th>Due Date</th>
                    <th>Pickup Schedule</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $hasRows = false;
            while ($r = $requests->fetch_assoc()):
                $hasRows   = true;
                $today     = date('Y-m-d');
                $isOverdue = ($r['status'] !== 'returned' && $r['status'] !== 'rejected'
                              && !empty($r['due_date']) && $r['due_date'] < $today);
                $bk = $isOverdue ? 'overdue' : $r['status'];
                $bt = $isOverdue ? 'Overdue'  : ucfirst($r['status']);
                $sr = $r['scheduled_date'] ?? '';
                $st = $sr ? strtotime($sr) : 0;
                $sd = $st ? date('d M Y, h:i A', $st) : '';
            ?>
            <tr>
                <td>
                    <div class="comp-cell">
                        <span class="cid-tag">#<?= (int)($r['component_id'] ?? 0) ?></span>
                        <span class="cname"><?= htmlspecialchars($r['component_name'] ?? '—') ?></span>
                    </div>
                </td>
                <td style="font-size:13px;color:var(--muted)"><?= $r['due_date'] ? date('d M Y', strtotime($r['due_date'])) : '—' ?></td>
                <td>
                    <?php if ($r['status'] === 'approved' && $sd): ?>
                        <span class="sp">🕐 <?= htmlspecialchars($sd) ?></span>
                    <?php elseif ($r['status'] === 'approved'): ?>
                        <span class="sn">Pending schedule</span>
                    <?php else: ?>
                        <span class="sn">—</span>
                    <?php endif; ?>
                </td>
                <td><span class="badge badge-<?= $bk ?>"><?= $bt ?></span></td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$hasRows): ?>
            <tr><td colspan="4"><div class="empty">No requests yet — click <strong>New Request</strong> to get started.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div><!-- /main -->


<!-- ══ MODAL ══ -->
<div class="overlay" id="overlay" onclick="bgClose(event)">
<div class="modal">

    <div class="mhead">
        <div>
            <div class="mttl">New Component Request</div>
            <div class="msub">Fill in your details to borrow a lab component.</div>
        </div>
        <button class="mcls" onclick="closeModal()">✕</button>
    </div>

    <form method="POST" action="submit_request.php">

        <div class="divider">Your details</div>

        <div class="frow">
            <div class="field">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="Full name"
                       value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label>Roll No</label>
                <input type="text" name="roll_no" placeholder="e.g. 101" required>
            </div>
        </div>

        <div class="frow">
            <div class="field">
                <label>Enrollment No</label>
                <input type="text" name="enrollment_no" placeholder="ENR001" required>
            </div>
            <div class="field">
                <label>Mobile</label>
                <input type="text" name="mobile" placeholder="10-digit number" required>
            </div>
        </div>

        <div class="field">
            <label>Email</label>
            <input type="email" name="email" placeholder="you@example.com" required>
        </div>

        <div class="divider">Component</div>

        <div class="field">
            <label>Select Component</label>
            <select name="component_id" id="comp-sel" required onchange="updatePreview(this)">
                <option value="" disabled selected>Choose a component…</option>
                <?php foreach ($componentsList as $c): ?>
                <option value="<?= (int)$c['id'] ?>"
                        data-id="<?= (int)$c['id'] ?>"
                        data-name="<?= htmlspecialchars($c['component_name']) ?>">
                    #<?= (int)$c['id'] ?> — <?= htmlspecialchars($c['component_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <!-- Live component ID preview -->
            <div class="cid-preview hidden" id="cid-prev">
                <div class="cid-preview-badge" id="prev-id">—</div>
                <div class="cid-preview-meta">
                    <strong id="prev-name">—</strong>
                    Component ID confirmed
                </div>
            </div>
        </div>

        <div class="btn-row">
            <button class="btn-sub" type="submit">Submit Request</button>
            <button class="btn-can" type="button" onclick="closeModal()">Cancel</button>
        </div>

    </form>
</div>
</div>

<script>
function openModal()   { document.getElementById('overlay').classList.add('open'); }
function closeModal()  { document.getElementById('overlay').classList.remove('open'); }
function bgClose(e)    { if (e.target === document.getElementById('overlay')) closeModal(); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

function updatePreview(sel) {
    const opt  = sel.options[sel.selectedIndex];
    const prev = document.getElementById('cid-prev');
    if (!opt || !opt.value) { prev.classList.add('hidden'); return; }
    document.getElementById('prev-id').textContent   = '#' + opt.dataset.id;
    document.getElementById('prev-name').textContent = opt.dataset.name;
    prev.classList.remove('hidden');
}
</script>
</body>
</html>