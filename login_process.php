<?php
// login_process.php

// ALWAYS start the session first.
session_start();

// Set the response header for JSON.
header('Content-Type: application/json');

// Include your database connection
include('connection.php');

// Retrieve data from the form POST request
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// --- 1. VALIDATE USER CREDENTIALS (No changes here) ---

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}

try {
    $sql = "SELECT ID, PASSWORD FROM users WHERE EMAIL = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['PASSWORD'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        exit;
    }
} catch (PDOException $e) {
    error_log('Login process DB error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
    exit;
}

// --- 2. LOGIN SUCCESSFUL: SET SESSION & HANDLE REDIRECT ---

$_SESSION['user_id'] = $user['ID'];

// --- THE IMPROVED REDIRECTION LOGIC ---

// a. Set a safe, default redirect location.
$redirect_url = 'index.php'; 

// b. Check if a 'redirect_url' was sent from the login form.
if (isset($_POST['redirect_url']) && !empty($_POST['redirect_url'])) {
    $potential_url = $_POST['redirect_url'];
    
    // --- c. The New, Smarter Security Validation ---

    // Condition 1: Handles FULL URLs (e.g., from productdet.php)
    // It checks if it's a valid URL and if its host matches your website's host.
    if (filter_var($potential_url, FILTER_VALIDATE_URL)) {
        $url_parts = parse_url($potential_url);
        if (isset($url_parts['host']) && strtolower($url_parts['host']) === strtolower($_SERVER['HTTP_HOST'])) {
             $redirect_url = $potential_url; 
        }
    } 
    // Condition 2: Handles RELATIVE paths (e.g., '/cart/items.php')
    elseif (substr($potential_url, 0, 1) === '/' && substr($potential_url, 1, 1) !== '/') {
        $redirect_url = $potential_url;
    }
    // Condition 3: Handles SIMPLE page names (e.g., 'wishlist.php' from header.php)
    // This is the new rule that fixes your issue. It checks that it's not a URL and contains no slashes.
    elseif (!filter_var($potential_url, FILTER_VALIDATE_URL) && !str_contains($potential_url, '/')) {
        $redirect_url = $potential_url;
    }
}

// d. Send the final response back to the browser's JavaScript.
echo json_encode([
    'success' => true,
    'redirect' => $redirect_url 
]);

exit;
?>