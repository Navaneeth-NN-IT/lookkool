<?php
session_start();
require 'connection.php'; // Ensure the database connection file exists and is correctly set up

// Corrected PHPMailer includes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Set response header for JSON
header('Content-Type: application/json');

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/php-error.log'); // Replace with the actual path

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $email = $_POST['email'] ?? '';

        // Validate email
        if (empty($email)) {
            throw new Exception('Email is required.');
        }

        // Check if the email exists in the database
        $query = $pdo->prepare("SELECT * FROM users WHERE EMAIL = :email");
        $query->execute(['email' => $email]);
        $user = $query->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Generate OTP
            $otp = rand(100000, 999999);

            // Store OTP in session
            $_SESSION['otp'] = $otp;
            $_SESSION['otp_expiry'] = time() + 300; // OTP valid for 5 minutes
            $_SESSION['email'] = $email;

            // Initialize PHPMailer
            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.hostinger.com'; // Replace with your SMTP host
                $mail->SMTPAuth = true;
                $mail->Username = 'support@lookkoolladiesworld.com'; // Replace with your email
                $mail->Password = 'Lookkool@123'; // Replace with your email password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('support@lookkoolladiesworld.com', 'LookKool, Coimbatore');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset OTP';
                $mail->Body = "<p>Your OTP for password reset is: <strong>$otp</strong></p>";

                if ($mail->send()) {
                    echo json_encode(['success' => true, 'message' => 'OTP sent successfully']);
                } else {
                    throw new Exception('Email could not be sent.');
                }
            } catch (Exception $e) {
                throw new Exception('PHPMailer Error: ' . $mail->ErrorInfo);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Email not found']);
        }
    } else {
        throw new Exception('Invalid request method.');
    }
} catch (Exception $e) {
    error_log('Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
