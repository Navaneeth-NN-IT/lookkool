<?php
// This is your new, reusable email service.

require_once 'config.php'; 
require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * A centralized function to send any email from your application.
 * It uses the credentials defined in config.php.
 *
 * @param string $to The recipient's email address.
 * @param string $subject The email subject.
 * @param string $body The HTML content of the email.
 * @return bool True on success, false on failure.
 */
function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Use STARTTLS for port 587
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the error for debugging, but don't halt the application.
        error_log("PHPMailer Email Error: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Builds the professional HTML email body for the SENDER of a transfer.
 */
function buildSenderEmailBody($senderName, $recipientName, $amount, $senderNewBalance, $transferId) {
    $body = "<div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;'>";
    $body .= "<div style='background-color: #470B49; color: white; padding: 20px; text-align: center;'><img src='https://lookkoolladiesworld.com/images1/NewLogo.png' alt='Look Kool Logo' width='150'></div>";
    $body .= "<div style='padding: 20px 30px; line-height: 1.6; color: #333;'>";
    $body .= "<h2 style='color: #470B49;'>Transfer Confirmation</h2>";
    $body .= "<p>Hello " . htmlspecialchars($senderName) . ",</p>";
    $body .= "<p>This is a confirmation that you have successfully sent money from your Lookkool Wallet.</p>";
    $body .= "<div style='background-color: #f9f9f9; padding: 15px; border-radius: 5px;'>";
    $body .= "<p style='margin: 5px 0;'><strong>Amount Sent:</strong> <span style='color: #E53E3E; font-weight: bold;'>₹" . number_format($amount, 2) . "</span></p>";
    $body .= "<p style='margin: 5px 0;'><strong>Sent To:</strong> " . htmlspecialchars($recipientName) . "</p>";
    $body .= "<p style='margin: 5px 0;'><strong>Transaction ID:</strong> TR-" . htmlspecialchars($transferId) . "</p>";
    $body .= "</div>";
    $body .= "<p style='margin-top: 20px;'>Your new wallet balance is now <strong>₹" . number_format($senderNewBalance, 2) . "</strong>.</p>";
    $body .= "<p>If you did not authorize this transaction, please contact our support team immediately.</p>";
    $body .= "</div>";
    $body .= "<div style='background-color: #f4f4f4; color: #888; padding: 15px; text-align: center; font-size: 12px;'>&copy; " . date('Y') . " Look Kool. All Rights Reserved.</div>";
    $body .= "</div>";
    return $body;
}

/**
 * Builds the professional HTML email body for the RECEIVER of a transfer.
 */
function buildReceiverEmailBody($senderName, $recipientName, $amount, $recipientNewBalance, $transferId) {
    $body = "<div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;'>";
    $body .= "<div style='background-color: #470B49; color: white; padding: 20px; text-align: center;'><img src='https://lookkoolladiesworld.com/images1/NewLogo.png' alt='Look Kool Logo' width='150'></div>";
    $body .= "<div style='padding: 20px 30px; line-height: 1.6; color: #333;'>";
    $body .= "<h2 style='color: #470B49;'>You've Received Money!</h2>";
    $body .= "<p>Hello " . htmlspecialchars($recipientName) . ",</p>";
    $body .= "<p>Great news! You have received a payment in your Lookkool Wallet.</p>";
    $body .= "<div style='background-color: #f9f9f9; padding: 15px; border-radius: 5px;'>";
    $body .= "<p style='margin: 5px 0;'><strong>Amount Received:</strong> <span style='color: #38A169; font-weight: bold;'>₹" . number_format($amount, 2) . "</span></p>";
    $body .= "<p style='margin: 5px 0;'><strong>Received From:</strong> " . htmlspecialchars($senderName) . "</p>";
    $body .= "<p style='margin: 5px 0;'><strong>Transaction ID:</strong> TR-" . htmlspecialchars($transferId) . "</p>";
    $body .= "</div>";
    $body .= "<p style='margin-top: 20px;'>Your new wallet balance is now <strong>₹" . number_format($recipientNewBalance, 2) . "</strong>.</p>";
    $body .= "<p>You can use this balance to shop for your favorite products on our site.</p>";
    $body .= "</div>";
    $body .= "<div style='background-color: #f4f4f4; color: #888; padding: 15px; text-align: center; font-size: 12px;'>&copy; " . date('Y') . " Look Kool. All Rights Reserved.</div>";
    $body .= "</div>";
    return $body;
}
?>