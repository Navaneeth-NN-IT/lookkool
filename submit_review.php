<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Include your PDO connection
require_once 'connection.php'; // Adjust the path if necessary

try {
    // Retrieve POST data
    $product_id = $_POST['product_id'] ?? null;
    $reviewer_name = $_POST['reviewer_name'] ?? null;
    $rating = $_POST['rating'] ?? null;
    $review_text = $_POST['review_text'] ?? null;

    // Debugging: Log received POST data
    error_log(print_r($_POST, true));

    // Validate inputs
    if (empty($product_id) || empty($reviewer_name) || empty($rating) || empty($review_text)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    // Insert review into the database
    $query = "INSERT INTO reviews (product_id, reviewer_name, rating, review_text, created_at) 
              VALUES (:product_id, :reviewer_name, :rating, :review_text, NOW())";
    $stmt = $pdo->prepare($query);

    // Debugging: Check if prepared statement works
    if (!$stmt) {
        throw new Exception("Failed to prepare the SQL statement.");
    }

    $stmt->execute([
        ':product_id' => $product_id,
        ':reviewer_name' => $reviewer_name,
        ':rating' => $rating,
        ':review_text' => $review_text
    ]);

    echo json_encode(['success' => true, 'message' => 'Review submitted successfully!']);

} catch (Exception $e) {
    // Log the exception message
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to submit review. Please try again later.']);
}
