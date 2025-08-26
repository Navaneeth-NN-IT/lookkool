<?php
session_start();
require_once 'connection.php'; // Make sure this file includes your database connection setup
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // Validate input data
    $productId = isset($data['productId']) ? intval($data['productId']) : 0;
    $reviewText = isset($data['reviewText']) ? trim($data['reviewText']) : '';
    $rating = isset($data['rating']) ? intval($data['rating']) : 0;

    if ($productId > 0 && !empty($reviewText) && $rating > 0 && $rating <= 5) {
        // Assume the user is logged in and we have their user ID stored in session
        $userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

        if ($userId > 0) {
            // Insert the review into the database
            $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, comment, rating, created_at) VALUES (:product_id, :user_id, :review_text, :rating, NOW())");
            $stmt->execute([
                ':product_id' => $productId,
                ':user_id' => $userId,
                ':review_text' => $reviewText,
                ':rating' => $rating
            ]);

            // Fetch the username for response
            $stmt = $pdo->prepare("SELECT username FROM users WHERE id = :user_id");
            $stmt->execute([':user_id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'username' => htmlspecialchars($user['username']),
                'reviewText' => htmlspecialchars($reviewText)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not logged in']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>