<?php
session_start();
require 'connection.php';

// Always set the content type to JSON at the very top.
header('Content-Type: application/json');

// --- 1. Security & Validation First ---

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated. Please log in again.']);
    exit;
}

// --- 2. Main Logic with Error Handling ---

try {
    $user_id = $_SESSION['user_id'];

    // This is a "whitelist" of fields that we ALLOW to be updated.
    // This prevents malicious users from trying to update other columns like 'ID' or 'EMAIL'.
    $allowed_fields = [
        'name', 
        'address', 
        'city', 
        'pincode', 
        'state', 
        'phone_number'
    ];
    
    // --- 3. Build the SQL Query Dynamically & Safely ---

    $update_parts = [];
    $params = ['user_id' => $user_id];

    // Loop through the ALLOWED fields and only add them to the query if they were submitted in the form.
    foreach ($allowed_fields as $field) {
        if (isset($_POST[$field])) {
            // BUG FIX: Use the correct UPPERCASE column names from your database.
            $column_name = strtoupper($field);
            $update_parts[] = "$column_name = :$field";
            $params[$field] = $_POST[$field];
        }
    }

    // If no valid fields were submitted, there's nothing to do.
    if (empty($update_parts)) {
        echo json_encode(['success' => false, 'message' => 'No data received to update.']);
        exit;
    }

    // Construct the final SQL query.
    $sql = "UPDATE users SET " . implode(', ', $update_parts) . " WHERE ID = :user_id";

    // --- 4. Execute the Query ---

    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute($params)) {
        // If execution is successful, send a clean JSON success message.
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);
    } else {
        // If PDO execute() returns false, it's a failure.
        throw new Exception("Failed to update profile in the database.");
    }

} catch (PDOException $e) {
    // Catch database-specific errors.
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    // Catch other general errors.
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

// Ensure no other text or HTML is outputted after this.
exit;
?>