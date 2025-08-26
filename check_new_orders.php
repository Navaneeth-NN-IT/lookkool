<?php
require_once 'connection.php';
header('Content-Type: application/json'); // It's good practice to set the content type

try {
    // Correct and more robust query:
    // This explicitly counts the number of unique orders (transactions).
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT order_id) AS total_orders_count
        FROM orders
        WHERE status != 'Cancelled' -- Match the status string exactly as it is in your DB
    ");
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    // Ensure we have a result before trying to access it
    $count = $result ? (int) $result['total_orders_count'] : 0;

    echo json_encode([
        'success' => true,
        'total_orders_count' => $count
    ]);

} catch (PDOException $e) {
    // Handle potential database errors gracefully
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>