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
<body class="admin-page">

<!-- Mobile Menu Toggle -->
<button class="menu-toggle" id="menuToggle" onclick="toggleMenu()">
  <span></span>
  <span></span>
  <span></span>
</button>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span>Noise Monitoring</span>
    </div>

    <a href="admindashboard.php" class="sidebar-link">Dashboard</a>
    <a href="zones.php" class="sidebar-link active">Zones</a>
    <a href="logs.php" class="sidebar-link">Logs</a>
    <a href="sms_settings.php" class="sidebar-link">SMS Settings</a>

    <div class="sidebar-bottom">
        <span class="sidebar-user">👤 <?= ucfirst($_SESSION['role']); ?></span>
        <a href="index.php?logout=true" class="sidebar-link logout">Logout</a>
    </div>
</div>


<!-- Main Content -->
<div class="main-content">

<header>
    <div class="brand-wrapper">
        <div class="brand">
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
        <th>ID</th>
        <th>Zone Location</th>
        <th>Created At</th>
        <th>Actions</th>
    </tr>

    <?php if (count($zones) > 0): ?>
        <?php foreach ($zones as $z): ?>
            <tr>
                <td><?= $z["id"] ?></td>
                <td><?= htmlspecialchars($z["location"]) ?></td>
                <td><?= isset($z["created_at"]) ? $z["created_at"] : "-" ?></td>
                <td>
                    <a href="edit_zone.php?id=<?= $z['id'] ?>" class="btn btn-small">Edit</a>
                    <a href="delete_zone.php?id=<?= $z['id'] ?>" 
                       class="btn btn-small danger"
                       onclick="return confirm('Delete this zone?');">
                        Delete
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="4">No zones added yet.</td></tr>
    <?php endif; ?>
</table>


        <br>
        <a href="admindashboard.php" class="btn">⬅ Back to Dashboard</a>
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

