<?php
session_start();
require 'connection.php'; // Use require to stop execution if the file is missing
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Function to send an email using PHPMailer (no changes needed here)
function sendMail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'support@lookkoolladiesworld.com';
        $mail->Password   = 'Lookkool@123';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        //Recipients
        $mail->setFrom('support@lookkoolladiesworld.com', 'Look Kool, Coimbatore');
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // For debugging, you might want to log the error: error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// === STEP 1: VALIDATE INCOMING REQUEST ===
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['razorpay_payment_id'])) {
    die("Invalid access.");
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// === STEP 2: RETRIEVE AND SANITIZE ALL DATA ===
$userId = $_SESSION['user_id'];
$productId = filter_input(INPUT_POST, 'productId', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$totalAmount = filter_input(INPUT_POST, 'totalAmount', FILTER_VALIDATE_FLOAT);
$productColor = htmlspecialchars($_POST['color'] ?? '');
$productSize = htmlspecialchars($_POST['size'] ?? '');

$razorpayPaymentId = htmlspecialchars($_POST['razorpay_payment_id']);
$razorpayOrderId = htmlspecialchars($_POST['razorpay_order_id']);
$razorpaySignature = htmlspecialchars($_POST['razorpay_signature']);

// Basic validation for required fields
if (!$userId || !$productId || !$quantity || !$totalAmount || !$productColor || !$productSize) {
    die("Error: Missing critical order information.");
}

// === STEP 3: VERIFY RAZORPAY SIGNATURE ===
$apiKey = 'rzp_live_AOJGIJYW5pn15k';
$apiSecret = 'hndwVB5yxEDJvSKvF20L5RuY';
$generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $apiSecret);

if ($generatedSignature !== $razorpaySignature) {
    die("Invalid payment signature. Transaction aborted.");
}

// === STEP 4: PROCESS THE ORDER IN THE DATABASE (NEW LOGIC) ===
try {
    $pdo->beginTransaction();

    // --- A: Get Product and Variant Details ---
    $stmt_variant = $pdo->prepare("
        SELECT 
            pv.variant_id, 
            pv.stock_count,
            p.product_name,
            p.base_price
        FROM productvariants pv
        JOIN products p ON pv.product_id = p.product_id
        WHERE pv.product_id = :product_id AND pv.color = :color AND pv.size = :size
    ");
    $stmt_variant->execute([
        'product_id' => $productId,
        'color' => $productColor,
        'size' => $productSize
    ]);
    $variantDetails = $stmt_variant->fetch(PDO::FETCH_ASSOC);

    if (!$variantDetails) {
        throw new Exception("The selected product variant does not exist.");
    }
    if ($variantDetails['stock_count'] < $quantity) {
        throw new Exception("Insufficient stock for the selected item.");
    }
    $variantId = $variantDetails['variant_id'];
    $productName = $variantDetails['product_name'];
    $pricePerUnit = $variantDetails['base_price'];

    // --- B: Insert ONE record into the main `orders` table ---
    $stmt_order = $pdo->prepare("
        INSERT INTO orders (user_id, order_date, total_amount, status, payment_status, razorpay_payment_id, razorpay_order_id)
        VALUES (:user_id, NOW(), :total_amount, 'Processing', 'Completed', :razorpay_payment_id, :razorpay_order_id)
    ");
    $stmt_order->execute([
        'user_id' => $userId,
        'total_amount' => $totalAmount,
        'razorpay_payment_id' => $razorpayPaymentId,
        'razorpay_order_id' => $razorpayOrderId
    ]);
    $lk_order_id = $pdo->lastInsertId(); // Get our new internal order ID

    // --- C: Insert the product into the `order_items` table ---
    $stmt_item = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, variant_id, quantity, price_per_unit)
        VALUES (:order_id, :product_id, :variant_id, :quantity, :price_per_unit)
    ");
    $stmt_item->execute([
        'order_id' => $lk_order_id,
        'product_id' => $productId,
        'variant_id' => $variantId,
        'quantity' => $quantity,
        'price_per_unit' => $pricePerUnit
    ]);

    // --- D: Update stock in the correct `productvariants` table ---
    $stmt_stock = $pdo->prepare("UPDATE productvariants SET stock_count = stock_count - :quantity WHERE variant_id = :variant_id");
    $stmt_stock->execute(['quantity' => $quantity, 'variant_id' => $variantId]);
    
    // If all database operations were successful, commit them
    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    die("Failed to process your order due to a database error: " . $e->getMessage());
}

// === STEP 5: SEND CONFIRMATION EMAIL ===
$stmtUser = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$stmtUser->execute([$userId]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

if ($user) {
    $subject = "Order Confirmation - Look Kool Order #LK{$lk_order_id}";
    $message = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <title>Order Confirmation</title>
        <style>
            /* Your email styles remain the same */
        </style>
    </head>
    <body>
        <div class='container'>
            <h2>Thank you for your order!</h2>
            <p>Hi,</p>
            <p>We have received your order. Here are the details:</p>
            <div class='order-details'>
                <h3>Order ID: #LK{$lk_order_id}</h3>
                <p><strong>Razorpay Order ID:</strong> {$razorpayOrderId}</p>
                <p><strong>Product:</strong> {$productName}</p>
                <p><strong>Color:</strong> {$productColor}</p>
                <p><strong>Size:</strong> {$productSize}</p>
                <p><strong>Quantity:</strong> {$quantity}</p>
                <p><strong>Total Amount:</strong> ₹" . number_format($totalAmount, 2) . "</p>
            </div>
            <p>If you have any questions, feel free to contact us at <a href='mailto:support@lookkoolladiesworld.com'>support@lookkoolladiesworld.com</a>.</p>
            <p>Best regards,<br>Look Kool Ladies World, Coimbatore</p>
        </div>
    </body>
    </html>
    ";

    sendMail($user['email'], $subject, $message);
}

// === STEP 6: REDIRECT TO CONFIRMATION PAGE ===
// Redirect to the confirmation page using our internal order ID for better tracking
$_SESSION['order_completed'] = true;
header("Location: order_confirmation.php?order_id=" . $lk_order_id);
exit();
?>