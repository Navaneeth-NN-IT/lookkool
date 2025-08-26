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

    // Debugging: Check if user ID is retrieved correctly
    error_log("Debug: User ID = " . $userId);

    // Retrieve and sanitize input
    $productIds = $_POST['product_ids'] ?? [];
    $quantities = $_POST['product_quantities'] ?? [];
    $sizes = $_POST['selected_sizes'] ?? [];
    $colors = $_POST['selected_colors'] ?? [];

    // Debugging: Log the received POST data
    error_log("Debug: Received product IDs = " . print_r($productIds, true));
    error_log("Debug: Received quantities = " . print_r($quantities, true));
    error_log("Debug: Received sizes = " . print_r($sizes, true));
    error_log("Debug: Received colors = " . print_r($colors, true));

    // Calculate total amount
    $totalAmount = 0;
    foreach ($productIds as $productId) {
        $quantity = $quantities[$productId];
        $productStmt = $pdo->prepare("SELECT PRICE FROM products WHERE ID = ?");
        $productStmt->execute([$productId]);
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            $totalAmount += $product['PRICE'] * $quantity;
            // Debugging: Log each product's price and calculated total amount
            error_log("Debug: Product ID = $productId, Quantity = $quantity, Price = {$product['PRICE']}, Running Total = $totalAmount");
        } else {
            echo json_encode(['error' => 'Product not found']);
            exit;
        }
    }

    // Debugging: Log the calculated total amount
    error_log("Debug: Calculated total amount = $totalAmount");

    // Fetch user's details
    $stmtUser = $pdo->prepare("SELECT EMAIL, NAME, PHONE_NUMBER, ADDRESS, CITY, STATE, PINCODE FROM users WHERE id = ?");
    $stmtUser->execute([$userId]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['error' => 'User not found']);
        exit;
    }

    // Debugging: Log the user's details
    error_log("Debug: User details = " . print_r($user, true));

    // Prepare data for Razorpay order creation
    $apiKey = 'rzp_test_sk8YF416YqOFEu';
    $apiSecret = 'ZYluRE95GtaFLBrNJ59pzZyX';
    $razorpayData = [
        'amount' => $totalAmount * 100, // Amount in paise
        'currency' => 'INR',
        'receipt' => 'rcptid_' . uniqid(),
        'payment_capture' => 1,
    ];

    // Debugging: Log the Razorpay data being sent
    error_log("Debug: Razorpay data = " . print_r($razorpayData, true));

    // Create order in Razorpay
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($razorpayData));
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_USERPWD, $apiKey . ':' . $apiSecret);

    $headers = [];
    $headers[] = 'Content-Type: application/json';
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        error_log('Debug: Curl error = ' . curl_error($ch));
        echo json_encode(['error' => 'Curl error: ' . curl_error($ch)]);
        exit;
    }

    curl_close($ch);
    $orderData = json_decode($result, true);

    // Debugging: Log the response from Razorpay
    error_log("Debug: Razorpay response = " . print_r($orderData, true));

    if (isset($orderData['error'])) {
        echo json_encode(['error' => $orderData['error']['description']]);
        exit;
    }

    // Return response with Razorpay order details
    echo json_encode([
        'order_id' => $orderData['id'],
        'amount' => $razorpayData['amount'],
        'currency' => $razorpayData['currency'],
        'name' => $user['NAME'],
        'email' => $user['EMAIL'],
        'contact' => $user['PHONE_NUMBER'],
        'address' => "{$user['ADDRESS']}, {$user['CITY']}, {$user['STATE']} - {$user['PINCODE']}",
    ]);

    // Debugging: Log the JSON response being sent back to the client
    error_log("Debug: JSON response = " . json_encode([
        'order_id' => $orderData['id'],
        'amount' => $razorpayData['amount'],
        'currency' => $razorpayData['currency'],
        'name' => $user['NAME'],
        'email' => $user['EMAIL'],
        'contact' => $user['PHONE_NUMBER'],
        'address' => "{$user['ADDRESS']}, {$user['CITY']}, {$user['STATE']} - {$user['PINCODE']}",
    ]));

    exit;
} else {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}
?>
