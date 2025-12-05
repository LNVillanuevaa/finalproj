<?php
// SMS Alert Handler
// Configure your SMS API credentials below

// SMS API Configuration
const SMS_PROVIDER = 'iprogsms';

// IPROGSMS CONFIGURATION
const IPROGSMS_API_KEY = '670df7128d14f47b98da2ff287651ad9842d0cdb';
const IPROGSMS_SENDER_ID = 'Corb Corb';
const IPROGSMS_PHONE_TO = '63919513474'; // Recipient phone number (with country code)

// Function to send SMS via iProGSMS
function sendSMS_iProGSMS($message, $noise_level) {
    $api_key = IPROGSMS_API_KEY;
    $sender_id = IPROGSMS_SENDER_ID;
    $phone = IPROGSMS_PHONE_TO;
    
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
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return array(
        'response' => $response,
        'http_code' => $http_code
    );
}

// Main handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $message = $input['message'] ?? 'Loud noise alert detected!';
    $noise_level = $input['noise_level'] ?? 0;
    
    // Log the alert
    $log_file = __DIR__ . '/sms_alerts.log';
    file_put_contents($log_file, date('Y-m-d H:i:s') . " - Noise: {$noise_level}dB - Message sent\n", FILE_APPEND);
    
    // Send SMS via iProGSMS
    $result = sendSMS_iProGSMS($message, $noise_level);
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'sent', 'provider' => SMS_PROVIDER, 'result' => $result]);
}
?>

