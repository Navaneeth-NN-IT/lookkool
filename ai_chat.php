<?php
// ai_chat.php - FINAL VERSION for Gemini model via generateContent

ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'connection.php';
require __DIR__ . '/vendor/autoload.php';

use Google\Auth\ApplicationDefaultCredentials;
use GuzzleHttp\Client;

session_start();
header('Content-Type: application/json');

// --- Configuration ---
$your_project_number = '159001558405';
$your_model_id = 'publishers/google/models/gemini-1.0-pro';

$your_region = 'us-central1';
$keyFilePath = 'C:/xampp/htdocs/gcp_keys/opportune-box-414004-44b931bb0248.json';
// --- End of Configuration ---

function sendErrorResponse($userMessage, $logMessage = null) {
    if ($logMessage) error_log("AI CHATBOT DEBUG: " . $logMessage);
    echo json_encode(['reply' => "[DEBUG] ERROR: " . $userMessage]);
    exit;
}
if (!file_exists($keyFilePath)) sendErrorResponse("Key file NOT found at `{$keyFilePath}`.");

$order_action_keywords = ['order', 'status', 'track', 'my purchase', 'my orders', 'my stuff'];
$input = json_decode(file_get_contents('php://input'), true);
$userMessage = trim($input['message'] ?? '');
$userMessageLower = strtolower($userMessage);
$chatState = $_SESSION['chat_state'] ?? 'default';

function hasKeyword($message, $keywords) {
    foreach ($keywords as $word) {
        if (strpos($message, $word) !== false) return true;
    }
    return false;
}

// --- BLOCK 1: Order Lookup from MySQL ---
if ($chatState !== 'default' || hasKeyword($userMessageLower, $order_action_keywords)) {
    if ($chatState === 'default' && hasKeyword($userMessageLower, $order_action_keywords)) {
        $chatState = 'start_order_lookup';
    }

    switch ($chatState) {
        case 'start_order_lookup':
            $response = "I can help with that. Please enter your 10-digit mobile number used at checkout.";
            $_SESSION['chat_state'] = 'awaiting_phone_number';
            break;

        case 'awaiting_phone_number':
            if (preg_match('/^\d{10}$/', $userMessage)) {
                $stmt = $pdo->prepare("SELECT ID FROM users WHERE PHONE_NUMBER = ?");
                $stmt->execute([$userMessage]);
                $user = $stmt->fetch();
                if ($user) {
                    $orderStmt = $pdo->prepare("SELECT razorpay_order_id, order_date, total_amount FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 5");
                    $orderStmt->execute([$user['ID']]);
                    $orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC);
                    if ($orders) {
                        $_SESSION['found_orders'] = $orders;
                        $response = "Here are your recent orders. Please select one:<br><br>";
                        foreach ($orders as $order) {
                            $formattedDate = date("d M, Y", strtotime($order['order_date']));
                            $response .= "<button class='order-select-btn' data-order-id='{$order['razorpay_order_id']}'>Order from {$formattedDate} (₹" . number_format($order['total_amount'], 2) . ")</button>";
                        }
                        $_SESSION['chat_state'] = 'awaiting_order_selection';
                    } else {
                        $response = "No recent orders found. Need help with something else?";
                        unset($_SESSION['chat_state']);
                    }
                } else {
                    $response = "No account found with that number. Please check and try again.";
                }
            } else {
                $response = "Please enter a valid 10-digit mobile number.";
            }
            break;

        case 'awaiting_order_selection':
            $selectedOrderId = $userMessage;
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
                $response = "Your order from " . date("d M, Y", strtotime($foundOrder['order_date'])) . " is: <b>" . htmlspecialchars($orderStatus) . "</b>. Anything else I can help with?";
            } else {
                $response = "Invalid selection. Please choose one of the buttons shown earlier.";
            }
            unset($_SESSION['chat_state'], $_SESSION['found_orders']);
            break;

        default:
            $response = "Something went wrong. Let's start over. How can I help you today?";
            unset($_SESSION['chat_state'], $_SESSION['found_orders']);
            break;
    }

    echo json_encode(['reply' => $response]);
} else {
    // --- BLOCK 2: General AI Chat using Gemini via generateContent ---
    try {
        putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $keyFilePath);
        $scopes = ['https://www.googleapis.com/auth/cloud-platform'];
        $auth = ApplicationDefaultCredentials::getCredentials($scopes);
        $token = $auth->fetchAuthToken();
        if (!isset($token['access_token'])) {
            throw new Exception('Failed to fetch access token from Google.');
        }
        $accessToken = $token['access_token'];

       $apiUrl = "https://{$your_region}-aiplatform.googleapis.com/v1/projects/{$your_project_number}/locations/{$your_region}/{$your_model_id}:generateContent";


        $data = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userMessage]
                    ]
                ]
            ]
        ];

        $client = new Client(['verify' => false]);
        $guzzleResponse = $client->post($apiUrl, [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($data)
        ]);

        $body = $guzzleResponse->getBody();
        $responseData = json_decode($body, true);

        $botReply = $responseData['candidates'][0]['content']['parts'][0]['text']
            ?? 'Sorry, I could not generate a response. Please try again.';

        echo json_encode(['reply' => $botReply]);

    } catch (Exception $e) {
        $errorMessage = $e->getMessage();
        sendErrorResponse(
            "An exception occurred during the API call:<br><b>" . htmlspecialchars($errorMessage) . "</b>",
            "Caught Exception: " . get_class($e) . " - " . $errorMessage
        );
    }
}
?>
