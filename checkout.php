<?php
session_start();
require "connection.php";

// A list of states and union territories for the dropdown menu.
$states = [
    'AP' => 'Andhra Pradesh', 'AR' => 'Arunachal Pradesh', 'AS' => 'Assam', 'BR' => 'Bihar', 'CG' => 'Chhattisgarh', 'GA' => 'Goa', 'GJ' => 'Gujarat', 'HR' => 'Haryana', 'HP' => 'Himachal Pradesh', 'JH' => 'Jharkhand', 'KA' => 'Karnataka', 'KL' => 'Kerala', 'MP' => 'Madhya Pradesh', 'MH' => 'Maharashtra', 'MN' => 'Manipur', 'ML' => 'Meghalaya', 'MZ' => 'Mizoram', 'NL' => 'Nagaland', 'OD' => 'Odisha', 'PB' => 'Punjab', 'RJ' => 'Rajasthan', 'SK' => 'Sikkim', 'TN' => 'Tamil Nadu', 'TS' => 'Telangana', 'TR' => 'Tripura', 'UP' => 'Uttar Pradesh', 'UK' => 'Uttarakhand', 'WB' => 'West Bengal', 'AN' => 'Andaman and Nicobar Islands', 'CH' => 'Chandigarh', 'DH' => 'Dadra and Nagar Haveli and Daman and Diu', 'DL' => 'Delhi', 'JK' => 'Jammu and Kashmir', 'LD' => 'Lakshadweep', 'PY' => 'Puducherry', 'LA' => 'Ladakh'
];

// --- SECURITY: Crucial login check at the very top ---
if (!isset($_SESSION['user_id'])) { 
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please login to proceed.']);
    } else {
        echo "<script>alert('Please login to proceed with the checkout.'); window.location.href = 'login.php';</script>";
    }
    exit();
}

include 'header.php';
$user_id = $_SESSION['user_id'];

try {
    // --- Cart & Product Fetching Logic ---
    $cartItems = []; $subtotal = 0; $serverCartForCouponCheck = [];
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["product_id"])) {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT); $color = filter_input(INPUT_POST, 'color', FILTER_SANITIZE_STRING); $size = filter_input(INPUT_POST, 'size', FILTER_SANITIZE_STRING); $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
        if (!$productId || !$color || !$size || $quantity <= 0) throw new Exception("Invalid product data received.");
        $query = $pdo->prepare("SELECT p.product_id, p.product_name, p.base_price, p.category_id, pv.variant_id, (SELECT pi.image_path FROM productimages pi JOIN productvariants pv_inner ON pi.variant_id = pv_inner.variant_id WHERE pv_inner.product_id = p.product_id AND pv_inner.color = :color ORDER BY pi.image_id ASC LIMIT 1) AS image_path FROM products p JOIN productvariants pv ON pv.product_id = p.product_id AND pv.color = :color AND pv.size = :size WHERE p.product_id = :product_id AND p.is_active = 1");
        $query->execute(["product_id" => $productId, "color" => $color, "size" => $size]); $productDetails = $query->fetch(PDO::FETCH_ASSOC);
        if (!$productDetails) throw new Exception("The selected product variant is not available.");
        $cartItems = [["product_id" => $productId, "variant_id" => $productDetails["variant_id"], "color" => $color, "size" => $size, "quantity" => $quantity, "product_name" => $productDetails["product_name"], "base_price" => $productDetails["base_price"], "image_path" => $productDetails["image_path"], "category_id" => $productDetails["category_id"]]];
    } else {
        $query = $pdo->prepare("SELECT c.cart_id, c.product_id, c.color, c.size, c.quantity, p.product_name, p.base_price, p.category_id, pv.variant_id, (SELECT pi.image_path FROM productimages pi JOIN productvariants pv_inner ON pi.variant_id = pv_inner.variant_id WHERE pv_inner.product_id = p.product_id AND pv_inner.color = c.color ORDER BY pi.image_id ASC LIMIT 1) AS image_path FROM cart c JOIN products p ON c.product_id = p.product_id JOIN productvariants pv ON pv.product_id = c.product_id AND pv.color = c.color AND pv.size = c.size WHERE c.user_id = :user_id AND p.is_active = 1");
        $query->execute(["user_id" => $user_id]); $cartItems = $query->fetchAll(PDO::FETCH_ASSOC);
        if (empty($cartItems)) { echo "<script>alert('Your shopping cart is empty.'); window.location.href = 'index.php';</script>"; exit(); }
    }
    foreach ($cartItems as &$item) {
        $effective_price = (float)$item["base_price"]; if ($item["size"] === '3XL') $effective_price += 100;
        $item['final_price_per_unit'] = $effective_price; $lineTotal = $effective_price * (int)$item["quantity"];
        $subtotal += $lineTotal; $serverCartForCouponCheck[] = ['product_id' => (int)$item['product_id'], 'category_id' => (int)($item['category_id'] ?? 0), 'line_total' => $lineTotal];
    }
    unset($item);
    
    // --- Coupon Discovery Logic ---
    $eligibleCoupons = []; $unlockableCoupons = [];
    $potentialCouponsStmt = $pdo->prepare("SELECT c.*, (SELECT COUNT(*) FROM coupon_usage cu WHERE cu.coupon_id = c.id) as total_uses, (SELECT COUNT(*) FROM coupon_usage cu WHERE cu.coupon_id = c.id AND cu.customer_id = :user_id) as user_uses FROM coupons c LEFT JOIN coupon_customers cc ON c.id = cc.coupon_id WHERE c.is_active = 1 AND (c.valid_from IS NULL OR c.valid_from <= NOW()) AND (c.valid_till IS NULL OR c.valid_till >= NOW()) AND (NOT EXISTS (SELECT 1 FROM coupon_customers c_check WHERE c_check.coupon_id = c.id) OR cc.customer_id = :user_id) GROUP BY c.id");
    $potentialCouponsStmt->execute(['user_id' => $user_id]); $potentialCoupons = $potentialCouponsStmt->fetchAll(PDO::FETCH_ASSOC);
    $couponIds = array_column($potentialCoupons, 'id'); $couponRestrictions = ['products' => [], 'categories' => []];
    if (!empty($couponIds)) { /* ... your existing coupon restriction logic ... */ }
    foreach ($potentialCoupons as $coupon) { /* ... your existing coupon eligibility logic ... */ }
    
    // --- User, Delivery, and NEW Wallet Balance Fetch ---
    $userQuery = $pdo->prepare("SELECT * FROM users WHERE ID = :user_id"); $userQuery->execute(["user_id" => $user_id]); $userInfo = $userQuery->fetch(PDO::FETCH_ASSOC);
    if (!$userInfo) throw new Exception("Your user information is missing.");

    $trueWalletBalance = 0;
    $walletStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN transaction_type = 'CREDIT' THEN amount ELSE -amount END), 0) as true_balance
         FROM wallet_transactions wt JOIN wallets w ON wt.wallet_id = w.wallet_id
         WHERE w.user_id = ? AND wt.status = 'COMPLETED'"
    );
    $walletStmt->execute([$user_id]);
    $trueWalletBalance = (float)$walletStmt->fetchColumn();

    $initialState = strtolower(trim($userInfo["STATE"])); $initialDeliveryCharge = 180;
    if (in_array($initialState, ["tn", "py"])) $initialDeliveryCharge = 50; elseif (in_array($initialState, ["kl", "ap", "ka"])) $initialDeliveryCharge = 90;
    $baseForFee = $subtotal + $initialDeliveryCharge; $platformFee = round($baseForFee * 0.02); $totalPrice = $subtotal + $initialDeliveryCharge + $platformFee;
} catch (Exception $e) {
    error_log("Checkout Page Error: " . $e->getMessage());
    die("<div style='font-family: sans-serif; text-align: center; padding: 40px;'><h2>An Error Occurred</h2><p>We couldn't load your checkout details. Please try again later or contact support.</p><p><a href='index.php'>Return to Homepage</a></p></div>");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout - Look Kool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        :root { --primary-color: #470B49; --primary-color-rgb: 71, 11, 73; --secondary-color: #ffffff; --light-gray: #f8f9fa; --medium-gray: #e9ecef; --dark-gray: #343a40; --text-color: #212529; --success-color: #198754; --danger-color: #dc3545; --border-radius: 8px; --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); --font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        body { background-color: var(--secondary-color); font-family: var(--font-family); color: var(--text-color); }
        .checkout-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .progress-stepper { display: flex; justify-content: center; align-items: center; margin-bottom: 40px; color: #adb5bd; }
        .progress-stepper .step { display: flex; align-items: center; }
        .progress-stepper .step.active { color: var(--primary-color); font-weight: 600; }
        .progress-stepper .step-icon { width: 24px; height: 24px; border-radius: 50%; border: 2px solid #adb5bd; display: flex; justify-content: center; align-items: center; font-size: 0.8rem; margin-right: 8px; transition: all 0.3s ease; }
        .progress-stepper .step.active .step-icon { border-color: var(--primary-color); background-color: var(--primary-color); color: white; }
        .progress-stepper .connector { flex-grow: 1; height: 2px; background-color: var(--medium-gray); margin: 0 15px; max-width: 50px; }
        .checkout-main { display: grid; grid-template-columns: 1fr 440px; gap: 50px; }
        .form-section { margin-bottom: 40px; }
        .form-section-header { font-size: 1.5rem; font-weight: 600; color: var(--dark-gray); margin-bottom: 25px; }
        .address-option { border: 1px solid var(--medium-gray); border-radius: var(--border-radius); padding: 15px; margin-bottom: 10px; cursor: pointer; transition: border-color 0.2s ease, box-shadow 0.2s ease; }
        .address-option:has(input:checked) { border-color: var(--primary-color); box-shadow: 0 0 0 2px rgba(var(--primary-color-rgb), 0.2); }
        .profile-address-display { padding-left: 30px; font-size: 0.95rem; color: #495057; }
        #new-address-form { display: none; margin-top: 15px; padding-top: 15px; }
        .form-row { display: flex; gap: 20px; }
        .form-group { margin-bottom: 1.25rem; }
        .form-control, .form-select { border: 1px solid #ced4da; border-radius: var(--border-radius) !important; box-shadow: none !important; padding: 0.75rem 1rem; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); }
        .form-check-input:checked { background-color: var(--primary-color); border-color: var(--primary-color); }
        .order-summary { background-color: var(--light-gray); padding: 30px; border-radius: var(--border-radius); border: 1px solid var(--medium-gray); position: sticky; top: 40px; }
        .order-summary h3 { font-size: 1.25rem; font-weight: 600; margin-bottom: 20px; }
        .order-items-list { max-height: 300px; overflow-y: auto; padding-right: 10px; margin-bottom: 20px; }
        .order-item { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; }
        .order-item-image img { width: 65px; height: 65px; object-fit: cover; border-radius: var(--border-radius); }
        .order-item-details { flex-grow: 1; }
        .product-name { font-weight: 600; }
        .product-meta { font-size: 0.85rem; color: #6c757d; }
        .order-item-price { font-weight: 500; }
        .price-breakdown { border-top: 1px solid var(--medium-gray); padding-top: 20px; }
        .price-row { display: flex; justify-content: space-between; margin-bottom: 12px; }
        .discount-row span { color: var(--success-color); font-weight: 600; }
        .total-row { font-size: 1.25rem; font-weight: 700; color: var(--primary-color); margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--medium-gray); }
        .btn-proceed-payment { width: 100%; padding: 15px; font-size: 1.1rem; font-weight: 600; background: var(--primary-color); color: white; border: none; border-radius: var(--border-radius); cursor: pointer; transition: background-color 0.2s ease, transform 0.2s ease; }
        .btn-proceed-payment:hover { background-color: #350836; transform: translateY(-2px); }
        .btn-proceed-payment:disabled { background-color: #ccc; cursor: not-allowed; transform: none; box-shadow: none; }
        .secure-checkout-info { text-align: center; margin-top: 20px; color: #6c757d; font-size: 0.9rem; }
        .secure-checkout-info i { color: var(--success-color); }
        .coupon-feedback { display: none; margin-top: 15px; padding: 1rem; border-radius: var(--border-radius); font-weight: 500; }
        .coupon-feedback.alert-success { background-color: #e8f5e9; color: var(--success-color); display: flex; justify-content: space-between; align-items: center; }
        .coupon-feedback.alert-danger { background-color: #fdeaea; color: var(--danger-color); }
        #remove-coupon-btn { font-size: 0.8rem; text-decoration: underline; cursor: pointer; color: var(--dark-gray); }
        .coupon-list { border-top: 1px solid var(--medium-gray); padding-top: 20px; }
        .coupon-item { background-color: #fdfaff; border: 1px solid var(--medium-gray); border-left: 4px solid var(--primary-color); border-radius: var(--border-radius); padding: 15px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; }
        .coupon-item.unlockable { opacity: 0.7; border-left-color: #6c757d; }
        .coupon-code { font-weight: 700; font-size: 1.1rem; color: var(--primary-color); }
        .coupon-desc { font-size: 0.9rem; color: #495057; margin-bottom: 5px; }
        .unlock-desc { font-size: 0.9rem; color: var(--danger-color); font-weight: 500; }
        
        /* --- NEW STYLES FOR WALLET & FAILED PAYMENT MODAL --- */
        .wallet-section { border-top: 1px solid var(--medium-gray); border-bottom: 1px solid var(--medium-gray); padding: 20px 0; margin: 20px 0; }
        .wallet-toggle { display: flex; align-items: center; justify-content: space-between; width: 100%; }
        .wallet-balance-info { font-size: 0.95rem; }
        .wallet-balance-info strong { color: var(--success-color); font-weight: 600; }
        .form-switch .form-check-input { width: 3.5em; height: 1.75em; cursor: pointer; }
        .form-check-input:checked { background-color: var(--primary-color); border-color: var(--primary-color); }
        .wallet-feedback { font-size: 0.9rem; color: #6c757d; margin-top: 10px; display: none; }
        .price-row.wallet-row span { color: var(--primary-color); font-weight: 600; }
        .payment-failed-modal .modal-header { border-bottom: none; }
        .payment-failed-modal .modal-body { text-align: center; }
        .payment-failed-modal .icon { font-size: 4rem; color: var(--danger-color); }
        .payment-failed-modal .btn-retry { background-color: var(--primary-color); color: white; }
        .payment-failed-modal .btn-retry:hover { background-color: #350836; }

        @media (max-width: 992px) { .checkout-main { grid-template-columns: 1fr; } .order-summary { position: static; margin-top: 40px; } }
        @media (max-width: 576px) { .checkout-container { padding: 0 15px; } .form-row { flex-direction: column; gap: 0; } .progress-stepper { display: none; } }
    </style>
</head>
<body>

<div class="checkout-container">
    <div class="progress-stepper">
        <div class="step active"><div class="step-icon"><i class="bi bi-cart-check"></i></div> Cart</div>
        <div class="connector"></div>
        <div class="step active"><div class="step-icon"><i class="bi bi-person-check"></i></div> Review</div>
        <div class="connector"></div>
        <div class="step active"><div class="step-icon">3</div> Checkout</div>
    </div>
    
    <div class="checkout-main">
        <div class="checkout-form">
            <section class="form-section">
                <h2 class="form-section-header">Shipping Information</h2>
                <div class="address-option"><div class="form-check"><input class="form-check-input" type="radio" name="addressOption" id="useProfileAddress" value="profile" checked><label class="form-check-label w-100" for="useProfileAddress">Use my profile address<div class="profile-address-display"><strong><?= htmlspecialchars($userInfo["NAME"]) ?></strong><br><?= nl2br(htmlspecialchars($userInfo["ADDRESS"])) ?><br><?= htmlspecialchars($userInfo["CITY"]) ?> - <?= htmlspecialchars($userInfo["PINCODE"]) ?>, <?= htmlspecialchars(strtoupper($userInfo["STATE"])) ?><br>Phone: <?= htmlspecialchars($userInfo["PHONE_NUMBER"]) ?></div></label></div></div>
                <div class="address-option"><div class="form-check"><input class="form-check-input" type="radio" name="addressOption" id="useNewAddress" value="new"><label class="form-check-label" for="useNewAddress">Ship to a different address</label></div></div>
                <form id="new-address-form"><div class="form-row"><div class="form-group flex-grow-1"><label for="shipping_name">Full Name</label><input type="text" class="form-control" id="shipping_name" required></div><div class="form-group flex-grow-1"><label for="shipping_phone">Phone Number</label><input type="tel" class="form-control" id="shipping_phone" required></div></div><div class="form-group"><label for="shipping_address">Street Address</label><textarea class="form-control" id="shipping_address" rows="3" required></textarea></div><div class="form-row"><div class="form-group flex-grow-1"><label for="shipping_city">City</label><input type="text" class="form-control" id="shipping_city" required></div><div class="form-group"><label for="shipping_state">State</label><select class="form-select" id="shipping_state" required><option value="" selected disabled>-- Select State --</option><?php foreach ($states as $abbr => $name): ?><option value="<?= htmlspecialchars($abbr) ?>"><?= htmlspecialchars($name) ?></option><?php endforeach; ?></select></div><div class="form-group"><label for="shipping_pincode">Pincode</label><input type="text" class="form-control" id="shipping_pincode" required></div></div></form>
            </section>

            <section class="form-section">
                <h2 class="form-section-header">Discount Code</h2>
                <div id="coupon-entry-area"><form id="couponForm" class="input-group" onsubmit="return false;"><input type="text" class="form-control" id="couponCode" placeholder="Enter coupon code" style="text-transform: uppercase;" aria-label="Coupon Code"><button type="submit" class="btn btn-dark">Apply</button></form></div>
                <div id="coupon-feedback-message" class="coupon-feedback"></div>
                <?php if (!empty($eligibleCoupons) || !empty($unlockableCoupons)): ?>
                <div id="available-coupons-list" class="coupon-list"><h6>Available Offers</h6>
                    <?php foreach ($eligibleCoupons as $coupon): ?><div class="coupon-item"><div class="coupon-info"><div class="coupon-code"><?= htmlspecialchars($coupon['code']) ?></div><div class="coupon-desc"><?= htmlspecialchars($coupon['description'] ?: 'A great offer for you!') ?></div></div><button class="btn btn-outline-primary btn-sm apply-from-list" data-code="<?= htmlspecialchars($coupon['code']) ?>">Apply</button></div><?php endforeach; ?>
                    <?php foreach ($unlockableCoupons as $coupon): ?><div class="coupon-item unlockable"><div class="coupon-info"><div class="coupon-code"><?= htmlspecialchars($coupon['code']) ?></div><div class="unlock-desc">Add ₹<?= number_format($coupon['amount_needed'], 2) ?> more of applicable items to unlock.</div></div><button class="btn btn-secondary btn-sm" disabled>Unlock</button></div><?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="order-summary">
            <h3>Review Your Order</h3>
            <div class="order-items-list">
                <?php foreach ($cartItems as $item): ?><div class="order-item"><div class="order-item-image"><img src="<?= htmlspecialchars($item["image_path"] ?? 'images1/default.jpg') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>"></div><div class="order-item-details"><div class="product-name"><?= htmlspecialchars($item['product_name']) ?></div><div class="product-meta">Color: <?= htmlspecialchars($item['color']) ?> | Size: <?= htmlspecialchars($item['size']) ?> | Qty: <?= htmlspecialchars($item['quantity']) ?></div></div><div class="order-item-price">₹<?= number_format($item['final_price_per_unit'] * $item['quantity'], 2) ?></div></div><?php endforeach; ?>
            </div>

            <?php if ($trueWalletBalance > 0): ?>
            <div class="wallet-section">
                <div class="wallet-toggle form-check form-switch"><label class="form-check-label" for="useWallet">Use Lookkool Wallet</label><input class="form-check-input" type="checkbox" role="switch" id="useWallet"></div>
                <div class="wallet-balance-info mt-2">Available Balance: <strong>₹<?= number_format($trueWalletBalance, 2) ?></strong></div>
                <div id="wallet-feedback-message" class="wallet-feedback"></div>
            </div>
            <?php endif; ?>

            <div class="price-breakdown">
                <div class="price-row"><span>Subtotal</span><span id="summary-subtotal">₹<?= number_format($subtotal, 2) ?></span></div>
                <div class="price-row discount-row" id="summary-discount-row" style="display: none;"><span>Discount</span><span id="summary-discount">- ₹0.00</span></div>
                <div class="price-row wallet-row" id="summary-wallet-row" style="display: none;"><span>Wallet Payment</span><span id="summary-wallet">- ₹0.00</span></div>
                <div class="price-row"><span>Delivery</span><span id="summary-delivery">₹<?= number_format($initialDeliveryCharge, 2) ?></span></div>
                <div class="price-row"><span>Platform Fee</span><span id="summary-platform-fee">₹<?= number_format($platformFee, 2) ?></span></div>
                <div class="price-row total-row"><span>To Pay</span><span id="summary-total">₹<?= number_format($totalPrice, 2) ?></span></div>
            </div>
            <button type="button" class="btn-proceed-payment mt-4" id="razorpayButton">Pay Now</button>
            <div class="secure-checkout-info"><i class="bi bi-shield-lock-fill"></i> Secure Checkout - SSL Encrypted</div>
        </aside>
    </div>
</div>

<div class="modal fade payment-failed-modal" id="paymentFailedModal" tabindex="-1" aria-labelledby="paymentFailedModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="paymentFailedModalLabel">Payment Failed</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><div class="icon"><i class="bi bi-x-circle"></i></div><h4 class="my-3">Your payment could not be processed.</h4><p class="text-muted" id="payment-error-reason">Please check your payment details and try again.</p><button type="button" class="btn btn-primary btn-retry w-100" id="retryPaymentBtn">Retry Payment</button></div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
$(document).ready(function () {
    const jsCartItems = <?= json_encode($cartItems) ?>;
    const checkoutType = "<?= isset($_POST["product_id"]) ? "single" : "cart" ?>";
    const profileAddress = <?= json_encode($userInfo) ?>;
    let appliedCouponCode = null;
    let currentSubtotal = <?= $subtotal ?>;
    let currentDiscountAmount = 0;
    const feedbackDiv = $('#coupon-feedback-message');
    
    const trueWalletBalance = <?= $trueWalletBalance ?>;
    let isWalletApplied = false;
    let walletAmountToUse = 0;
    const paymentFailedModal = new bootstrap.Modal(document.getElementById('paymentFailedModal'));
    const razorpayButton = $('#razorpayButton');

    function updateOrderSummary() {
        let deliveryCharge = 0;
        const addressOption = $('input[name="addressOption"]:checked').val();
        let currentState = (addressOption === 'profile') ? profileAddress.STATE.toLowerCase().trim() : ($('#shipping_state').val() ? $('#shipping_state').val().toLowerCase().trim() : '');
        if (currentState) {
            let charge = 180;
            const lowRateStates = ["tn", "py"], midRateStates = ["kl", "ap", "ka"];
            if (lowRateStates.includes(currentState)) charge = 50; else if (midRateStates.includes(currentState)) charge = 90;
            deliveryCharge = charge;
            $('#summary-delivery').text("₹" + deliveryCharge.toFixed(2));
        } else {
            $('#summary-delivery').text("Select a state");
        }

        const grossTotal = currentSubtotal - currentDiscountAmount + deliveryCharge;
        const platformFee = Math.round(grossTotal * 0.02);
        const grandTotal = grossTotal + platformFee;
        $('#summary-platform-fee').text("₹" + platformFee.toFixed(2));

        walletAmountToUse = 0;
        if (isWalletApplied && trueWalletBalance > 0) {
            const maxWalletPayment = grandTotal - 1;
            walletAmountToUse = Math.min(trueWalletBalance, maxWalletPayment);

            if (walletAmountToUse > 0) {
                $('#summary-wallet').text("- ₹" + walletAmountToUse.toFixed(2));
                $('#summary-wallet-row').fadeIn();
                $('#wallet-feedback-message').text(`₹${walletAmountToUse.toFixed(2)} will be paid from your wallet.`).fadeIn();
            } else {
                walletAmountToUse = 0; // Reset if not enough
                $('#summary-wallet-row').fadeOut();
                $('#wallet-feedback-message').text('Your balance is not high enough to apply to this order.').fadeIn();
            }
        } else {
            $('#summary-wallet-row').fadeOut();
            $('#wallet-feedback-message').fadeOut();
        }

        const finalTotalToPay = grandTotal - walletAmountToUse;
        const displayTotal = Math.max(finalTotalToPay, 0);
        $('#summary-total').text("₹" + displayTotal.toFixed(2));
        
        const payButtonText = (displayTotal > 0) ? `Pay ₹${displayTotal.toFixed(2)} Now` : 'Place Order';
        razorpayButton.text(payButtonText);
    }

    $('#useWallet').on('change', function() {
        isWalletApplied = $(this).is(':checked');
        updateOrderSummary();
    });

    function handleCouponSuccess(response) {
        currentDiscountAmount = parseFloat(response.discountAmount.replace(/,/g, ''));
        appliedCouponCode = response.couponCode;
        $('#summary-discount').text("- ₹" + response.discountAmount);
        $('#summary-discount-row').fadeIn();
        feedbackDiv.removeClass('alert-danger').addClass('alert-success').html(`<div><i class="bi bi-check-circle-fill"></i> Coupon '<strong>${response.couponCode.toUpperCase()}</strong>' applied!</div><div id="remove-coupon-btn">Remove</div>`).fadeIn();
        $('#coupon-entry-area, #available-coupons-list').hide();
        updateOrderSummary();
    }
    
    function handleCouponError(message) {
        feedbackDiv.removeClass('alert-success').addClass('alert-danger').html(`<i class="bi bi-exclamation-circle-fill"></i> ${message || 'Invalid coupon code.'}`).fadeIn();
    }

    $(document).on('click', '#remove-coupon-btn', function() {
        appliedCouponCode = null;
        currentDiscountAmount = 0;
        $('#summary-discount-row').fadeOut();
        feedbackDiv.fadeOut();
        $('#couponCode').val('');
        $('#coupon-entry-area, #available-coupons-list').fadeIn();
        updateOrderSummary();
    });

    $('.apply-from-list').on('click', function() {
        const code = $(this).data('code');
        $('#couponCode').val(code);
        $('#couponForm').trigger('submit');
    });

    $('#couponForm').on('submit', function (e) {
        e.preventDefault();
        feedbackDiv.fadeOut();
        const button = $(this).find('button[type="submit"]');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');

        $.ajax({
            url: 'applyCoupon.php', method: 'POST', data: { couponCode: $('#couponCode').val(), cartItems: JSON.stringify(jsCartItems) }, dataType: 'json',
            success: function (response) { if (response.success) { handleCouponSuccess(response); } else { handleCouponError(response.message); } },
            error: () => handleCouponError('Error connecting to the server.'),
            complete: () => button.prop('disabled', false).text('Apply')
        });
    });

    $('input[name="addressOption"]').on('change', function() {
        $('#new-address-form').slideToggle(this.value === 'new');
        updateOrderSummary();
    });
    $('#shipping_state').on('change', updateOrderSummary);

    razorpayButton.on('click', function (e) {
        e.preventDefault();
        let shippingAddress = {}, isValid = true;
        if ($('input[name="addressOption"]:checked').val() === 'new') {
            $('#new-address-form [required]').each(function() { if (!$(this).val() || $(this).val().trim() === '') { isValid = false; $(this).addClass('is-invalid'); } else { $(this).removeClass('is-invalid'); } });
            if (!isValid) { alert('Please fill in all required fields for the new shipping address.'); return; }
            shippingAddress = { name: $('#shipping_name').val(), phone_number: $('#shipping_phone').val(), address: $('#shipping_address').val(), city: $('#shipping_city').val(), pincode: $('#shipping_pincode').val(), state: $('#shipping_state').val(), country_code: '+91' };
        } else {
            shippingAddress = { name: profileAddress.NAME, phone_number: profileAddress.PHONE_NUMBER, address: profileAddress.ADDRESS, city: profileAddress.CITY, pincode: profileAddress.PINCODE, state: profileAddress.STATE, country_code: profileAddress.COUNTRY_CODE };
        }
        
        razorpayButton.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Initializing...');

        $.ajax({
            url: 'generateOrder.php', type: 'POST', dataType: 'json',
            data: { checkoutType: checkoutType, cartItems: JSON.stringify(jsCartItems), couponCode: appliedCouponCode, shippingAddress: JSON.stringify(shippingAddress), useWallet: isWalletApplied, walletAmount: walletAmountToUse },
            success: (result) => {
                if (result.success && result.order_id) {
                    if (result.amount === 0) {
                        window.location.href = "orderConfirmation.php?order_id=" + result.lk_order_id;
                        return;
                    }
                    var options = {
                        key: result.key_id, amount: result.amount, currency: "INR", name: "Look Kool",
                        description: "Order Payment", image: "images1/NewLogo.png", order_id: result.order_id,
                        handler: (paymentResponse) => {
                            razorpayButton.html('<span class="spinner-border spinner-border-sm"></span> Verifying Payment...');
                            $.ajax({ 
                                url: 'processPayment.php', type: 'POST', dataType: 'json',
                                data: Object.assign({ checkoutType: checkoutType, cartItems: JSON.stringify(jsCartItems), couponCode: appliedCouponCode, shippingAddress: JSON.stringify(shippingAddress), useWallet: isWalletApplied, walletAmount: walletAmountToUse }, paymentResponse),
                                success: (data) => { if (data.success && data.lk_order_id) { window.location.href = "orderConfirmation.php?order_id=" + data.lk_order_id; } else { alert("Payment failed: " + (data.message || 'An unknown error occurred.')); razorpayButton.prop('disabled', false).text('Pay Now'); } },
                                error: (jqXHR) => { let msg = jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : "A critical error occurred."; alert(msg); razorpayButton.prop('disabled', false).text('Pay Now'); }
                            });
                        },
                        prefill: { name: shippingAddress.name, email: "<?= htmlspecialchars($userInfo["EMAIL"], ENT_QUOTES) ?>", contact: shippingAddress.phone_number },
                        theme: { color: "#470B49" }
                    };
                    var rzp1 = new Razorpay(options);
                    rzp1.on('payment.failed', (response) => {
                        $('#payment-error-reason').text(response.error.description || "An unknown error occurred.");
                        paymentFailedModal.show();
                        razorpayButton.prop('disabled', false);
                        updateOrderSummary(); // Recalculate and reset button text
                    });
                    rzp1.open();
                } else { 
                    alert("Error creating order: " + (result.message || 'Could not create order.')); 
                    razorpayButton.prop('disabled', false).text('Pay Now');
                }
            },
            error: (jqXHR) => { let msg = jqXHR.responseJSON && jqXHR.responseJSON.message ? jqXHR.responseJSON.message : "Server error."; alert(msg); razorpayButton.prop('disabled', false).text('Pay Now');}
        });
    });
    
    $('#retryPaymentBtn').on('click', function() {
        paymentFailedModal.hide();
        razorpayButton.trigger('click');
    });

    updateOrderSummary();
});
</script>
</body>
</html>