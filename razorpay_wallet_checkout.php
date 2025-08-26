<?php
session_start();
require "connection.php";
require "config.php"; // Required for user email settings later, good practice to include

// --- SECURITY: Crucial login check at the very top ---
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please login to add money to your wallet.'); window.location.href = 'login.php';</script>";
    exit();
}

// --- VALIDATE INCOMING AMOUNT ---
$top_up_amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
if (!$top_up_amount || $top_up_amount < 100) { // Enforce a minimum top-up of ₹100
    echo "<script>alert('Please enter a valid amount to add (minimum ₹100).'); window.location.href = 'wallet.php';</script>";
    exit();
}

include 'header.php';
$user_id = $_SESSION['user_id'];

try {
    // Fetch user info for pre-fill and display
    $userQuery = $pdo->prepare("SELECT NAME, EMAIL, PHONE_NUMBER FROM users WHERE ID = :user_id");
    $userQuery->execute(["user_id" => $user_id]);
    $userInfo = $userQuery->fetch(PDO::FETCH_ASSOC);
    if (!$userInfo) {
        throw new Exception("Your user information could not be found.");
    }

    // Calculate a standard 2% processing fee
    $processing_fee = round($top_up_amount * 0.02);
    $total_payable = $top_up_amount + $processing_fee;

} catch (Exception $e) {
    error_log("Wallet Checkout Page Error: " . $e->getMessage());
    die("<div style='font-family: sans-serif; text-align: center; padding: 40px;'><h2>An Error Occurred</h2><p>We couldn't prepare your transaction. Please try again later.</p><p><a href='wallet.php'>Return to Wallet</a></p></div>");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Wallet Top-Up - Look Kool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Using your standard checkout CSS for a consistent look and feel -->
    <style>
        :root { --primary-color: #470B49; --secondary-color: #ffffff; --light-gray: #f8f9fa; --medium-gray: #e9ecef; --dark-gray: #343a40; --text-color: #212529; --success-color: #198754; --border-radius: 8px; --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); --font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        body { background-color: var(--secondary-color); font-family: var(--font-family); color: var(--text-color); }
        .checkout-container { max-width: 800px; margin: 40px auto; padding: 0 20px; }
        .progress-stepper { display: flex; justify-content: center; align-items: center; margin-bottom: 40px; color: #adb5bd; }
        .progress-stepper .step { display: flex; align-items: center; }
        .progress-stepper .step.active { color: var(--primary-color); font-weight: 600; }
        .progress-stepper .step-icon { width: 24px; height: 24px; border-radius: 50%; border: 2px solid #adb5bd; display: flex; justify-content: center; align-items: center; font-size: 0.8rem; margin-right: 8px; }
        .progress-stepper .step.active .step-icon { border-color: var(--primary-color); background-color: var(--primary-color); color: white; }
        .progress-stepper .connector { flex-grow: 1; height: 2px; background-color: var(--medium-gray); margin: 0 15px; max-width: 50px; }
        .order-summary { background-color: var(--light-gray); padding: 30px; border-radius: var(--border-radius); border: 1px solid var(--medium-gray); }
        .order-summary h3 { font-size: 1.25rem; font-weight: 600; margin-bottom: 20px; }
        .price-breakdown .price-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 1.05rem; }
        .price-breakdown .total-row { font-size: 1.5rem; font-weight: 700; color: var(--primary-color); margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--medium-gray); }
        .btn-proceed-payment { width: 100%; padding: 15px; font-size: 1.1rem; font-weight: 600; background: var(--primary-color); color: white; border: none; border-radius: var(--border-radius); cursor: pointer; transition: background-color 0.2s ease, transform 0.2s ease; }
        .btn-proceed-payment:disabled { background-color: #ccc; cursor: not-allowed; transform: none; }
        .secure-checkout-info { text-align: center; margin-top: 20px; color: #6c757d; font-size: 0.9rem; }
        .confirmation-details p { margin-bottom: 15px; font-size: 1.1rem; color: var(--dark-gray); }
        @media (max-width: 576px) { .progress-stepper { display: none; } }
    </style>
</head>
<body>

<div class="checkout-container">
    <div class="progress-stepper">
        <div class="step active"><div class="step-icon"><i class="bi bi-wallet2"></i></div> Select Amount</div>
        <div class="step active"><div class="step-icon"><i class="bi bi-check2-circle"></i></div> Confirm</div>
        <div class="step"><div class="step-icon"><i class="bi bi-credit-card"></i></div> Payment</div>
    </div>
    
    <div class="order-summary">
        <h3>Confirm Your Wallet Top-Up</h3>
        <div class="confirmation-details mb-4">
            <p>You are adding Lookkool Cash to the wallet associated with:<br><strong><?= htmlspecialchars($userInfo["EMAIL"]) ?></strong></p>
        </div>
        <div class="price-breakdown">
            <div class="price-row"><span>Amount to Add</span><span>₹<?= number_format($top_up_amount, 2) ?></span></div>
            <div class="price-row"><span>Processing Fee (2%)</span><span>₹<?= number_format($processing_fee, 2) ?></span></div>
            <div class="price-row total-row"><span>Total Payable</span><span>₹<?= number_format($total_payable, 2) ?></span></div>
        </div>
        <button type="button" class="btn-proceed-payment mt-4" id="razorpayButton">Proceed to Payment</button>
        <div class="secure-checkout-info"><i class="bi bi-shield-lock-fill"></i> Secure Payment Gateway</div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
$(document).ready(function () {
    $('#razorpayButton').on('click', function (e) {
        e.preventDefault();
        const button = $(this);
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Initializing...');

        $.ajax({
            url: 'generate_wallet_order.php',
            type: 'POST',
            dataType: 'json',
            data: { total_amount: <?= $total_payable ?> },
            success: function(result) {
                if (result.success && result.order_id) {
                    var options = {
                        key: result.key_id,
                        amount: result.amount,
                        currency: "INR",
                        name: "Look Kool",
                        description: "Wallet Top-Up",
                        image: "images1/NewLogo.png",
                        order_id: result.order_id,
                        handler: function (paymentResponse) {
                            button.html('<span class="spinner-border spinner-border-sm"></span> Verifying...');
                            $.ajax({
                                url: 'process_wallet_payment.php',
                                type: 'POST',
                                dataType: 'json',
                                data: {
                                    top_up_amount: <?= $top_up_amount ?>,
                                    razorpay_payment_id: paymentResponse.razorpay_payment_id,
                                    razorpay_order_id: paymentResponse.razorpay_order_id,
                                    razorpay_signature: paymentResponse.razorpay_signature
                                },
                                success: function(data) {
                                    if (data.success) {
                                        window.location.href = `wallet_confirmation.php?amount=<?= $top_up_amount ?>&payment_id=${paymentResponse.razorpay_payment_id}`;
                                    } else {
                                        alert("Payment verification failed: " + (data.message || 'Unknown error.'));
                                        button.prop('disabled', false).text('Proceed to Payment');
                                    }
                                },
                                error: function() {
                                    alert("A critical server error occurred while confirming your payment.");
                                    button.prop('disabled', false).text('Proceed to Payment');
                                }
                            });
                        },
                        prefill: {
                            name: "<?= htmlspecialchars($userInfo['NAME'], ENT_QUOTES) ?>",
                            email: "<?= htmlspecialchars($userInfo['EMAIL'], ENT_QUOTES) ?>",
                            contact: "<?= htmlspecialchars($userInfo['PHONE_NUMBER'], ENT_QUOTES) ?>"
                        },
                        theme: { color: "#470B49" }
                    };
                    var rzp = new Razorpay(options);
                    rzp.on('payment.failed', function (response) {
                        alert("Payment Failed: " + response.error.description);
                        button.prop('disabled', false).text('Proceed to Payment');
                    });
                    rzp.open();
                } else {
                    alert("Error: " + (result.message || 'Could not connect to payment gateway.'));
                    button.prop('disabled', false).text('Proceed to Payment');
                }
            },
            error: function () {
                alert("A server connection error occurred. Please try again.");
                button.prop('disabled', false).text('Proceed to Payment');
            }
        });
    });
});
</script>
</body>
</html>