<?php
session_start();

// Set the response header to JSON
header('Content-Type: application/json');

// Check if the user is logged in
if (isset($_SESSION['user_id'])) {
    // The user is logged in
    echo json_encode([
        'isLoggedIn' => true,
        'userId' => $_SESSION['user_id']
    ]);
} else {
    // The user is not logged in
    echo json_encode([
        'isLoggedIn' => false,
        'message' => 'User is not logged in.'
    ]);
}
?>
