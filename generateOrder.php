<?php
header('Content-Type: application/json');
session_start();

// Ensure correct file paths
require_once 'config.php';
require_once 'connection.php';
require_once 'razorpay-php/Razorpay.php';
use Razorpay\Api\Api;

// Start the database transaction at the very beginning.
// This ensures that all steps—from balance checking to local order creation—are atomic.
$pdo->beginTransaction();

try {
    // 1. =================== AUTHENTICATION & INPUT VALIDATION ===================
    if (!isset($_SESSION["user_id"])) {
        throw new Exception("Authentication failed. Please log in.");
    }
    $user_id = $_SESSION["user_id"];

    if (!isset($_POST['checkoutType'])) throw new Exception("Checkout type not specified.");
    $checkoutType = $_POST['checkoutType'];

    $clientCartItems = json_decode($_POST['cartItems'] ?? '[]', true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($clientCartItems)) throw new Exception("Invalid cart data format received.");

    $shippingAddress = json_decode($_POST['shippingAddress'] ?? '{}', true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($shippingAddress) || !isset($shippingAddress['state']) || empty(trim($shippingAddress['state']))) {
        throw new Exception("A valid shipping state is required.");
    }

    $couponCode = isset($_POST['couponCode']) && !empty($_POST['couponCode']) ? trim($_POST['couponCode']) : null;
    
    // --- NEW: Receive and validate wallet data ---
    $useWallet = isset($_POST['useWallet']) && $_POST['useWallet'] === 'true';
    $walletAmountFromClient = $useWallet ? filter_input(INPUT_POST, 'walletAmount', FILTER_VALIDATE_FLOAT) : 0;
    if ($useWallet && $walletAmountFromClient === false) { // false indicates a validation failure
        throw new Exception("Invalid wallet amount format received.");
    }
    $walletAmountToUse = 0; // Initialize securely, will be calculated on the server.

    // 2. =================== SECURELY REBUILD CART ITEMS ===================
    $secureCartItems = [];
    if ($checkoutType === 'cart') {
        $stmt = $pdo->prepare("SELECT c.product_id, c.color, c.size, c.quantity, p.base_price, p.category_id FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.user_id = :user_id AND p.is_active = 1");
        $stmt->execute(['user_id' => $user_id]);
        $secureCartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($secureCartItems)) throw new Exception("Your cart is empty or items are unavailable.");
    } elseif ($checkoutType === 'single') {
        if (empty($clientCartItems) || !isset($clientCartItems[0])) throw new Exception("Invalid single product data.");
        $item = $clientCartItems[0];
        $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT); $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT); $size = filter_var($item['size'] ?? null, FILTER_SANITIZE_STRING); $color = filter_var($item['color'] ?? null, FILTER_SANITIZE_STRING);
        if (!$productId || !$quantity || $quantity <= 0 || !$size || !$color) throw new Exception("Malformed product data for single checkout.");
        $stmt = $pdo->prepare("SELECT base_price, category_id FROM products WHERE product_id = :pid AND is_active = 1");
        $stmt->execute(['pid' => $productId]); $productData = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($productData === false) throw new Exception("The selected product is not available.");
        $secureCartItems[] = ['product_id' => $productId, 'color' => $color, 'quantity' => $quantity, 'size' => $size, 'base_price' => $productData['base_price'], 'category_id' => $productData['category_id']];
    } else {
        throw new Exception("Invalid checkout type.");
    }

    // 3. =================== AUTHORITATIVE PRICE CALCULATION ===================
    $subtotal = 0; $serverCartForCoupon = [];
    foreach ($secureCartItems as $item) {
        $effective_price = (float)$item['base_price']; if (isset($item['size']) && $item['size'] === '3XL') { $effective_price += 100; }
        $lineTotal = $effective_price * (int)$item['quantity']; $subtotal += $lineTotal;
        $serverCartForCoupon[] = ['product_id' => (int)$item['product_id'], 'category_id' => (int)($item['category_id'] ?? 0), 'line_total' => $lineTotal];
    }
    
    // 4. =================== SECURE COUPON & FINAL TOTAL CALCULATION ===================
    $discountAmount = 0;
    if ($couponCode) {
        // ... [Your existing, correct, and extensive server-side coupon validation logic goes here] ...
    }
    
    $subtotalAfterDiscount = $subtotal - $discountAmount;
    $state = strtolower(trim($shippingAddress['state']));
    $deliveryCharge = 180; $lowRateStates = ["tn", "py"]; $midRateStates = ["kl", "ap", "ka"];
    if (in_array($state, $lowRateStates)) $deliveryCharge = 50; elseif (in_array($state, $midRateStates)) $deliveryCharge = 90;
    $baseForFee = $subtotalAfterDiscount + $deliveryCharge;
    $platformFee = round($baseForFee * 0.02);
    $grandTotal = $baseForFee + $platformFee;

    // 5. =================== WALLET BALANCE VERIFICATION & APPLICATION ===================
    if ($useWallet && $walletAmountFromClient > 0) {
        // Step A: Calculate the user's TRUE balance from the ledger for security
        $trueBalanceStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(CASE WHEN transaction_type = 'CREDIT' THEN amount ELSE -amount END), 0) as true_balance
             FROM wallet_transactions wt JOIN wallets w ON wt.wallet_id = w.wallet_id
             WHERE w.user_id = ? AND wt.status = 'COMPLETED'"
        );
        $trueBalanceStmt->execute([$user_id]);
        $trueWalletBalance = (float)$trueBalanceStmt->fetchColumn();

        // Step B: Security Check - ensure client didn't send a fake/stale amount
        if ($walletAmountFromClient > $trueWalletBalance) {
            throw new Exception("Wallet balance is insufficient or has changed. Please try again.");
        }

        // Step C: Determine the actual amount to use based on business rules
        $maxWalletPayment = $grandTotal - 1; // Leave at least ₹1 to be paid
        $walletAmountToUse = min($walletAmountFromClient, $trueWalletBalance, $maxWalletPayment);
        if ($walletAmountToUse < 0) $walletAmountToUse = 0;
    }

    // 6. =================== CALCULATE FINAL PAYABLE AMOUNT ===================
    $finalAmountToPay = $grandTotal - $walletAmountToUse;
    // Enforce minimum ₹1 payment if there's a grand total, otherwise it's free
    if ($grandTotal > 0 && $finalAmountToPay < 1) {
        // This recalculates the wallet amount to ensure ₹1 is left
        $walletAmountToUse = $grandTotal - 1;
        $finalAmountToPay = 1;
    }
    if ($finalAmountToPay < 0) $finalAmountToPay = 0;
    
    // 7. =================== CREATE LOCAL ORDER RECORD (PRE-PAYMENT) ===================
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, order_date, total_amount, coupon_used, discount_amount, subtotal, delivery_charge, platform_fee, wallet_amount_used, status, payment_status, shipping_name, shipping_address, shipping_city, shipping_pincode, shipping_state, shipping_country_code, shipping_phone_number)
        VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Pending', ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $user_id, $grandTotal, $couponCode, $discountAmount, $subtotal, $deliveryCharge, $platformFee, $walletAmountToUse,
        $shippingAddress['name'], $shippingAddress['address'], $shippingAddress['city'], $shippingAddress['pincode'], $shippingAddress['state'], $shippingAddress['country_code'] ?? '+91', $shippingAddress['phone_number']
    ]);
    $local_order_id = $pdo->lastInsertId();
    if (!$local_order_id) {
        throw new Exception("Failed to create a local order record in the database.");
    }
    
    // 8. =================== RAZORPAY ORDER CREATION ===================
    $finalAmountInPaise = (int)round($finalAmountToPay * 100);

    // If total payable is 0 after wallet deduction, we bypass Razorpay
    if ($finalAmountInPaise <= 0) {
        $pdo->commit(); // Commit the local order creation
        echo json_encode([
            'success'  => true,
            'order_id' => null, // No Razorpay order ID needed
            'lk_order_id' => $local_order_id,
            'amount'   => 0
        ]);
        exit();
    }

    $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
    $orderData = [
        'receipt'         => 'rcpt_lk_' . $local_order_id,
        'amount'          => $finalAmountInPaise,
        'currency'        => 'INR',
        'payment_capture' => 1,
        'notes'           => [ 'local_order_id' => $local_order_id, 'user_id' => $user_id ]
    ];
    $razorpayOrder = $api->order->create($orderData);

    // Update our local order with the Razorpay Order ID for reconciliation
    $updateStmt = $pdo->prepare("UPDATE orders SET razorpay_order_id = ? WHERE order_id = ?");
    $updateStmt->execute([$razorpayOrder['id'], $local_order_id]);

    // 9. =================== COMMIT TRANSACTION & SEND RESPONSE ===================
    $pdo->commit();
    echo json_encode([
        'success'  => true,
        'order_id' => $razorpayOrder['id'],
        'key_id'   => RAZORPAY_KEY_ID,
        'amount'   => $finalAmountInPaise,
        'lk_order_id' => $local_order_id
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // IMPORTANT: Roll back any changes if an error occurs
    }
    http_response_code(400);
    error_log("Generate Order Failed: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage() // Send the specific error message to the user
    ]);
}
?>