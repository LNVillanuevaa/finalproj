<?php
session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sms_config.php';

// Only admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Get current SMS settings
$settings = getSMSSettings();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone_number'] ?? '';
    
    // Keep existing API key and sender ID (don't allow changes via form)
    $api_key = $settings['api_key'];
    $sender_id = $settings['sender_id'];
    $enabled = 1; // Keep enabled
    
    if (updateSMSSettings($phone, $api_key, $sender_id, $enabled)) {
        $success_msg = "Phone number updated successfully!";
        $settings = getSMSSettings();
    } else {
        $error_msg = "Error updating phone number!";
    }
}

$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Settings</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .settings-container {
            max-width: 600px;
            margin: 80px auto 10px auto;
            margin-left: 336px;
            padding: 20px;
        }
        .settings-form {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }
        
        /* Responsive styles for settings */
        @media (max-width: 768px) {
            .settings-container {
                margin: 70px 10px 10px 10px;
                padding: 15px;
            }
            .settings-form {
                padding: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .settings-container {
                margin: 65px 8px 8px 8px;
                padding: 10px;
            }
            .settings-form {
                padding: 12px;
            }
            .form-group label {
                font-size: 14px;
            }
        }
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #0fa47f;
            box-shadow: 0 0 5px rgba(15, 164, 127, 0.2);
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn-save {
            background: #0fa47f;
            color: white;
        }
        .btn-save:hover {
            background: #0c8e6d;
        }
        .btn-back {
            background: #f0f0f0;
            color: #333;
        }
        .btn-back:hover {
            background: #e0e0e0;
        }
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .help-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
    </style>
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
    <a href="zones.php" class="sidebar-link">Zones</a>
    <a href="logs.php" class="sidebar-link">Logs</a>
    <a href="sms_settings.php" class="sidebar-link active">SMS Settings</a>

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
                <div class="brand-name">SMS Alert Settings</div>
                <div class="brand-sub">Configure SMS notifications</div>
            </div>
        </div>
    </div>
</header>

<!-- Settings Container -->
<div class="settings-container">
    <?php if (isset($success_msg)): ?>
        <div class="alert alert-success"><?= $success_msg ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_msg)): ?>
        <div class="alert alert-error"><?= $error_msg ?></div>
    <?php endif; ?>

    <form class="settings-form" method="POST">
        <h2 style="margin-bottom: 20px; color: #333;">SMS Configuration</h2>
        
        <div class="form-group">
            <label for="phone_number">Recipient Phone Number *</label>
            <input type="text" id="phone_number" name="phone_number" value="<?= htmlspecialchars($settings['phone_number']) ?>" required>
            <div class="help-text">Format: 639171234567 (country code + 10-digit number)</div>
        </div>

        <div class="form-group">
            <label>iProGSMS API Key</label>
            <div style="padding: 10px; background: #f5f5f5; border-radius: 6px; color: #666; font-size: 14px;">
                <?= htmlspecialchars($settings['api_key']) ?: '(Not configured)' ?>
            </div>
            <div class="help-text">Contact admin to change API key</div>
        </div>

        <div class="form-group">
            <label>Sender ID</label>
            <div style="padding: 10px; background: #f5f5f5; border-radius: 6px; color: #666; font-size: 14px;">
                <?= htmlspecialchars($settings['sender_id']) ?: '(Not configured)' ?>
            </div>
            <div class="help-text">Contact admin to change sender ID</div>
        </div>

        <div class="btn-group">
            <button type="submit" class="btn btn-save">Save Settings</button>
            <a href="admindashboard.php" class="btn btn-back" style="text-decoration: none; text-align: center;">Back</a>
        </div>
    </form>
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

