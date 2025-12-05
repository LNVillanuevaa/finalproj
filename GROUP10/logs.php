<?php
require_once __DIR__ . '/functions.php';
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: index.php"); 
    exit(); 
}

$zoneFilter = $_GET['zone'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$where = [];
$params = [];
if ($zoneFilter !== '') { $where[] = "zone = ?"; $params[] = $zoneFilter; }
if ($from !== '') { $where[] = "ts >= ?"; $params[] = $from . ' 00:00:00'; }
if ($to !== '') { $where[] = "ts <= ?"; $params[] = $to . ' 23:59:59'; }
$whereSql = $where ? 'WHERE '.implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT * FROM noise_logs $whereSql ORDER BY ts DESC LIMIT 1000");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$zonesStmt = $pdo->query("SELECT DISTINCT zone FROM noise_logs");
$zones = $zonesStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Noise Logs</title>
<link rel="stylesheet" href="styles.css">
</head>
<body class="admin-page">

<!-- Mobile Menu Toggle -->
<button class="menu-toggle" id="menuToggle" onclick="toggleMenu()">
  <span></span>
  <span></span>
  <span></span>
</button>

<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span>Noise Monitoring</span>
    </div>

    <a href="admindashboard.php" class="sidebar-link">Dashboard</a>
    <a href="zones.php" class="sidebar-link">Zones</a>
    <a href="logs.php" class="sidebar-link active">Logs</a>
    <a href="sms_settings.php" class="sidebar-link">SMS Settings</a>

    <div class="sidebar-bottom">
         <span class="sidebar-user">👤 <?= ucfirst($_SESSION['role']); ?></span>
        <a href="index.php?logout=true" class="sidebar-link logout">Logout</a>
    </div>
</div>


<div class="main-content">
    <header>
        <div class="brand-wrapper">
            <div class="brand">
                <div class="brand-text">
                    <div class="brand-name">Noise Monitoring</div>
                    <div class="brand-sub">Logs</div>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="card logs">
            <h3>Noise Logs</h3>
            <form method="GET" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                <label>Zone</label>
                <select name="zone">
                    <option value="">All</option>
                    <?php foreach($zones as $z): ?>
                        <option value="<?= htmlspecialchars($z) ?>" <?= ($z===$zoneFilter) ? 'selected' : '' ?>><?= htmlspecialchars($z) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>From</label>
                <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">

                <label>To</label>
                <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">

                <button class="btn" type="submit">Filter</button>
                <a class="btn btn-ghost" href="export_csv.php?<?= http_build_query($_GET); ?>">Export CSV</a>
            </form>

            <div class="table-wrap" style="margin-top:12px;">
                <table>
                    <tr>
                        <th>Time</th>
                        <th>Zone</th>
                        <th>dB</th>
                        <th>RMS</th>
                        <th>Alert ID</th>
                    </tr>
                    <?php foreach($rows as $r): ?>
                        <tr>
                            <td><?= $r['ts'] ?></td>
                            <td><?= htmlspecialchars($r['zone']) ?></td>
                            <td><?= htmlspecialchars(number_format($r['db_value'],2)) ?></td>
                            <td><?= htmlspecialchars(number_format($r['rms'] ?? 0,2)) ?></td>
                            <td><?= htmlspecialchars($r['alert_id'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Mobile menu toggle
function toggleMenu() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// Close menu when clicking on a link
document.querySelectorAll('.sidebar-link').forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            document.getElementById('sidebar').classList.remove('active');
        }
    });
});

// Close menu when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    if (window.innerWidth <= 768 && 
        !sidebar.contains(event.target) && 
        !menuToggle.contains(event.target)) {
        sidebar.classList.remove('active');
    }
});
</script>
</body>
</html>

