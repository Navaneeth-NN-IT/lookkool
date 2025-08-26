<?php
session_start();
require 'connection.php';
require 'config.php';
require 'razorpay-php/Razorpay.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

if (!isset($_SESSION['user_id'])) { /* ... authentication check ... */ }

$top_up_amount = filter_input(INPUT_POST, 'top_up_amount', FILTER_VALIDATE_FLOAT);
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? null;
$razorpay_order_id = $_POST['razorpay_order_id'] ?? null;
$razorpay_signature = $_POST['razorpay_signature'] ?? null;

if (!$top_up_amount || !$razorpay_payment_id || !$razorpay_order_id || !$razorpay_signature) { /* ... validation check ... */ }

try {
    $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
    $api->utility->verifyPaymentSignature([
        'razorpay_order_id'   => $razorpay_order_id,
        'razorpay_payment_id' => $razorpay_payment_id,
        'razorpay_signature'  => $razorpay_signature
    ]);

    // --- MODIFIED LOGIC: ONLY CREATE A PENDING TRANSACTION ---
    $pdo->beginTransaction();

    // Get wallet ID, create if it doesn't exist
    $stmt = $pdo->prepare("SELECT wallet_id FROM wallets WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $wallet_id = $stmt->fetchColumn();
    if (!$wallet_id) {
        $stmt_create = $pdo->prepare("INSERT INTO wallets (user_id) VALUES (?)");
        $stmt_create->execute([$_SESSION['user_id']]);
        $wallet_id = $pdo->lastInsertId();
    }
    
    // Create the transaction record but mark it as PENDING
    $stmt_log = $pdo->prepare(
        "INSERT INTO wallet_transactions (wallet_id, status, transaction_type, amount, balance_after_transaction, source, description, payment_gateway_ref) 
         VALUES (:wallet_id, 'PENDING', 'CREDIT', :amount, 0, 'TOP_UP', :description, :ref)"
    );
    $stmt_log->execute([
        'wallet_id'   => $wallet_id,
        'amount'      => $top_up_amount,
        'description' => 'Top-up initiated, awaiting confirmation.',
        'ref'         => $razorpay_order_id // Store the Razorpay Order ID as the reference
    ]);
    
    $pdo->commit();
    
    // Tell the user their payment is being processed. It will reflect shortly.
    $response = ['success' => true, 'message' => 'Payment successful! Your wallet will be updated in a few moments.'];

} catch (SignatureVerificationError $e) {
    http_response_code(400);
    $response['message'] = 'Payment verification failed. Invalid signature.';
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    $response['message'] = 'Database error. Could not record transaction.';
    error_log("Wallet Pending Tx Error: " . $e->getMessage());
}

echo json_encode($response);