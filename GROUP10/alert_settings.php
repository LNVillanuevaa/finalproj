<?php
session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sms_config.php';
require_once __DIR__ . '/telegram_config.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'user'])) {
    header("Location: index.php");
    exit();
}

$is_admin = $_SESSION['role'] === 'admin';
$user_phone = $_SESSION['user_phone'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

// User SMS/Phone update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_sms'])) {
    $phone = $_POST['phone_number'] ?? '';
    $sms_enabled = isset($_POST['sms_enabled']) ? 1 : 0;

    try {
        if ($is_admin) {
            $api_key = $_POST['api_key'] ?? '';
            $sender_id = $_POST['sender_id'] ?? '';
            updateSMSSettings($phone, $api_key, $sender_id, $sms_enabled);
        } else {
            // User can only update their phone number (and password if provided)
            $stmt = $pdo->prepare("UPDATE users SET phone_number = ? WHERE id = ?");
            $stmt->execute([$phone, $user_id]);
            $_SESSION['user_phone'] = $phone;

            // Handle password change
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            if ($current_password && $new_password && $confirm_password) {
                if ($new_password === $confirm_password) {
                    if (changeUserPassword($user_id, $current_password, $new_password)) {
                        $password_success_msg = "Password changed successfully!";
                    } else {
                        $password_error_msg = "Current password is incorrect!";
                    }
                } else {
                    $password_error_msg = "New passwords do not match!";
                }
            }
        }
        $sms_success_msg = "Settings updated successfully!";
    } catch (Exception $e) {
        $sms_error_msg = "Error updating settings!";
    }
}

// Telegram update (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_telegram']) && $is_admin) {
    $bot_token = $_POST['bot_token'] ?? '';
    $chat_id = $_POST['chat_id'] ?? '';
    $telegram_enabled = isset($_POST['telegram_enabled']) ? 1 : 0;

    try {
        updateTelegramSettings($bot_token, $chat_id, $telegram_enabled);
        $telegram_success_msg = "Telegram settings updated successfully!";
    } catch (Exception $e) {
        $telegram_error_msg = "Error updating Telegram settings!";
    }
}

// Get settings
$sms_settings = getSMSSettings();
$telegram_settings = getTelegramSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alert Settings</title>
<link rel="stylesheet" href="styles.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body {
    font-family: Arial, sans-serif;
    margin: 0; /* Keep margin reset only */
}

.settings-container {
    max-width: 900px;
    margin: 80px auto;
    padding: 20px;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
}

.settings-card { width: 100%; }
.card-header h2 { margin-bottom: 5px; }
.card-body { margin-top: 20px; }

.password-wrapper { position: relative; }
.password-wrapper input { width: 100%; padding-right: 40px; }
.toggle-password { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: none; background: transparent; cursor: pointer; font-size: 18px; }

.alert { padding: 10px 15px; border-radius: 5px; margin-bottom: 10px; }
.alert-success { background-color: #d4edda; color: #155724; }
.alert-error { background-color: #f8d7da; color: #721c24; }
.info-box { background-color: #f1f1f1; padding: 10px; margin-bottom: 15px; border-left: 4px solid #0fa47f; }

.form-group { margin-bottom: 15px; }
.form-group input[type=text], .form-group input[type=password] { width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ccc; }

.btn-group { margin-top: 15px; }
.btn { padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; margin-right: 5px; }
.btn-save { background-color: #0fa47f; color: #fff; }
.btn-back { background-color: #ccc; color: #000; text-decoration: none; padding: 8px 15px; display: inline-block; border-radius: 4px; }

.section-title { font-weight: 600; margin-bottom: 10px; font-size: 16px; }
</style>
</head>
<body>
<!-- Sidebar -->
<button class="menu-toggle" id="menuToggle" onclick="toggleMenu()">
  <span></span><span></span><span></span>
</button>
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand"><span>Noise Monitoring</span></div>
    <?php if ($is_admin): ?>
        <a href="admindashboard.php" class="sidebar-link">Dashboard</a>
        <a href="zones.php" class="sidebar-link">Zones</a>
        <a href="logs.php" class="sidebar-link">Accounts</a>
        <a href="alert_settings.php" class="sidebar-link active">Settings</a>
    <?php else: ?>
        <a href="userdashboard.php" class="sidebar-link">Dashboard</a>
        <a href="zones.php" class="sidebar-link">Zones</a>
        <a href="logs.php" class="sidebar-link">Logs</a>
        <a href="alert_settings.php" class="sidebar-link active">Settings</a>
    <?php endif; ?>
    <div class="sidebar-bottom">
        <span class="sidebar-user">👤 <?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="#" onclick="return confirmLogout();" class="sidebar-link logout">Logout</a>
    </div>
</div>

<header>
    <div class="brand-wrapper">
        <div class="brand">
            <div class="brand-text">
                <div class="brand-name">Settings</div>
                <div class="brand-sub">Configure alerts and account info</div>
            </div>
        </div>
    </div>
</header>

<div class="settings-container">
    <div class="settings-card">
        <div class="card-header">
            <h2>Alert Settings</h2>
            <p>Manage SMS/Telegram alerts and account info</p>
        </div>
        <div class="card-body">
            <!-- Alerts -->
            <?php if (isset($sms_success_msg)) echo '<div class="alert alert-success">'.$sms_success_msg.'</div>'; ?>
            <?php if (isset($sms_error_msg)) echo '<div class="alert alert-error">'.$sms_error_msg.'</div>'; ?>
            <?php if (isset($telegram_success_msg)) echo '<div class="alert alert-success">'.$telegram_success_msg.'</div>'; ?>
            <?php if (isset($telegram_error_msg)) echo '<div class="alert alert-error">'.$telegram_error_msg.'</div>'; ?>
            <?php if (isset($password_success_msg)) echo '<div class="alert alert-success">'.$password_success_msg.'</div>'; ?>
            <?php if (isset($password_error_msg)) echo '<div class="alert alert-error">'.$password_error_msg.'</div>'; ?>

            <div class="info-box">ℹ️ Notifications are sent when noise exceeds the threshold.</div>

            <!-- Admin SMS & Telegram -->
            <?php if ($is_admin): ?>
            <form method="POST">
                <div class="settings-section">
                    <div class="section-title">SMS Alerts</div>
                    <div class="form-group-checkbox"><input type="checkbox" id="sms_enabled" name="sms_enabled" <?= $sms_settings['enabled'] ?? 0 ? 'checked' : '' ?>><label for="sms_enabled">Enable SMS notifications</label></div>
                    <div class="form-group"><label>Default Phone Number</label><input type="text" name="phone_number" value="<?= htmlspecialchars($sms_settings['phone_number']) ?>"></div>
                    <div class="form-group"><label>API Token</label><input type="text" name="api_key" value="<?= htmlspecialchars($sms_settings['api_key']) ?>"></div>
                    <div class="form-group"><label>Sender ID</label><input type="text" name="sender_id" value="<?= htmlspecialchars($sms_settings['sender_id']) ?>"></div>
                    <div class="btn-group"><button type="submit" name="submit_sms" class="btn btn-save">Save SMS</button></div>
                </div>
            </form>
            <form method="POST">
                <div class="settings-section">
                    <div class="section-title">Telegram Alerts</div>
                    <div class="form-group-checkbox"><input type="checkbox" id="telegram_enabled" name="telegram_enabled" <?= $telegram_settings['enabled'] ?? 0 ? 'checked' : '' ?>><label for="telegram_enabled">Enable Telegram</label></div>
                    <div class="form-group"><label>Bot Token</label><input type="text" name="bot_token" value="<?= htmlspecialchars($telegram_settings['bot_token']) ?>"></div>
                    <div class="form-group"><label>Chat ID</label><input type="text" name="chat_id" value="<?= htmlspecialchars($telegram_settings['chat_id']) ?>"></div>
                    <div class="btn-group"><button type="submit" name="submit_telegram" class="btn btn-save">Save Telegram</button></div>
                </div>
            </form>
            <?php else: ?>
            <!-- User phone and password -->
            <form method="POST">
                <div class="settings-section">
                    <div class="section-title">Phone & Password</div>
                    <div class="form-group"><label>Phone Number</label><input type="text" name="phone_number" value="<?= htmlspecialchars($user_phone) ?>"></div>
                    <div class="form-group"><label>Current Password</label><input type="password" name="current_password"></div>
                    <div class="form-group"><label>New Password</label><input type="password" name="new_password"></div>
                    <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password"></div>
                    <div class="btn-group">
                        <button type="submit" name="submit_sms" class="btn btn-save">Update Settings</button>
                    </div>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleMenu() { document.getElementById('sidebar').classList.toggle('active'); }
function confirmLogout() {
    Swal.fire({title:'Logout?',text:'Are you sure?',icon:'warning',showCancelButton:true,confirmButtonText:'Yes',cancelButtonText:'Cancel'})
    .then(r=>{if(r.isConfirmed){window.location.href='index.php?logout=true';}});
}
</script>
</body>
</html>
