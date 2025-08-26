<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('connection.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['error' => 'User not logged in']);
        exit;
    }

    $userId = $_SESSION['user_id'];

    // Validate incoming POST data
    $productId = isset($_POST['productId']) ? $_POST['productId'] : null;
    $quantity = isset($_POST['quantity']) ? $_POST['quantity'] : null;
    $size = isset($_POST['size']) ? $_POST['size'] : null;
    $color = isset($_POST['color']) ? $_POST['color'] : null;
    $totalAmount = isset($_POST['totalAmount']) ? $_POST['totalAmount'] * 100 : null; // Convert to paise

    if (!$productId || !$quantity || !$totalAmount) {
        echo json_encode(['error' => 'Invalid input']);
        exit;
    }

    // Fetch user's email and name
    $stmtUser = $pdo->prepare("SELECT EMAIL, NAME, PHONE_NUMBER, ADDRESS, CITY, STATE, PINCODE FROM users WHERE id = ?");
    $stmtUser->execute([$userId]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['error' => 'User not found']);
        exit;
    }

    $apiKey = 'rzp_test_sk8YF416YqOFEu';
    $apiSecret = 'ZYluRE95GtaFLBrNJ59pzZyX';

    $data = [
        'amount' => $totalAmount,
        'currency' => 'INR',
        'receipt' => 'rcptid_' . uniqid(),
        'payment_capture' => 1,
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_USERPWD, $apiKey . ':' . $apiSecret);

    $headers = ['Content-Type: application/json'];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);

    if (curl_errno($ch)) {
        // Log and display CURL errors
        error_log('Curl error: ' . curl_error($ch));
        echo json_encode(['error' => 'Curl error: ' . curl_error($ch)]);
        exit;
    }

    curl_close($ch);
    $orderData = json_decode($result, true);

    if (isset($orderData['error'])) {
        // Log and display API errors
        error_log('Razorpay error: ' . $orderData['error']['description']);
        echo json_encode(['error' => $orderData['error']['description']]);
        exit;
    }

    // Send the order data to the client for Razorpay integration
    echo json_encode([
        'order_id' => $orderData['id'],
        'amount' => $totalAmount,
        'currency' => 'INR',
        'name' => $user['NAME'],
        'email' => $user['EMAIL'],
        'contact' => $user['PHONE_NUMBER'],
        'address' => "{$user['ADDRESS']}, {$user['CITY']}, {$user['STATE']} - {$user['PINCODE']}",
    ]);
    exit;
} else {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}
