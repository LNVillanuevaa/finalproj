<?php
require_once __DIR__ . '/db.php'; // make sure $pdo is your PDO connection

/* -------------------- Alerts -------------------- */
function create_alert_if_needed($zone, $db_value) {
    global $pdo;
    $threshold = 75; // hardcoded threshold

    if ($db_value >= $threshold) {
        $stmt = $pdo->prepare("INSERT INTO alerts (zone, db_value) VALUES (?, ?)");
        $stmt->execute([$zone, $db_value]);
        return $pdo->lastInsertId();
    }
    return null;
}

/* -------------------- Zones Functions -------------------- */
function get_zones() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM zones ORDER BY id DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_zone_name($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT location FROM zones WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn();
}

function get_all_zone_noise() {
    global $pdo;
    $stmt = $pdo->query("SELECT id, location, current_db FROM zones ORDER BY id DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* -------------------- SMS Settings -------------------- */
/* -------------------- SMS Settings -------------------- */

// Get all active SMS recipients
function getAllSMSRecipients() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM sms_settings WHERE enabled = 1 ORDER BY id ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Add a new SMS recipient
function addSMSRecipient($phone, $api_key, $sender_id, $enabled = 1, $user_id = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO sms_settings (user_id, phone_number, api_key, sender_id, enabled) 
                           VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$user_id, $phone, $api_key, $sender_id, $enabled]);
}

// Update a recipient (optional, if you want to edit existing)
function updateSMSRecipient($id, $phone, $api_key, $sender_id, $enabled) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE sms_settings SET phone_number = ?, api_key = ?, sender_id = ?, enabled = ? WHERE id = ?");
    return $stmt->execute([$phone, $api_key, $sender_id, $enabled, $id]);
}

// Fetch a single recipient by ID
function getSMSRecipient($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM sms_settings WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}


/* -------------------- Telegram Settings -------------------- */
function getTelegramSettings() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM telegram_settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$settings) {
        return [
            'bot_token' => '',
            'chat_id' => '',
            'enabled' => 0
        ];
    }
    return $settings;
}

function updateTelegramSettings($bot_token, $chat_id, $enabled) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM telegram_settings");
    $stmt->execute();
    $exists = $stmt->fetchColumn() > 0;

    if ($exists) {
        $stmt = $pdo->prepare("UPDATE telegram_settings SET bot_token = ?, chat_id = ?, enabled = ?");
        return $stmt->execute([$bot_token, $chat_id, $enabled]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO telegram_settings (bot_token, chat_id, enabled) VALUES (?, ?, ?)");
        return $stmt->execute([$bot_token, $chat_id, $enabled]);
    }
}

/* -------------------- User Password -------------------- */
function changeUserPassword($user_id, $current_password, $new_password) {
    global $pdo;

    // Fetch current password hash
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result || !password_verify($current_password, $result['password'])) {
        return false; // current password is incorrect
    }

    // Hash new password and update
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    return $stmt->execute([$hashed_password, $user_id]);
}
