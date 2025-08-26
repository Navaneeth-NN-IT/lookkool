<?php
session_start();
include 'mail.php';

header('Content-Type: application/json');

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $data = json_decode(file_get_contents("php://input"), true);
        if (!$data) {
            throw new Exception("Invalid JSON input");
        }

        $email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
        $phone_number = filter_var($data['phone_number'], FILTER_SANITIZE_STRING);

        // Validate email and phone number format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match("/^\d{10}$/", $phone_number)) {
            throw new Exception("Invalid email or phone number format.");
        }

        // Generate OTP
        $otp = rand(100000, 999999);

        // Store OTP in session or a temporary database
        $_SESSION['otp'] = $otp;
        $_SESSION['otp_expiry'] = time() + 300; // OTP valid for 5 minutes

        // Send OTP via email
        $to = $email;
        $subject = "Your OTP Code";
        $message = "Your OTP code is: $otp";
        $headers = "From: no-reply@yourdomain.com";

        if (mail($to, $subject, $message, $headers)) {
            echo json_encode(['success' => true, 'message' => 'OTP sent successfully']);
        } else {
            throw new Exception("Failed to send OTP.");
        }
    } else {
        throw new Exception("Invalid request method.");
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
