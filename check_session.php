<?php
// check_session.php

// Always start the session to access session variables
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set the response header to return JSON
header('Content-Type: application/json');

// Check if the user_id is set in the session
if (isset($_SESSION['user_id'])) {
    // User is logged in
    echo json_encode(['loggedIn' => true]);
} else {
    // User is not logged in
    echo json_encode(['loggedIn' => false]);
}

exit();
?>