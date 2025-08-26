<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'connection.php';
header('Content-Type: application/json'); // Set header for JSON response

// The sendMail function remains the same and is correct.
function sendMail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'support@lookkoolladiesworld.com';
        $mail->Password   = 'Lookkool@123';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->setFrom('support@lookkoolladiesworld.com', 'Look Kool, Coimbatore');
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail Error: " . $mail->ErrorInfo);
        return false;
    }
}

// === MAIN LOGIC ===
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

// FIX #1: Read from $_POST, not a JSON stream.
// Use filter_input for better security and validation.
$order_id   = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$new_status = filter_input(INPUT_POST, 'new_status', FILTER_SANITIZE_SPECIAL_CHARS);
$user_email = filter_input(INPUT_POST, 'user_email', FILTER_VALIDATE_EMAIL);

// Validate the filtered input
if (!$order_id || !$new_status || !$user_email) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid or missing input data"]);
    exit;
}

try {
    // FIX #2: Update the 'orders' table using the internal 'order_id'.
    $query = "UPDATE orders SET status = :status WHERE order_id = :order_id";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':status' => $new_status,
        ':order_id' => $order_id
    ]);

    // Check if the update was successful
    if ($stmt->rowCount() > 0) {
        
        // FIX #3: Use the user-friendly internal order ID in the email.
        $subject = "Your Look Kool Order Status is Updated: #LK" . $order_id;
        $message = "
        <div style='font-family: Arial, sans-serif; color: #333; background-color: #f9f9f9; padding: 20px;'>
            <table style='width: 100%; max-width: 600px; margin: auto; border-collapse: collapse; background-color: #ffffff;'>
                <tr style='background-color: #470b49; color: #ffffff; text-align: center;'>
                    <td style='padding: 20px;'>
                        <h1 style='margin: 0; font-size: 24px;'>Order Status Update</h1>
                    </td>
                </tr>
                <tr>
                    <td style='padding: 20px;'>
                        <p style='font-size: 16px; margin: 0;'>Dear Customer,</p>
                        <p style='font-size: 16px; margin: 20px 0;'>
                            Your order status has been updated.
                        </p>
                        <p style='font-size: 16px; margin: 10px 0;'>
                            <strong>Order ID:</strong> #LK{$order_id}<br>
                            <strong>New Status:</strong> {$new_status}
                        </p>
                        <p style='font-size: 16px; margin: 20px 0;'>Thank you for shopping with us!</p>
                    </td>
                </tr>
                <tr style='background-color: #470b49; color: #ffffff; text-align: center;'>
                    <td style='padding: 15px; font-size: 14px;'>
                        Regards,<br>
                        <strong>Look Kool, Coimbatore</strong>
                    </td>
                </tr>
            </table>
        </div>";

        // Attempt to send the email
        if (sendMail($user_email, $subject, $message)) {
            echo json_encode(["success" => true, "message" => "Order status updated and email sent."]);
        } else {
            // The DB update succeeded, but email failed. Still a partial success.
            echo json_encode(["success" => true, "message" => "Order status updated, but failed to send notification email."]);
        }
    } else {
        // This can happen if the status was already set to the new value.
        echo json_encode(["success" => false, "message" => "No order found with that ID or status is already updated."]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
?>