<?php
// backend/gerarpix.php
require 'config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$name = $data['name'] ?? '';
$cpf = $data['cpf'] ?? '';
$email = $data['email'] ?? '';
$value = $data['value'] ?? 0;
$fbp = $data['fbp'] ?? '';
$fbc = $data['fbc'] ?? '';
$ttp = $data['ttp'] ?? '';

// Mock ParadiseMultipags Call
$transactionId = uniqid("tx_");
$pixCode = "00020126580014BR.GOV.BCB.PIX0136" . uniqid() . "520400005303986540510.005802BR5913Test6008BRASILIA62070503***6304" . rand(1000,9999);

$response = [
    'success' => true,
    'transactionId' => $transactionId,
    'pixCode' => $pixCode,
    'qrCodeUrl' => 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode($pixCode)
];

// Async POST to verifyPayment.php
$trackingData = [
    'transactionId' => $transactionId,
    'name' => $name,
    'email' => $email,
    'value' => $value,
    'fbp' => $fbp,
    'fbc' => $fbc,
    'ttp' => $ttp
];
$ch = curl_init('http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/verifyPayment.php');
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($trackingData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 1);
@curl_exec($ch);
curl_close($ch);

echo json_encode($response);
