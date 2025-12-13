<?php
require_once __DIR__ . '/db.php';

// Initialize SMS settings table if not exists
function initializeSMSSettingsTable() {
    global $pdo;

    try {
        $query = "CREATE TABLE IF NOT EXISTS sms_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            phone_number VARCHAR(20) NOT NULL,
            api_key VARCHAR(255) NOT NULL,
            sender_id VARCHAR(50) NOT NULL,
            enabled BOOLEAN DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";

        return $pdo->exec($query);
    } catch (PDOException $e) {
        error_log("SMS Settings Table Creation Error: " . $e->getMessage());
        return false;
    }
}

// Initialize table on first load
initializeSMSSettingsTable();
?>
