<?php
session_start();
require_once __DIR__ . '/functions.php';

// Only admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'];
$zones = get_all_zone_noise(); // Get all zones with current noise
$THRESHOLD = 75; // Hardcoded threshold
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div class="sidebar-brand">
    <img src="https://via.placeholder.com/40x40?text=NM" alt="Logo">
    <span>Noise Monitoring</span>
  </div>

  <a href="admindashboard.php" class="sidebar-link active">Dashboard</a>
  <a href="zones.php" class="sidebar-link">Zones</a>
  <a href="logs.php" class="sidebar-link">Logs</a>

  <div class="sidebar-bottom">
    <span class="sidebar-user">👤 <?= ucfirst($role) ?></span>
    <a href="index.php?logout=true" class="sidebar-link logout">Logout</a>
  </div>
</div>

<!-- Header -->
<header>
  <div class="brand-wrapper">
    <div class="brand">
      <img src="https://via.placeholder.com/56x56?text=Logo" alt="Logo">
      <div class="brand-text">
        <div class="brand-name">Noise Monitoring</div>
        <div class="brand-sub">Dashboard</div>
      </div>
    </div>
  </div>
</header>

<!-- Main container -->
<div class="container">

  <!-- Servo Control Card -->
  <div class="card">
    <h2>Servo Control</h2>
    <div class="controls">
      <input type="range" min="0" max="180" id="servoSlider" value="90">
      <span id="servoVal">90°</span>
    </div>
    <div class="status" id="status">Status: Not connected</div>
  </div>

  <!-- Noise Level Card -->
  <div class="card">
    <h2>Noise Level</h2>
    <div class="decibel">
      <div id="decibelBar"></div>
    </div>
    <span id="dBText" class="dB-label">Quiet</span>
  </div>

  <!-- Live Camera Card -->
  <div class="card">
    <h2>Live Camera Feed</h2>
    <p class="sub">Automatically shows for 5 seconds when loud noise is detected.</p>
    <div class="camera-feed" id="cameraContainer" style="display:none;"></div>
    <button class="button" onclick="showCamera()">Show Camera Now</button>
  </div>

  <!-- Current Zone Noise Card -->
  <div class="card">
    <h2>Current Zone Noise</h2>
    <div id="liveNoiseTable">
      <table>
        <thead>
          <tr>
            <th>Location</th>
            <th>Noise (dB)</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($zones as $zone):
          $noise = $zone['current_db'] ?? 0;
          if ($noise >= $THRESHOLD) $status = 'High';
          elseif ($noise >= $THRESHOLD - 10) $status = 'Moderate';
          else $status = 'Safe';

          $color = ($status === 'High') ? 'red' : (($status === 'Moderate') ? 'orange' : 'green');
        ?>
          <tr>
            <td><?= htmlspecialchars($zone['location']) ?></td>
            <td><?= $noise ?></td>
            <td style="color:<?= $color ?>; font-weight:bold;"><?= $status ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
const statusEl = document.getElementById("status");
const dBText = document.getElementById("dBText");
const decibelBar = document.getElementById("decibelBar");
const cameraContainer = document.getElementById("cameraContainer");
const servoSlider = document.getElementById("servoSlider");
const servoVal = document.getElementById("servoVal");

let cameraTimer = null;
let loudStart = 0;
let alertShown = false;

// Servo slider control
servoSlider.addEventListener("input", () => {
    const val = servoSlider.value;
    servoVal.innerText = val + "°";
    fetch(`command.php?servo=${val}`)
        .then(res => res.text())
        .then(data => statusEl.innerText = "Status: " + data)
        .catch(() => statusEl.innerText = "Status: Error");
});

// Show camera stream for 5 seconds using iframe
function showCamera(){
    cameraContainer.innerHTML = "";
    const iframe = document.createElement("iframe");
    iframe.src = "http://192.168.1.16/stream";
    iframe.width = 320;
    iframe.height = 240;
    iframe.style.border = "none";
    cameraContainer.appendChild(iframe);
    cameraContainer.style.display = "block";

    if(cameraTimer) clearTimeout(cameraTimer);
    cameraTimer = setTimeout(() => {
        cameraContainer.style.display = "none";
        cameraContainer.innerHTML = "";
    }, 5000);
}

// Poll sound every 500ms
function updateSound(){
    fetch("command.php?sound")
    .then(res => res.text())
    .then(val => {
        val = parseInt(val);
        const perc = Math.min(val / 20, 100);
        decibelBar.style.width = perc + "%";

        const now = Date.now();
        if(val > <?= $THRESHOLD ?>){ // loud threshold
            dBText.innerText = "LOUD";
            if(loudStart === 0) loudStart = now;
            if(now - loudStart >= 10000){
                showCamera();
                if(!alertShown){
                    alert("⚠️ Loud Noise Detected for 10 seconds!");
                    alertShown = true;
                }
            }
        } else {
            dBText.innerText = "Quiet";
            loudStart = 0;
            alertShown = false;
        }
    })
    .catch(() => console.log("Error reading sound"));
}

setInterval(updateSound, 500);
</script>

</body>
</html>
