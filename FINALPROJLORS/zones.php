<?php
session_start();
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Handle Add Zone
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['location'])) {
    $location = trim($_POST['location']);
    if ($location !== "") {
        $stmt = $pdo->prepare("INSERT INTO zones (location) VALUES (?)");
        $stmt->execute([$location]);
        $stmt2 = $pdo->prepare("INSERT INTO noise_levels (location, noise_level) VALUES (?, 0)");
        $stmt2->execute([$location]);
        if (function_exists('audit')) audit($_SESSION['role'], "Added Zone", "Zone: $location");
        header("Location: zones.php");
        exit();
    }
}

// Get all zones
$zones = $pdo->query("SELECT * FROM zones ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Zones</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-brand">
        <img src="https://via.placeholder.com/40x40?text=NM" alt="Logo">
        <span>Noise Monitoring</span>
    </div>
    <a href="admindashboard.php" class="sidebar-link">Dashboard</a>
    <a href="zones.php" class="sidebar-link active">Zones</a>
    <a href="logs.php" class="sidebar-link">Logs</a>
    <a href="logout.php" class="sidebar-link logout">Logout</a>
    <div class="sidebar-bottom">
        <span class="sidebar-user">👤 <?= ucfirst($_SESSION['role']); ?></span>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">

<header>
    <div class="brand-wrapper">
        <div class="brand">
            <img src="https://via.placeholder.com/56x56?text=Logo" alt="Logo">
            <div class="brand-text">
                <div class="brand-name">Noise Monitoring</div>
                <div class="brand-sub">Zones Management</div>
            </div>
        </div>
    </div>
</header>

<div class="container">

    <div class="card">
        <h3>Manage Zones</h3>
        <p>Add zones to monitor noise levels in specific areas.</p>

        <form method="POST" style="margin-bottom:15px;display:flex;gap:10px;">
            <input type="text" name="location" placeholder="Enter zone location (e.g. Entrance Gate)" required style="flex:1;">
            <button type="submit" class="btn">Add Zone</button>
        </form>

        <table>
            <tr>
                <th>id</th>
                <th>Zone Location</th>
                <th>Created At</th>
            </tr>

            <?php if (count($zones) > 0): ?>
                <?php foreach ($zones as $z): ?>
                    <tr>
                        <td><?= $z["id"] ?></td>
                        <td><?= htmlspecialchars($z["location"]) ?></td>
                        <td><?= isset($z["created_at"]) ? $z["created_at"] : "-" ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3">No zones added yet.</td></tr>
            <?php endif; ?>

        </table>

        <br>
        <a href="admindashboard.php" class="btn">⬅ Back to Dashboard</a>
    </div>

</div>

</div>
</body>
</html>
