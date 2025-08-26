<?php
session_start();
require 'connection.php';
require 'config.php';
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Securely check for logged-in user and a valid order_id from the URL
if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$order_id) {
    header('Location: index.php'); // Redirect if order_id is invalid
    exit;
}

/**
 * Builds the professional HTML email body, now including wallet details.
 */
function buildEmailBody($order, $orderItems) {
    // This function is updated to be cleaner and include wallet info.
    $subtotal = (float)$order['subtotal'];
    $discount = (float)$order['discount_amount'];
    $walletPayment = (float)$order['wallet_amount_used'];
    $delivery = (float)$order['delivery_charge'];
    $platformFee = (float)$order['platform_fee'];
    $razorpayPaid = (float)$order['total_amount'] - $walletPayment;

    $emailBody = "<!DOCTYPE html><html><body style='font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f4f4f4;'>";
    $emailBody .= "<table width='100%' border='0' cellpadding='0' cellspacing='0'><tr><td>";
    $emailBody .= "<table align='center' border='0' cellpadding='0' cellspacing='0' width='600' style='background-color: #ffffff; margin: 20px auto; border-collapse: collapse; box-shadow: 0 0 10px rgba(0,0,0,0.1);'>";
    $emailBody .= "<tr><td align='center' style='background-color: #470B49; padding: 20px;'><img src='https://lookkoolladiesworld.com/images1/NewLogo.png' alt='Look Kool Logo' width='150'></td></tr>";
    $emailBody .= "<tr><td style='padding: 20px 30px;'><h1 style='color: #333; font-size: 24px;'>Thank You For Your Order!</h1>";
    $emailBody .= "<p style='color: #555; font-size: 16px; line-height: 1.5;'>Hello " . htmlspecialchars($order['shipping_name']) . ",<br>Your order #LK" . htmlspecialchars($order['order_id']) . " has been placed successfully. We'll notify you again once it has shipped.</p><hr style='border: 0; border-top: 1px solid #eee;'>";
    $emailBody .= "<h2 style='font-size: 20px; color: #333;'>Order Summary</h2><table width='100%' border='0' cellpadding='0' cellspacing='0'>";
    foreach ($orderItems as $item) {
        $emailBody .= "<tr><td style='padding: 10px 0; border-bottom: 1px solid #eee;'><table width='100%'><tr>";
        $emailBody .= "<td width='70'><img src='https://lookkoolladiesworld.com/" . htmlspecialchars($item['image_path'] ?? 'images1/default.jpg') . "' alt='' width='60' style='border-radius: 4px;'></td>";
        $emailBody .= "<td>" . htmlspecialchars($item['product_name']) . "<br><small style='color: #777;'>Qty: " . htmlspecialchars($item['quantity']) . "</small></td>";
        $emailBody .= "<td align='right' style='font-weight: bold;'>₹" . number_format($item['price_per_unit'] * $item['quantity'], 2) . "</td>";
        $emailBody .= "</tr></table></td></tr>";
    }
    $emailBody .= "</table>";
    $emailBody .= "<table width='100%' border='0' cellpadding='0' cellspacing='0' style='margin-top: 20px;'>";
    $emailBody .= "<tr><td style='padding: 5px;'>Subtotal</td><td align='right'>₹" . number_format($subtotal, 2) . "</td></tr>";
    if ($discount > 0) { $emailBody .= "<tr><td style='padding: 5px; color: #28a745;'>Discount (" . htmlspecialchars($order['coupon_used']) . ")</td><td align='right' style='color: #28a745;'>-₹" . number_format($discount, 2) . "</td></tr>"; }
    $emailBody .= "<tr><td style='padding: 5px;'>Delivery</td><td align='right'>₹" . number_format($delivery, 2) . "</td></tr>";
    $emailBody .= "<tr><td style='padding: 5px;'>Platform Fee</td><td align='right'>₹" . number_format($platformFee, 2) . "</td></tr>";
    $emailBody .= "<tr style='font-weight: bold; border-top: 2px solid #ddd;'><td style='padding: 10px 5px;'>Order Total</td><td align='right'>₹" . number_format($order['total_amount'], 2) . "</td></tr>";
    // --- NEW: Payment Breakdown ---
    if ($walletPayment > 0) {
        $emailBody .= "<tr style='font-size: 14px;'><td style='padding: 5px 5px 0;'>&nbsp;&nbsp;&nbsp;├ Paid by Wallet</td><td align='right' style='color: #470B49;'>-₹" . number_format($walletPayment, 2) . "</td></tr>";
        $emailBody .= "<tr style='font-size: 14px; font-weight: bold;'><td style='padding: 0 5px 5px;'>&nbsp;&nbsp;&nbsp;└ Amount Paid Online</td><td align='right'>₹" . number_format($razorpayPaid, 2) . "</td></tr>";
    }
    $emailBody .= "</table><hr style='border: 0; border-top: 1px solid #eee;'>";
    $emailBody .= "<h2 style='font-size: 20px; color: #333;'>Shipping To:</h2><p style='color: #555; line-height: 1.5; margin: 0;'>" . htmlspecialchars($order['shipping_name']) . "<br>" . nl2br(htmlspecialchars($order['shipping_address'])) . "<br>" . htmlspecialchars($order['shipping_city']) . ", " . htmlspecialchars(strtoupper($order['shipping_state'])) . " - " . htmlspecialchars($order['shipping_pincode']) . "</p></td></tr>";
    $emailBody .= "<tr><td align='center' style='padding: 20px; font-size: 12px; color: #999; background-color: #f4f4f4;'>&copy; " . date('Y') . " Look Kool. All rights reserved.</td></tr>";
    $emailBody .= "</table></td></tr></table></body></html>";
    return $emailBody;
}

/**
 * Sends the confirmation email with the crucial bug fix.
 */
function sendConfirmationEmail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        // --- THE BUG FIX ---
        // Use STARTTLS encryption, which is standard for port 587.
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the detailed error for debugging purposes.
        error_log("PHPMailer Error on Order Confirmation: " . $mail->ErrorInfo);
        return false;
    }
}

try {
    // Fetch all necessary data in one go.
    $orderQuery = $pdo->prepare("SELECT * FROM orders WHERE order_id = :order_id AND user_id = :user_id");
    $orderQuery->execute([':order_id' => $order_id, ':user_id' => $user_id]);
    $order = $orderQuery->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new Exception("Your order could not be found or does not belong to you.");
    }

    $itemsQuery = $pdo->prepare("SELECT oi.quantity, oi.price_per_unit, p.product_name, pv.color, pv.size, (SELECT pi.image_path FROM productimages pi JOIN productvariants pv_img ON pi.variant_id = pv_img.variant_id WHERE pv_img.product_id = oi.product_id AND pv_img.color = pv.color ORDER BY pi.image_id ASC LIMIT 1) as image_path FROM order_items oi JOIN products p ON oi.product_id = p.product_id JOIN productvariants pv ON oi.variant_id = pv.variant_id WHERE oi.order_id = :order_id");
    $itemsQuery->execute([':order_id' => $order_id]);
    $orderItems = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);

    $userQuery = $pdo->prepare("SELECT email FROM users WHERE ID = :user_id");
    $userQuery->execute([':user_id' => $user_id]);
    $userEmail = $userQuery->fetchColumn();

    if ($userEmail) {
        $subject = "Your Look Kool Order is Confirmed! (Order #LK{$order['order_id']})";
        $email_body = buildEmailBody($order, $orderItems);
        sendConfirmationEmail($userEmail, $subject, $email_body);
    }

} catch (Exception $e) {
    echo "<div style='text-align:center; padding: 40px; font-family: sans-serif;'><h2>An Error Occurred</h2><p>" . htmlspecialchars($e->getMessage()) . "</p><p><a href='index.php'>Return to Homepage</a></p></div>";
    exit;
}

include 'header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed - Look Kool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        :root { --primary-color: #470B49; --success-color: #198754; --light-gray: #f8f9fa; --medium-gray: #e9ecef; --text-color: #212529; --border-radius: 8px; --font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        body { background-color: #fff; font-family: var(--font-family); }
        .confirmation-container { max-width: 1100px; margin: 40px auto; padding: 20px; }
        .confirmation-header { text-align: center; margin-bottom: 40px; }
        .confirmation-header .icon { width: 70px; height: 70px; background-color: var(--success-color); color: white; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2.5rem; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(25, 135, 84, 0.4); }
        .confirmation-header h1 { font-weight: 700; color: var(--text-color); }
        .confirmation-header p { font-size: 1.1rem; color: #6c757d; max-width: 600px; margin: 10px auto 0; }
        .order-id-badge { background-color: var(--medium-gray); color: var(--primary-color); font-weight: 600; padding: 5px 12px; border-radius: 20px; }
        .confirmation-grid { display: grid; grid-template-columns: 1fr 380px; gap: 40px; }
        .card-custom { background-color: #fff; border: 1px solid var(--medium-gray); border-radius: var(--border-radius); box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .card-custom .card-header { background-color: var(--light-gray); border-bottom: 1px solid var(--medium-gray); font-weight: 600; font-size: 1.1rem; padding: 1rem 1.25rem; }
        .card-custom .card-body { padding: 1.25rem; }
        .order-item { display: flex; align-items: center; gap: 15px; padding: 15px 0; border-bottom: 1px solid var(--medium-gray); }
        .order-item:first-child { padding-top: 0; } .order-item:last-child { border-bottom: none; padding-bottom: 0; }
        .order-item-image { width: 70px; height: 70px; object-fit: cover; border-radius: var(--border-radius); }
        .order-item-details { flex-grow: 1; } .order-item-name { font-weight: 600; }
        .order-item-meta { font-size: 0.85rem; color: #6c757d; } .order-item-price { font-weight: 500; font-size: 0.95rem; }
        .price-breakdown .price-row { display: flex; justify-content: space-between; margin-bottom: 12px; }
        .price-breakdown .price-row.discount span { color: var(--success-color); }
        .price-breakdown .total-row { font-size: 1.2rem; font-weight: 700; border-top: 2px solid var(--medium-gray); padding-top: 12px; margin-top: 5px; }
        .price-breakdown .wallet-row span { color: var(--primary-color); } /* Style for wallet payment text */
        .what-next-step { display: flex; align-items: center; gap: 15px; margin-bottom: 1rem; }
        .what-next-step .icon { color: var(--primary-color); font-size: 1.5rem; }
        .action-buttons { text-align: center; margin-top: 40px; display: flex; justify-content: center; gap: 15px; }
        .btn-custom { padding: 10px 25px; font-weight: 600; border-radius: var(--border-radius); text-decoration: none; transition: all 0.2s ease-in-out; border: 2px solid var(--primary-color); display: inline-block; }
        .btn-custom-primary { background-color: var(--primary-color); color: white; }
        .btn-custom-primary:hover { background-color: #350836; border-color: #350836; color: white; transform: translateY(-2px); }
        .btn-custom-secondary { background-color: transparent; color: var(--primary-color); }
        .btn-custom-secondary:hover { background-color: var(--primary-color); color: white; transform: translateY(-2px); }
        @media (max-width: 992px) { .confirmation-grid { grid-template-columns: 1fr; } }
        @media (max-width: 576px) { .confirmation-header h1 { font-size: 1.8rem; } .confirmation-header p { font-size: 1rem; } .action-buttons { flex-direction: column; } }
    </style>
</head>
<body>

<div class="confirmation-container">
    <div class="confirmation-header">
        <div class="icon"><i class="bi bi-check-lg"></i></div>
        <h1>Thank you for your order!</h1>
        <p>
            Hello <strong><?= htmlspecialchars($order['shipping_name']) ?></strong>, your order <span class="order-id-badge">#LK<?= htmlspecialchars($order['order_id']) ?></span> has been placed successfully. A confirmation email is on its way.
        </p>
    </div>

    <div class="confirmation-grid">
        <!-- Left Column: Main Order Details -->
        <div class="order-details-column">
            <div class="card-custom">
                <div class="card-header">Items Ordered</div>
                <div class="card-body">
                    <?php foreach ($orderItems as $item): ?>
                    <div class="order-item">
                        <img src="<?= htmlspecialchars($item['image_path'] ?? 'images1/default.jpg') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="order-item-image">
                        <div class="order-item-details">
                            <div class="order-item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                            <small class="order-item-meta">Qty: <?= htmlspecialchars($item['quantity']) ?> | Size: <?= htmlspecialchars($item['size']) ?> | Color: <?= htmlspecialchars($item['color']) ?></small>
                        </div>
                        <div class="order-item-price">₹<?= number_format($item['price_per_unit'] * $item['quantity'], 2) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Summary, Address & What's Next -->
        <div class="summary-column">
            <div class="card-custom">
                <div class="card-header">Payment Summary</div>
                <div class="card-body price-breakdown">
                    <div class="price-row"><span>Subtotal</span><span>₹<?= number_format($order['subtotal'], 2) ?></span></div>
                    <?php if ($order['discount_amount'] > 0): ?>
                    <div class="price-row discount"><span>Discount (<?= htmlspecialchars($order['coupon_used']) ?>)</span><span>-₹<?= number_format($order['discount_amount'], 2) ?></span></div>
                    <?php endif; ?>
                    <div class="price-row"><span>Delivery</span><span>₹<?= number_format($order['delivery_charge'], 2) ?></span></div>
                    <div class="price-row"><span>Platform Fee</span><span>₹<?= number_format($order['platform_fee'], 2) ?></span></div>
                    <div class="price-row total-row"><span>Order Total</span><span>₹<?= number_format($order['total_amount'], 2) ?></span></div>
                    
                    <!-- NEW: Display Wallet Payment if it was used -->
                    <?php if ($order['wallet_amount_used'] > 0): 
                        $razorpayPaid = (float)$order['total_amount'] - (float)$order['wallet_amount_used'];
                    ?>
                        <div class="price-row wallet-row mt-2"><span>Paid by Wallet</span><span>-₹<?= number_format($order['wallet_amount_used'], 2) ?></span></div>
                        <div class="price-row" style="font-weight: bold;"><span>Amount Paid Online</span><span>₹<?= number_format($razorpayPaid, 2) ?></span></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-custom">
                <div class="card-header">Shipping Address</div>
                <div class="card-body">
                    <p class="mb-1"><strong><?= htmlspecialchars($order['shipping_name']) ?></strong></p>
                    <p class="mb-1 text-muted"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
                    <p class="mb-0 text-muted"><?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars(strtoupper($order['shipping_state'])) ?> - <?= htmlspecialchars($order['shipping_pincode']) ?></p>
                    <p class="mb-0 text-muted">Phone: <?= htmlspecialchars($order['shipping_phone_number']) ?></p>
                </div>
            </div>
            
            <div class="card-custom">
                <div class="card-header">What's Next?</div>
                <div class="card-body">
                    <div class="what-next-step"><div class="icon"><i class="bi bi-box-seam"></i></div><div><strong>Order Processed</strong><br><small class="text-muted">We're preparing your items for shipment.</small></div></div>
                    <div class="what-next-step"><div class="icon"><i class="bi bi-truck"></i></div><div><strong>Order Shipped</strong><br><small class="text-muted">You'll receive a notification and tracking info.</small></div></div>
                    <div class="what-next-step"><div class="icon"><i class="bi bi-house-check"></i></div><div><strong>Delivered</strong><br><small class="text-muted">Your order arrives at your doorstep!</small></div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="action-buttons">
        <a href="profile.php" class="btn-custom btn-custom-secondary">View My Orders</a>
        <a href="index.php" class="btn-custom btn-custom-primary">Continue Shopping</a>
    </div>
</div>

</body>
</html>