<?php
// backend/verifyPayment.php
require 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) exit;

$transactionId = $data['transactionId'];

// Save to Firebase via REST API
$firebaseUrl = "https://firestore.googleapis.com/v1/projects/" . FIREBASE_PROJECT_ID . "/databases/(default)/documents/transactions/" . $transactionId . "?key=" . FIREBASE_API_KEY;

$firestorePayload = [
    'fields' => [
        'transactionId' => ['stringValue' => $transactionId],
        'name' => ['stringValue' => $data['name'] ?? ''],
        'email' => ['stringValue' => $data['email'] ?? ''],
        'value' => ['doubleValue' => (float)($data['value'] ?? 0)],
        'fbp' => ['stringValue' => $data['fbp'] ?? ''],
        'fbc' => ['stringValue' => $data['fbc'] ?? ''],
        'ttp' => ['stringValue' => $data['ttp'] ?? ''],
        'status' => ['stringValue' => 'pending']
    ]
];

$ch = curl_init($firebaseUrl);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PATCH"); // Create or replace
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($firestorePayload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$res = curl_exec($ch);
curl_close($ch);

// Trigger tracking worker (InitiateCheckout / checkout)
$workerPayload = [
    'action' => 'checkout',
    'transactionId' => $transactionId,
    'email' => $data['email'] ?? '',
    'name' => $data['name'] ?? '',
    'value' => (int)(((float)($data['value'] ?? 0)) * 100),
    'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    'page_url' => $data['page_url'] ?? '',
    // TikTok specific
    'ttclid' => $data['ttp'] ?? ''
];

$ch2 = curl_init(TRACKING_WORKER_URL);
curl_setopt($ch2, CURLOPT_CUSTOMREQUEST, "POST");
curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($workerPayload));
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch2, CURLOPT_TIMEOUT, 2);
@curl_exec($ch2);
curl_close($ch2);
