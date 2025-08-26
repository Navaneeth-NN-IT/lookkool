<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Function to send an email using PHPMailer
function sendMail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com'; // Set the SMTP server to send through
        $mail->SMTPAuth   = true;
        $mail->Username   = 'support@lookkoolladiesworld.com'; // SMTP username
        $mail->Password   = 'Lookkool@123'; // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587; // TCP port to connect to

        //Recipients
        $mail->setFrom('support@lookkoolladiesworld.com', 'Man N Look Kool, Coimbatore');
        $mail->addAddress($to); // Add a recipient

        // Content
        $mail->isHTML(true); // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Retrieve order details from AJAX request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $data = json_decode(file_get_contents("php://input"), true);

    // Check if required fields are present
    if (!isset($data['orderId']) || !isset($data['userEmail']) || !isset($data['orderDetails'])) {
        echo json_encode(["success" => false, "message" => "Missing required fields"]);
        exit;
    }

    // Extract data from request
    $orderId = $data['orderId'];
    $userEmail = $data['userEmail'];
    $orderDetails = $data['orderDetails'];

    // Sanitize and validate the input
    $orderId = filter_var($orderId, FILTER_SANITIZE_STRING);
    $userEmail = filter_var($userEmail, FILTER_VALIDATE_EMAIL);
    $orderDetails = filter_var($orderDetails, FILTER_SANITIZE_STRING);

    // Check if the email is valid
    if (!$userEmail) {
        echo json_encode(["success" => false, "message" => "Invalid email address"]);
        exit;
    }

    // Compose the email
    $subject = "New Order Received: Order ID $orderId";
    $message = "<p>A new order has been received with the following details:</p>";
    $message .= "<p><strong>Order ID:</strong> $orderId</p>";
    $message .= "<p><strong>Order Details:</strong> $orderDetails</p>";

    // Send the email
    if (sendMail($userEmail, $subject, $message)) {
        echo json_encode(["success" => true, "message" => "Email sent successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to send email"]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
}
?>
