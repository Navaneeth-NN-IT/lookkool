<?php
// Include the database connection file
include 'connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $username = trim($_POST['username']);
    $review = trim($_POST['review']);

    // Check if form data is not empty
    if (!empty($username) && !empty($review)) {
        // Prepare an insert statement
        $sql = "INSERT INTO shop_review (Username, Review) VALUES (:username, :review)";

        try {
            // Prepare the statement
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':review', $review);

            // Execute the statement
            if ($stmt->execute()) {
                // Return a success message
                echo "Review submitted successfully!";
            } else {
                // Return an error message
                http_response_code(500);
                echo "ERROR: Could not execute query. " . $stmt->errorInfo();
            }
        } catch (PDOException $e) {
            // Handle any errors
            http_response_code(500);
            echo "ERROR: Could not execute query. " . $e->getMessage();
        }
    } else {
        // Return an error message for empty fields
        http_response_code(400);
        echo "ERROR: Username and review cannot be empty.";
    }
} else {
    http_response_code(400);
    echo "Invalid request.";
}
?>
