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

  <a href="admindashboard.php" class="sidebar-link active">Dashboard</a>
  <a href="zones.php" class="sidebar-link">Zones</a>
  <a href="logs.php" class="sidebar-link">Logs</a>
  <a href="sms_settings.php" class="sidebar-link">SMS Settings</a>

  <div class="sidebar-bottom">
    <span class="sidebar-user">👤 <?= ucfirst($role) ?></span>
    <a href="index.php?logout=true" class="sidebar-link logout">Logout</a>
  </div>
</div>

<!-- Header -->
<header>
  <div class="brand-wrapper">
    <div class="brand">
      <div class="brand-text">
        <div class="brand-name">Noise Monitoring</div>
        <div class="brand-sub">Dashboard</div>
      </div>
    </div>
  </div>
</header>

<!-- Main container -->
<div class="container">

  <!-- Live Camera Card -->
  <div class="card">
    <h2>Live Camera Feed</h2>
    <p class="sub">Click "Show Camera Now" to view the camera anytime. Automatically opens for 5 seconds when loud noise is detected.</p>
    <div class="camera-feed" id="cameraContainer" style="display:none;"></div>
    <div style="display: flex; gap: 10px; justify-content: center;">
      <button class="button" onclick="showCamera(false)">Show Camera Now</button>
      <button class="button" onclick="closeCamera()">Close Camera</button>
    </div>
  </div>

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

  <!-- Current Zone Noise Card -->
  <div class="card">
    <h2>Zone Selection</h2>
    <p class="sub">Select which zone to monitor (one device, multiple locations)</p>
    
    <div style="margin: 15px 0;">
      <label for="zoneSelect" style="font-weight: 600; display: block; margin-bottom: 8px;">Select Zone:</label>
      <select id="zoneSelect" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;">
        <option value="">-- Choose a Zone --</option>
        <?php foreach ($zones as $zone): ?>
          <option value="<?= $zone['id'] ?>" data-location="<?= htmlspecialchars($zone['location']) ?>">
            <?= htmlspecialchars($zone['location']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div id="selectedZoneInfo" style="display: none; margin-top: 15px; padding: 15px; background: #f0f0f0; border-radius: 6px;">
      <p style="margin: 0 0 10px 0;"><strong>Currently Monitoring:</strong></p>
      <p id="currentZoneName" style="margin: 5px 0; font-size: 16px; color: #0fa47f;">--</p>
      <p style="margin: 10px 0 5px 0; font-size: 13px; color: #666;">All noise readings will be logged to this zone</p>
    </div>
  </div>

  <!-- Zone Noise Summary Card -->
  <div class="card">
    <h2>All Zones Status</h2>
    <div id="liveNoiseTable">
      <table>
        <thead>
          <tr>
            <th>Location</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($zones as $zone):
          $noise = $zone['current_db'] ?? 0;
          $status = ($noise >= $THRESHOLD) ? 'Loud' : 'Quiet';
          $color = ($noise >= $THRESHOLD) ? 'red' : 'green';
        ?>
          <tr>
            <td><?= htmlspecialchars($zone['location']) ?></td>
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
let selectedZoneId = null; // Track selected zone

// Zone selection
const zoneSelect = document.getElementById('zoneSelect');
const selectedZoneInfo = document.getElementById('selectedZoneInfo');
const currentZoneName = document.getElementById('currentZoneName');

zoneSelect.addEventListener('change', function() {
    selectedZoneId = this.value;
    if (selectedZoneId) {
        const selectedOption = this.options[this.selectedIndex];
        const zoneName = selectedOption.getAttribute('data-location');
        currentZoneName.innerText = zoneName;
        selectedZoneInfo.style.display = 'block';
    } else {
        selectedZoneInfo.style.display = 'none';
        loudStart = 0;
        alertShown = false;
    }
});

// Servo slider control
servoSlider.addEventListener("input", () => {
    const val = servoSlider.value;
    servoVal.innerText = val + "°";
    fetch(`command.php?servo=${val}`)
        .then(res => res.text())
        .then(data => statusEl.innerText = "Status: " + data)
        .catch(() => statusEl.innerText = "Status: Error");
});

let manualOpen = false;

// Show camera stream - manual open stays open, automatic closes after 5 seconds
function showCamera(isAutomatic = false){
    if(!isAutomatic) {
        manualOpen = true;
    }
    cameraContainer.innerHTML = "";
    const iframe = document.createElement("iframe");
    iframe.src = "http://192.168.1.17/stream";
    iframe.width = "100%";
    iframe.height = "auto";
    iframe.style.border = "none";
    iframe.style.minHeight = "240px";
    cameraContainer.appendChild(iframe);
    cameraContainer.style.display = "block";

    if(cameraTimer) clearTimeout(cameraTimer);
    // Only set 5-second auto-close if automatically triggered by loud noise
    if(isAutomatic){
        cameraTimer = setTimeout(()=>{
            if(manualOpen) return; // Don't auto-close if user manually opened
            closeCamera();
        }, 5000);
    }
}

function closeCamera(){
    manualOpen = false;
    if(cameraTimer) clearTimeout(cameraTimer);
    cameraTimer = null;
    cameraContainer.style.display = "none";
    cameraContainer.innerHTML = "";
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
            
            const durationSeconds = (now - loudStart) / 1000; // Convert to seconds
            
            // Update zones with current noise level (only if zone is selected)
            if(selectedZoneId) {
                fetch('update_zone_noise.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        zone_id: selectedZoneId,
                        noise_level: val,
                        duration_seconds: durationSeconds
                    })
                }).catch(err => console.log('Zone update error:', err));
            }
            
            if(durationSeconds >= 10){
                showCamera(true); // true = automatically triggered
                if(!alertShown){
                    alert("⚠️ Loud Noise Detected for 10 seconds!");
                    // Send SMS alert
                    fetch('send_sms_alert_new.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            message: 'ALERT: Loud noise detected for 10 seconds at ' + new Date().toLocaleString(),
                            noise_level: val
                        })
                    }).catch(err => console.log('SMS send error:', err));
                    alertShown = true;
                }
            }
        } else {
            dBText.innerText = "Quiet";
            loudStart = 0;
            alertShown = false;
            // Close auto-opened camera when noise returns to normal (only if not manually opened)
            if(!manualOpen) closeCamera();
        }
    })
    .catch(() => console.log("Error reading sound"));
}

setInterval(updateSound, 500);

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

// Update zone noise table in real-time
function updateZoneTable() {
    fetch('get_zones_json.php')
        .then(res => res.json())
        .then(zones => {
            const tbody = document.querySelector('#liveNoiseTable tbody');
            if (!tbody) return;
            
            // Clear existing rows
            tbody.innerHTML = '';
            
            // Add updated rows
            zones.forEach(zone => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${zone.location}</td>
                    <td style="color: ${zone.color}; font-weight: bold;">${zone.status}</td>
                `;
                tbody.appendChild(row);
            });
        })
        .catch(err => console.log('Zone table update error:', err));
}

// Refresh zone table every 1 second
setInterval(updateZoneTable, 1000);
</script>

</body>
</html>
