<?php
// SMS Alert Handler
// Reads phone number and API credentials from database

require_once __DIR__ . '/sms_config.php';

// Get SMS settings from database
$sms_settings = getSMSSettings();

// Check if SMS is enabled
if (!$sms_settings['enabled']) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'disabled', 'message' => 'SMS alerts are disabled']);
    exit;
}

// iProGSMS Configuration
const SMS_PROVIDER = 'iprogsms';

// Function to send SMS via iProGSMS
function sendSMS_iProGSMS($message, $noise_level, $api_key, $sender_id, $phone) {
    $url = "https://api.iprogsms.com/v2/send";
    
    $post_data = array(
        'apikey' => $api_key,
        'senderid' => $sender_id,
        'to' => $phone,
        'message' => $message
    );
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    return array(
        'response' => $response,
        'http_code' => $http_code,
        'error' => $curl_error
    );
}

// Main handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $message = $input['message'] ?? 'Loud noise alert detected!';
    $noise_level = $input['noise_level'] ?? 0;
    
    // Get credentials from database
    $api_key = $sms_settings['api_key'];
    $sender_id = $sms_settings['sender_id'];
    $phone = $sms_settings['phone_number'];
    
    // Validate phone number
    if (empty($phone)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Phone number not configured']);
        exit;
    }
    
    // Log the alert
    $log_file = __DIR__ . '/sms_alerts.log';
    $log_entry = date('Y-m-d H:i:s') . " - Noise: {$noise_level}dB - Sent to: {$phone}\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    // Send SMS via iProGSMS
    $result = sendSMS_iProGSMS($message, $noise_level, $api_key, $sender_id, $phone);
    
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'sent', 
        'provider' => SMS_PROVIDER, 
        'phone' => $phone,
        'result' => $result,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
