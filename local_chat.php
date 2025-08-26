<?php
// local_chat.php - v4 (Database-Aware Personal Assistant)

// The session MUST be started to remember the conversation state.
session_start();

// Include your database connection file.
// Make sure this path is correct and the file provides a PDO object named $pdo.
require 'connection.php';

header('Content-Type: application/json');

// --- THE KNOWLEDGE BASE (Now with more topics) ---
$knowledgeBase = [
    [
        'keywords' => ['hello', 'hi', 'hey', 'start'],
        'answer' => 'Hello! How can I assist you with our products, policies, or your orders today?'
    ],
    // This new entry will trigger the order lookup process
    [
        'keywords' => ['order', 'status', 'track', 'my purchase'],
        'action' => 'start_order_lookup' // A special tag to trigger an action instead of a simple answer
    ],
    // New entry for website usage instructions
    [
        'keywords' => ['how to use', 'how to shop', 'guide', 'instructions'],
        'answer' => "Of course! To shop with us:\n1. Browse products on our 'Shop' page.\n2. Click on a product you like to see details.\n3. Select your preferred color and size, then click 'Add to Cart'.\n4. When you're ready, go to your cart and proceed to checkout!"
    ],
    // All your other Q&A pairs remain here...
    [
        'keywords' => ['delivery', 'delivered', 'ship', 'dispatch', 'how long', 'when will i get'],
        'answer' => 'Delivery time depends on your location and product availability. We partner with top couriers for fast delivery and you will be notified at each stage of the shipping process.'
    ],
    [
        'keywords' => ['return', 'exchange', 'send back'],
        'answer' => 'Yes, you can request a return within 3 days of delivery for damaged products, wrong items, or size mismatches. Please note, an unboxing video is mandatory to validate the return.'
    ],
    [
        'keywords' => ['location', 'address', 'where', 'store'],
        'answer' => 'Our store is located at: Look Kool, 39/8, Union Road, Kavundampalayam, Coimbatore-641030.'
    ],
    [
        'keywords' => ['contact', 'phone', 'number', 'call', 'email'],
        'answer' => 'You can call us at +91 99765 59167 or email us at support@lookkoolladiesworld.com.'
    ],
    [
        'keywords' => ['thanks', 'thank you', 'ok', 'bye'],
        'answer' => 'You\'re welcome! Is there anything else I can help you with?'
    ]
];

$defaultResponse = 'I apologize, but I can only answer questions about our store policies, orders, or how to use the site. How can I assist you?';

// --- Main Logic ---

$input = json_decode(file_get_contents('php://input'), true);
$userMessage = strtolower(trim($input['message'] ?? ''));

// Determine the current state of the conversation from the session
$chatState = $_SESSION['chat_state'] ?? 'default';

$response = '';

switch ($chatState) {
    case 'awaiting_phone_number':
        // User has provided a phone number
        if (preg_match('/^\d{10}$/', $userMessage)) {
            $stmt = $pdo->prepare("SELECT ID FROM users WHERE PHONE_NUMBER = ?");
            $stmt->execute([$userMessage]);
            $user = $stmt->fetch();

            if ($user) {
                $userId = $user['ID'];
                $orderStmt = $pdo->prepare("SELECT razorpay_order_id, order_date, total_amount FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 5");
                $orderStmt->execute([$userId]);
                $orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC);

                if ($orders) {
                    $_SESSION['found_orders'] = $orders; // Store found orders in session
                    $response = "Great! I found the following recent orders. Please select one to check its status:<br><br>";
                    foreach ($orders as $order) {
                        $formattedDate = date("d M, Y", strtotime($order['order_date']));
                        // We create clickable buttons with data attributes
                        $response .= "<button class='order-select-btn' data-order-id='{$order['razorpay_order_id']}'>Order from {$formattedDate} (₹{$order['total_amount']})</button>";
                    }
                    $_SESSION['chat_state'] = 'awaiting_order_selection';
                } else {
                    $response = "I found your account, but it looks like you haven't placed any orders yet. How else can I help?";
                    unset($_SESSION['chat_state']); // Reset state
                }
            } else {
                $response = "I'm sorry, I couldn't find an account with that phone number. Please try again or check the number.";
                // We keep the state as 'awaiting_phone_number' for them to retry
            }
        } else {
            $response = "That doesn't look like a valid 10-digit mobile number. Please enter a valid number to proceed.";
        }
        break;

    case 'awaiting_order_selection':
        // User has clicked an order button
        $selectedOrderId = $userMessage; // The JS will send the order ID as the message
        $foundOrder = null;
        if (isset($_SESSION['found_orders'])) {
            foreach ($_SESSION['found_orders'] as $order) {
                if ($order['razorpay_order_id'] === $selectedOrderId) {
                    $foundOrder = $order;
                    break;
                }
            }
        }
        
        if ($foundOrder) {
            $statusStmt = $pdo->prepare("SELECT status FROM orders WHERE razorpay_order_id = ?");
            $statusStmt->execute([$selectedOrderId]);
            $orderStatus = $statusStmt->fetchColumn();
            
            $response = "The status for your order from " . date("d M, Y", strtotime($foundOrder['order_date'])) . " is: **" . htmlspecialchars($orderStatus) . "**. Is there anything else I can help with?";
        } else {
            $response = "I'm sorry, that's not a valid selection. Please choose one of the buttons I provided.";
        }
        unset($_SESSION['chat_state'], $_SESSION['found_orders']); // Reset state completely
        break;

    default: // Normal Q&A
        $userWords = preg_split('/\s+/', preg_replace('/[^\w\s]/', '', $userMessage));
        $scores = [];
        $bestMatchAction = null;

        foreach ($knowledgeBase as $index => $qa) {
            $scores[$index] = 0;
            foreach ($qa['keywords'] as $keyword) {
                if (strpos($userMessage, $keyword) !== false) {
                    $scores[$index] += strlen($keyword);
                    if (isset($qa['action'])) {
                        $bestMatchAction = $qa['action'];
                    }
                }
            }
        }
        
        $bestIndex = -1;
        $maxScore = 0;
        foreach ($scores as $index => $score) {
            if ($score > $maxScore) {
                $maxScore = $score;
                $bestIndex = $index;
            }
        }

        if ($bestMatchAction === 'start_order_lookup') {
            $response = "I can help with that. To find your orders, please enter the 10-digit mobile number associated with your account.";
            $_SESSION['chat_state'] = 'awaiting_phone_number'; // Set the state
        } elseif ($bestIndex !== -1 && $maxScore > 0) {
            $response = $knowledgeBase[$bestIndex]['answer'];
        } else {
            $response = $defaultResponse;
        }
        break;
}

// Send the response back as JSON
echo json_encode(['reply' => $response]);