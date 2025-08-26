<?php
// auth_check.php

// Ensure a session is started, as we need to check $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if the 'user_id' session variable is NOT set
if (!isset($_SESSION['user_id'])) {
    // User is not logged in.
    
    // 1. Capture the full URL they were trying to access (e.g., /cart.php?action=add).
    $redirect_url = $_SERVER['REQUEST_URI'];

    // 2. Redirect them to the login page and pass the captured URL as a query parameter.
    //    urlencode() is used to ensure special characters in the URL don't break the redirect.
    header('Location: login.php?redirect_url=' . urlencode($redirect_url));
    
    // 3. Stop script execution immediately to prevent the rest of the protected page from loading.
    exit();
}
?>