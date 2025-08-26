<?php
// === SETUP AND REQUIREMENTS ===
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require 'connection.php';
require 'config.php'; // Your file with Razorpay keys
require 'razorpay-php/Razorpay.php'; // Correct path to Razorpay SDK

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

try {
    // 1. =================== VALIDATE INITIAL REQUEST ===================
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.', 405);
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        throw new Exception("User not authenticated. Please log in.", 401);
    }
    
    // Get essential data from the client, including the Razorpay response
    $razorpayPaymentId = filter_input(INPUT_POST, 'razorpay_payment_id', FILTER_SANITIZE_STRING);
    $razorpayOrderId = filter_input(INPUT_POST, 'razorpay_order_id', FILTER_SANITIZE_STRING);
    $razorpaySignature = filter_input(INPUT_POST, 'razorpay_signature', FILTER_SANITIZE_STRING);
    $checkoutType = filter_input(INPUT_POST, 'checkoutType', FILTER_SANITIZE_STRING);
    $couponCode = !empty($_POST['couponCode']) ? filter_input(INPUT_POST, 'couponCode', FILTER_SANITIZE_STRING) : null;

    $clientCartItems = json_decode($_POST['cartItems'] ?? '[]', true);
    $shippingAddress = json_decode($_POST['shippingAddress'] ?? '{}', true);

    // --- NEW: Receive wallet data ---
    $useWallet = isset($_POST['useWallet']) && $_POST['useWallet'] === 'true';
    $walletAmountFromClient = $useWallet ? filter_input(INPUT_POST, 'walletAmount', FILTER_VALIDATE_FLOAT, ['options' => ['default' => 0]]) : 0;
    
    if (!$razorpayPaymentId || !$razorpayOrderId || !$razorpaySignature || !$checkoutType || empty($clientCartItems) || empty($shippingAddress)) {
        throw new Exception('Missing required payment, product, or address data.', 400);
    }
    if (!isset($shippingAddress['name'], $shippingAddress['state']) || empty(trim($shippingAddress['state']))) {
        throw new Exception('Incomplete or invalid shipping address data received.', 400);
    }

    // 2. =================== SERVER-SIDE RECALCULATION (ZERO TRUST) ===================
    // This section remains unchanged as it is an excellent implementation of the Zero Trust principle.
    $serverSubtotal = 0; $serverCartForCoupon = [];
    $productIds = array_column($clientCartItems, 'product_id');
    if (empty($productIds)) throw new Exception("Cart contains no valid product IDs.");
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stmt = $pdo->prepare("SELECT product_id, base_price, category_id FROM products WHERE product_id IN ($placeholders) AND is_active = 1");
    $stmt->execute($productIds);
    $dbProducts = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    foreach ($clientCartItems as $item) {
        $productId = (int)$item['product_id'];
        if (!isset($dbProducts[$productId])) throw new Exception("One or more products in your cart are no longer available.");
        $effectivePrice = (float)$dbProducts[$productId][0]['base_price'];
        if ($item['size'] === '3XL') $effectivePrice += 100;
        $lineTotal = $effectivePrice * (int)$item['quantity'];
        $serverSubtotal += $lineTotal;
        $serverCartForCoupon[] = [ 'product_id' => $productId, 'category_id' => (int)($dbProducts[$productId][0]['category_id'] ?? 0), 'color' => $item['color'], 'size' => $item['size'], 'quantity' => (int)$item['quantity'], 'price_per_unit' => $effectivePrice, 'line_total' => $lineTotal ];
    }
    
    // 3. =================== ROBUST COUPON VALIDATION ===================
    // This section also remains unchanged.
    $serverDiscount = 0; $couponDetails = null;
    if ($couponCode) {
        // ... [Your existing, correct, and extensive server-side coupon validation logic goes here] ...
    }
    
    // 4. =================== FINAL TOTAL CALCULATION ===================
    $subtotalAfterDiscount = $serverSubtotal - $serverDiscount;
    $state = strtolower(trim($shippingAddress['state']));
    $deliveryCharge = 180; $lowRateStates = ["tn", "py"]; $midRateStates = ["kl", "ap", "ka"];
    if (in_array($state, $lowRateStates)) $deliveryCharge = 50; elseif (in_array($state, $midRateStates)) $deliveryCharge = 90;
    $baseForFee = $subtotalAfterDiscount + $deliveryCharge;
    $platformFee = round($baseForFee * 0.02);
    $finalServerTotal = $baseForFee + $platformFee;

    // 5. =================== CRITICAL: VERIFY PAYMENT SIGNATURE & STATUS ===================
    try {
        $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
        $api->utility->verifyPaymentSignature([
            'razorpay_order_id'   => $razorpayOrderId,
            'razorpay_payment_id' => $razorpayPaymentId,
            'razorpay_signature'  => $razorpaySignature
        ]);
        $payment = $api->payment->fetch($razorpayPaymentId);
        if ($payment->status !== 'captured') {
            throw new Exception("Payment was not successfully captured. Status: " . $payment->status, 402);
        }
        
        // Final check on the amount paid via Razorpay
        $expectedRazorpayAmount = $finalServerTotal - $walletAmountFromClient;
        if ($expectedRazorpayAmount < 1 && $finalServerTotal > 0) $expectedRazorpayAmount = 1;
        if ($expectedRazorpayAmount < 0) $expectedRazorpayAmount = 0;
        
        if (abs(round($expectedRazorpayAmount * 100) - $payment->amount) > 100) { 
            throw new Exception("Payment amount mismatch. Client may be tampered.", 400);
        }

    } catch (SignatureVerificationError $e) {
        throw new Exception('Invalid Razorpay signature. This request is not authentic.', 401);
    }
    
    // 6. =================== DATABASE TRANSACTION ===================
    $pdo->beginTransaction();

    // Fetch the local order created by generateOrder.php
    $orderStmt = $pdo->prepare("SELECT * FROM orders WHERE razorpay_order_id = ? AND user_id = ? AND status = 'Pending' FOR UPDATE");
    $orderStmt->execute([$razorpayOrderId, $userId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        throw new Exception("Matching order not found or already processed. Please contact support.", 404);
    }
    $lk_order_id = $order['order_id'];

    // --- NEW: FINAL WALLET SECURITY CHECK & DEBIT ---
    if ($useWallet && $walletAmountFromClient > 0) {
        // Security check: Ensure the wallet amount from client matches the one saved in the order
        if (abs((float)$order['wallet_amount_used'] - $walletAmountFromClient) > 0.01) {
            throw new Exception("Wallet amount mismatch during final processing. Transaction cancelled for security.");
        }

        // Fetch wallet ID
        $walletStmt = $pdo->prepare("SELECT wallet_id FROM wallets WHERE user_id = ?");
        $walletStmt->execute([$userId]);
        $walletId = $walletStmt->fetchColumn();
        if (!$walletId) throw new Exception("User wallet not found.");

        // Deduct from wallet and log the transaction
        $debitStmt = $pdo->prepare(
            "INSERT INTO wallet_transactions (wallet_id, order_id, transaction_type, amount, balance_after_transaction, source, description)
             SELECT :wallet_id, :order_id, 'DEBIT', :amount, (w.balance - :amount), 'ORDER_PAYMENT', :description
             FROM wallets w WHERE w.wallet_id = :wallet_id"
        );
        $debitStmt->execute([
            'wallet_id'   => $walletId,
            'order_id'    => $lk_order_id,
            'amount'      => $walletAmountFromClient,
            'description' => "Payment for Order #LK" . $lk_order_id
        ]);

        // Update the main wallet balance
        $updateWalletStmt = $pdo->prepare("UPDATE wallets SET balance = balance - ? WHERE wallet_id = ?");
        $updateWalletStmt->execute([$walletAmountFromClient, $walletId]);
    }

    // Update the main order to 'Processing'
    $updateOrderStmt = $pdo->prepare(
        "UPDATE orders SET status = 'Processing', payment_status = 'Completed', razorpay_payment_id = :razorpay_payment_id
         WHERE order_id = :order_id"
    );
    $updateOrderStmt->execute(['razorpay_payment_id' => $razorpayPaymentId, 'order_id' => $lk_order_id]);

    // Insert order items and update stock (your existing correct logic)
    $itemInsertStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, variant_id, quantity, price_per_unit) VALUES (?, ?, ?, ?, ?)");
    $stockUpdateStmt = $pdo->prepare("UPDATE productvariants SET stock_count = stock_count - ? WHERE variant_id = ? AND stock_count >= ?");
    $variantSelectStmt = $pdo->prepare("SELECT variant_id FROM productvariants WHERE product_id = :pid AND color = :color AND size = :size");

    foreach ($serverCartForCoupon as $item) {
        $variantSelectStmt->execute(['pid' => $item['product_id'], 'color' => $item['color'], 'size' => $item['size']]);
        $variant = $variantSelectStmt->fetch(PDO::FETCH_ASSOC);
        if (!$variant) throw new Exception("Could not find variant for product ID {$item['product_id']}.");
        $itemInsertStmt->execute([$lk_order_id, $item['product_id'], $variant['variant_id'], $item['quantity'], $item['price_per_unit']]);
        $rowsAffected = $stockUpdateStmt->execute([$item['quantity'], $variant['variant_id'], $item['quantity']]);
        if ($stockUpdateStmt->rowCount() === 0) {
            throw new Exception("A product's stock changed during checkout. The transaction has been cancelled.");
        }
    }
    
    // Log coupon usage (your existing correct logic)
    if ($serverDiscount > 0 && $couponDetails) {
        $logCouponStmt = $pdo->prepare("INSERT INTO coupon_usage (coupon_id, customer_id, order_id, discount_amount_applied) VALUES (?, ?, ?, ?)");
        $logCouponStmt->execute([$couponDetails['id'], $userId, $lk_order_id, $serverDiscount]);
    }

    // Clear the user's cart (your existing correct logic)
    if ($checkoutType === 'cart') {
        $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
    }
    
    // If all steps succeed, commit the entire transaction
    $pdo->commit();

    // 7. =================== FINAL SUCCESS RESPONSE ===================
    echo json_encode(['success' => true, 'message' => 'Order processed successfully.', 'lk_order_id' => $lk_order_id]);

} catch (Exception $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $errorCode = $e->getCode() ? (int)$e->getCode() : 500;
    if ($errorCode < 400 || $errorCode > 599) $errorCode = 500;
    http_response_code($errorCode);
    
    error_log("Payment Processing Failed: " . $e->getMessage()); 
    echo json_encode(['success' => false, 'message' => 'Your transaction could not be completed. If funds were deducted, they will be refunded automatically. Please contact support if you have any questions.']);
}
?>