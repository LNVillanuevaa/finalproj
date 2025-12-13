<?php
/**
 * send_sms_alert_new.php
 * Sends SMS alerts to all active recipients
 */

header('Content-Type: application/json');

require_once __DIR__ . '/functions.php';

$input = json_decode(file_get_contents('php://input'), true);

$message = $input['message'] ?? '';
$noise_level = $input['noise_level'] ?? 0;

// Fetch all active recipients
$recipients = getAllSMSRecipients();
if (!$recipients) {
    echo json_encode([
        'status' => 'error',
        'message' => 'No SMS recipients found'
    ]);
    exit;
}

$results = [];

foreach ($recipients as $r) {
    $phone = $r['phone_number'];
    $api_key = $r['api_key'];
    $sender_id = $r['sender_id'];
    
    // Prepare payload for your SMS provider
    $payload = json_encode([
        'to' => $phone,
        'message' => $message,
        'sender_id' => $sender_id,
        'api_key' => $api_key
    ]);
    
    $ch = curl_init('https://sms.iprogtech.com/api/v1/sms_messages'); // replace with real API endpoint
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload)
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Log for debugging
    $log_entry = date('Y-m-d H:i:s') . " | Sending to: $phone | HTTP Code: $http_code | cURL Error: $curl_error | Response: " . substr($response, 0, 200) . "\n";
    file_put_contents(__DIR__ . '/sms_alerts.log', $log_entry, FILE_APPEND);
    error_log("send_sms_alert_new.php - " . trim($log_entry));

    // Prepare result per recipient
    if ($curl_error) {
        $results[] = [
            'phone' => $phone,
            'status' => 'error',
            'message' => $curl_error
        ];
    } else {
        $result_data = json_decode($response, true);
        if (is_array($result_data)) {
            $results[] = [
                'phone' => $phone,
                'status' => $result_data['status'] ?? 'sent',
                'message' => $result_data['message'] ?? 'Sent'
            ];
        } else {
            $results[] = [
                'phone' => $phone,
                'status' => 'error',
                'message' => 'Invalid response from SMS API'
            ];
        }
    }
}

// Return JSON response for all recipients
echo json_encode($results);
exit;
