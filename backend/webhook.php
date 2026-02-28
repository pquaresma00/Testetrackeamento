<?php
// backend/webhook.php
require 'config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['transactionId']) && isset($data['status']) && $data['status'] === 'paid') {
    $transactionId = $data['transactionId'];

    // Update status in Firebase
    $firebaseUrl = "https://firestore.googleapis.com/v1/projects/" . FIREBASE_PROJECT_ID . "/databases/(default)/documents/transactions/" . $transactionId . "?updateMask.fieldPaths=status&key=" . FIREBASE_API_KEY;

    $firestorePayload = [
        'fields' => [
            'status' => ['stringValue' => 'paid']
        ]
    ];

    $ch = curl_init($firebaseUrl);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PATCH");
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($firestorePayload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_exec($ch);
    curl_close($ch);

    // Fetch full data from Firebase to send to Worker
    $fetchUrl = "https://firestore.googleapis.com/v1/projects/" . FIREBASE_PROJECT_ID . "/databases/(default)/documents/transactions/" . $transactionId . "?key=" . FIREBASE_API_KEY;
    $ch2 = curl_init($fetchUrl);
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch2);
    curl_close($ch2);

    $transactionData = json_decode($response, true);
    if (!isset($transactionData['fields'])) exit;

    $fields = $transactionData['fields'];

    $workerPayload = [
        'action' => 'conversion',
        'transactionId' => $transactionId,
        'email' => $fields['email']['stringValue'] ?? '',
        'name' => $fields['name']['stringValue'] ?? '',
        'value' => (int)(((float)(isset($fields['value']['doubleValue']) ? $fields['value']['doubleValue'] : (isset($fields['value']['integerValue']) ? $fields['value']['integerValue'] : 0))) * 100),
        'ttclid' => $fields['ttp']['stringValue'] ?? ''
    ];

    $ch3 = curl_init(TRACKING_WORKER_URL);
    curl_setopt($ch3, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch3, CURLOPT_POSTFIELDS, json_encode($workerPayload));
    curl_setopt($ch3, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch3, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch3, CURLOPT_TIMEOUT, 2);
    @curl_exec($ch3);
    curl_close($ch3);
    
    http_response_code(200);
    echo "OK";
} else {
    http_response_code(400);
    echo "Bad Request";
}
