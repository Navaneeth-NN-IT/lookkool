<?php
// check_user_existence.php

// This is a dedicated backend script for our AJAX request.
// It will not render any HTML.

include 'connection.php';

// Function to check if a phone number exists
function isPhoneNumberExists($phone_number, $pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE PHONE_NUMBER = ?");
    $stmt->execute([$phone_number]);
    return $stmt->fetchColumn() > 0;
}

// Function to check if an email exists
function isEmailExists($email, $pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE EMAIL = ?");
    $stmt->execute([$email]);
    return $stmt->fetchColumn() > 0;
}

// Initialize a default response
$response = ['status' => 'error', 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone_number'] ?? '';

    if (empty($email) || empty($phone)) {
        $response['message'] = 'Email and phone number are required.';
    } elseif (isEmailExists($email, $pdo)) {
        $response['message'] = 'This email address is already registered.';
    } elseif (isPhoneNumberExists($phone, $pdo)) {
        $response['message'] = 'This phone number is already registered.';
    } else {
        // If neither exists, the check is successful
        $response['status'] = 'success';
        $response['message'] = 'Available';
    }
}

// Set the header to indicate the response is JSON
header('Content-Type: application/json');

// Encode the PHP array into a JSON string and send it back
echo json_encode($response);
exit();
?>