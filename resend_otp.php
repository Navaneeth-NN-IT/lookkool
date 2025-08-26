<?php
session_start();

// Include PHPMailer library
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

header('Content-Type: application/json'); // Ensure the response is JSON

try {
    // Check if session contains a valid email
    if (isset($_SESSION['email'])) {
        // Generate a new OTP
        $new_otp = rand(100000, 999999);
        $_SESSION['otp'] = $new_otp;
        $_SESSION['otp_expiry'] = time() + 300; // OTP valid for 5 minutes

        // Send new OTP to user email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.hostinger.com'; // Replace with your SMTP host
            $mail->SMTPAuth = true;
            $mail->Username = 'support@lookkoolladiesworld.com'; // Replace with your email
            $mail->Password = 'Lookkool@123'; // Replace with your email password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('support@lookkoolladiesworld.com', 'Lookkool, Coimbatore'); // Update the sender's details
            $mail->addAddress($_SESSION['email']); // User's email stored in session

            $mail->isHTML(true);
            $mail->Subject = 'Resend OTP Verification';
            $mail->Body = "<p>Your new OTP code is <strong>$new_otp</strong>. Please use it to complete your verification process.</p>";

            if ($mail->send()) {
                echo json_encode(['success' => true, 'message' => 'New OTP has been sent to your email.']);
            } else {
                throw new Exception('Failed to send OTP email.');
            }
        } catch (Exception $e) {
            throw new Exception("Mailer Error: {$mail->ErrorInfo}");
        }
    } else {
        throw new Exception("Session expired. Please start the registration process again.");
    }
} catch (Exception $e) {
    // Log and return error as JSON
    error_log('Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit();
}
