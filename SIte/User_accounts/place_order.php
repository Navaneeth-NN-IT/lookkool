<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('connection.php');
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Function to send an email using PHPMailer
function sendMail($to, $subject, $message) {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'support@lookkoolladiesworld.com';
        $mail->Password   = 'Lookkool@123';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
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
    } catch (PHPMailer\PHPMailer\Exception $e) {
        return false;
    }
}

// Check if the form is submitted and the necessary POST data is present
if (isset($_POST['productId'], $_POST['quantity'], $_POST['totalAmount'], $_POST['razorpay_payment_id'], $_POST['razorpay_order_id'], $_POST['razorpay_signature'], $_POST['color'], $_POST['size'])) {

    // Retrieve user ID from session
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $userId = $_SESSION['user_id'];

    // Retrieve form data from POST
    $productId = $_POST['productId'];
    $quantity = $_POST['quantity'];
    $totalAmount = $_POST['totalAmount'];

    $product_color = $_POST['color'];
    $product_size = $_POST['size'];

    // Retrieve payment data from POST
    $razorpayPaymentId = $_POST['razorpay_payment_id'];
    $razorpayOrderId = $_POST['razorpay_order_id'];
    $razorpaySignature = $_POST['razorpay_signature'];

    // Validate that the product ID and quantity are integers and positive
    if (!is_numeric($productId) || !is_numeric($quantity) || $productId <= 0 || $quantity <= 0) {
        echo "Invalid product or quantity.";
        exit;
    }

    // Verify the payment signature using Razorpay's API
    $apiKey = 'rzp_test_sk8YF416YqOFEu';
    $apiSecret = 'ZYluRE95GtaFLBrNJ59pzZyX';

    // Generate the expected signature
    $generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $apiSecret);

    if ($generatedSignature !== $razorpaySignature) {
        echo "Invalid payment signature.";
        exit;
    }

    // Insert order details into the orders table
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id, quantity, total_amount, payment_method, size, payment_id, order_id, color) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$userId, $productId, $quantity, $totalAmount, 'Razorpay', $product_size, $razorpayPaymentId, $razorpayOrderId, $product_color])) {
        // Fetch the inserted order ID
        $orderId = $pdo->lastInsertId();

        // Fetch product details
        $stmtProduct = $pdo->prepare("SELECT * FROM products WHERE ID = ?");
        $stmtProduct->execute([$productId]);
        $product = $stmtProduct->fetch(PDO::FETCH_ASSOC);

        // Fetch user details
        $stmtUser = $pdo->prepare("SELECT EMAIL FROM users WHERE id = ?");
        $stmtUser->execute([$userId]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

        // Compose the email content
        $subject = "Order Confirmation - Order #$razorpayOrderId";
        $message = "
        <!DOCTYPE html>
        <html lang=\"en\">
        <head>
            <meta charset=\"UTF-8\">
            <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
            <title>Order Confirmation</title>
            <style>
                body {
                    font-family: 'Arial', sans-serif;
                    background-color: #f4f4f4;
                    color: #333;
                    margin: 0;
                    padding: 0;
                }
                .container {
                    max-width: 600px;
                    margin: 50px auto;
                    background-color: #ffffff;
                    padding: 20px;
                    border-radius: 8px;
                    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
                }
                h2 {
                    color: #4CAF50;
                    text-align: center;
                }
                h3 {
                    color: #333;
                }
                p {
                    font-size: 16px;
                    line-height: 1.6;
                }
                .order-details {
                    border-top: 1px solid #ddd;
                    margin-top: 20px;
                    padding-top: 20px;
                }
                .order-details p {
                    margin: 5px 0;
                }
                .footer {
                    margin-top: 30px;
                    text-align: center;
                    font-size: 14px;
                    color: #777;
                }
                .footer p {
                    margin: 5px 0;
                }
                a {
                    color: #4CAF50;
                    text-decoration: none;
                }
            </style>
        </head>
        <body>
            <div class=\"container\">
                <h2>Thank you for your order!</h2>
                <p>Hi,</p>
                <p>We have received your order. Here are the details:</p>
                <div class=\"order-details\">
                    <h3>Order ID: #$razorpayOrderId</h3>
                    <h3>Payment ID: #$razorpayPaymentId</h3>
                    <p><strong>Product:</strong> {$product['PRODUCT_NAME']}</p>
                    <p><strong>Quantity:</strong> $quantity</p>
                    <p><strong>Total Amount:</strong> &#x20B9;" . number_format($totalAmount, 2) . "</p>
                    
                    <p><strong>Color:</strong> $product_color</p>
                </div>
                <p>If you have any questions, feel free to contact us at <a href=\"mailto:support@mannmachine.com\">support@mannmachine.com</a>.</p>
                <p>Best regards,</p>
                <p>MAN N MACHINE, Coimbatore</p>
                <div class=\"footer\">
                    <p>&copy; " . date('Y') . " MAN N MACHINE. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";

        // Send the email
        if (sendMail($user['EMAIL'], $subject, $message)) {
            $_SESSION['order_completed'] = true;
            // Redirect to order confirmation page
            header("Location: order_confirmation.php");
        } else {
            echo "Failed to send order confirmation email.";
        }
    } else {
        echo "Failed to insert order details.";
    }
    exit;
} else {
    // Debugging: Display which required data is missing
    echo "Failed to place order. Missing required data. <br>";
    echo "Debugging: Missing Form Data <br>";
    if (!isset($_POST['productId'])) {
        echo "Product ID is missing <br>";
    }
    if (!isset($_POST['quantity'])) {
        echo "Quantity is missing <br>";
    }
    if (!isset($_POST['totalAmount'])) {
        echo "Total Amount is missing <br>";
    }
    if (!isset($_POST['carModel'])) {
        echo "Car Model is missing <br>";
    }
    if (!isset($_POST['color'])) {
        echo "Color is missing <br>";
    }
    echo "Debugging: Missing Session Data <br>";
    if (!isset($_POST['razorpay_payment_id'])) {
        echo "Razorpay Payment ID is missing <br>";
    }
    if (!isset($_POST['razorpay_order_id'])) {
        echo "Razorpay Order ID is missing <br>";
    }
    if (!isset($_POST['razorpay_signature'])) {
        echo "Razorpay Signature is missing <br>";
    }
    exit;
}
?>
