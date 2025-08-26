<?php
// This script is ONLY for Razorpay's server to call.

require 'connection.php';
require 'config.php';
require 'razorpay-php/Razorpay.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

// 1. Get the webhook body and signature from the request headers
$jsonPayload = file_get_contents('php://input');
$webhookSignature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

// 2. Set your Webhook Secret (from the Razorpay Dashboard)
$webhookSecret = WEBHOOK_SECRET; 

// If the signature or payload is missing, it's a suspicious request.
if (empty($webhookSignature) || empty($jsonPayload)) {
    http_response_code(400); // Bad Request
    exit('Invalid request.');
}

// 3. Verify the webhook signature for security
try {
    $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
    $api->utility->verifyWebhookSignature($jsonPayload, $webhookSignature, $webhookSecret);
} catch (SignatureVerificationError $e) {
    // This means the request is likely not from Razorpay. Log it and exit.
    http_response_code(401); // Unauthorized
    error_log("CRITICAL: Razorpay Webhook signature verification failed.");
    exit('Invalid signature.');
}

// 4. Decode the valid payload
$data = json_decode($jsonPayload, true);

// 5. Check if this is the event we are interested in
if (isset($data['event']) && $data['event'] === 'payment.captured') {
    $paymentEntity = $data['payload']['payment']['entity'];
    $paymentId = $paymentEntity['id'];
    $orderId = $paymentEntity['order_id'];
    $amountPaid = $paymentEntity['amount'] / 100; // Convert from paise to rupees

    // --- Database Transaction: The Core Logic ---
    try {
        $pdo->beginTransaction();

        // Find the PENDING transaction associated with this payment
        // We use the Razorpay Order ID to find our internal transaction record
        $stmt = $pdo->prepare("SELECT * FROM wallet_transactions WHERE payment_gateway_ref = :order_id AND status = 'PENDING' FOR UPDATE");
        $stmt->execute([':order_id' => $orderId]);
        $tx = $stmt->fetch();

        // If a matching pending transaction is found, update it
        if ($tx) {
            // Get the user's wallet
            $stmtWallet = $pdo->prepare("SELECT * FROM wallets WHERE wallet_id = :wallet_id FOR UPDATE");
            $stmtWallet->execute([':wallet_id' => $tx['wallet_id']]);
            $wallet = $stmtWallet->fetch();

            if ($wallet) {
                // Update the transaction to COMPLETED
                $stmtUpdateTx = $pdo->prepare(
                    "UPDATE wallet_transactions 
                     SET status = 'COMPLETED', description = :description 
                     WHERE transaction_id = :tx_id"
                );
                $stmtUpdateTx->execute([
                    ':description' => 'Credited via Razorpay. Payment ID: ' . $paymentId,
                    ':tx_id' => $tx['transaction_id']
                ]);

                // Update the user's actual wallet balance
                $newBalance = $wallet['balance'] + $tx['amount'];
                $stmtUpdateWallet = $pdo->prepare("UPDATE wallets SET balance = :new_balance WHERE wallet_id = :wallet_id");
                $stmtUpdateWallet->execute([
                    ':new_balance' => $newBalance,
                    ':wallet_id' => $wallet['wallet_id']
                ]);
            }
        }
        
        $pdo->commit();
        http_response_code(200); // OK
        echo "Webhook processed successfully.";

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Webhook DB Error: " . $e->getMessage());
        http_response_code(500); // Internal Server Error
        echo "Database processing failed.";
    }
} else {
    // If it's another event, just acknowledge it so Razorpay doesn't retry.
    http_response_code(200);
    echo "Event ignored.";
}
?>