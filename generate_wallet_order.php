<?php
session_start();
require 'connection.php';
require 'config.php'; // Correctly includes the file with your keys
require 'razorpay-php/Razorpay.php';

use Razorpay\Api\Api;

header('Content-Type: application/json');

// --- Security Check 1: User Authentication ---
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'User not authenticated. Please log in.']);
    exit();
}

// --- Security Check 2: Input Validation ---
$total_amount = filter_input(INPUT_POST, 'total_amount', FILTER_VALIDATE_FLOAT);
if (!$total_amount || $total_amount <= 0) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Invalid amount provided.']);
    exit();
}

// Use the keys defined in config.php
$api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);

$orderData = [
    'receipt'         => 'rcptid_wallet_' . uniqid(),
    'amount'          => $total_amount * 100, // Amount in the smallest currency unit (paise)
    'currency'        => 'INR',
    'payment_capture' => 1 // Automatically capture the payment
];

try {
    $razorpayOrder = $api->order->create($orderData);
    
    // Send back all necessary data for the frontend
    echo json_encode([
        'success'  => true,
        'order_id' => $razorpayOrder['id'],
        'key_id'   => RAZORPAY_KEY_ID,
        'amount'   => $orderData['amount']
    ]);

} catch (Exception $e) {
    // Catch any errors from the Razorpay API
    error_log("Razorpay Order Creation Error: " . $e->getMessage());
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'message' => 'Could not create payment order. Please try again later.']);
}