<?php
session_start();
include 'mail.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
    $phone_number = filter_var($data['phone_number'], FILTER_SANITIZE_STRING);

    // Validate email and phone number format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match("/^\d{10}$/", $phone_number)) {
        echo json_encode(["success" => false, "message" => "Invalid email or phone number format."]);
        exit;
    }

    // Generate OTP
    $otp = rand(100000, 999999);

    // Store OTP in session or a temporary database
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_expiry'] = time() + 300; // OTP valid for 5 minutes

    // Send OTP via email
    $subject = "Your OTP Code";
    $message = "Your OTP code is: $otp. It is valid for 5 minutes.";
    $headers = "From: ceo@skyend.tech\r\n";

    if (mail($email, $subject, $message, $headers)) {
        echo json_encode(["success" => true, "message" => "OTP sent successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to send OTP. Please try again."]);
    }
}
?>
