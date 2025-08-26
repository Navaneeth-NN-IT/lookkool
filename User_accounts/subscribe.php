<?php
// Include database connection file
include('connection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    $email = $_POST['email'];

    // Validate email (you can add more validation)
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email format";
        exit;
    }

    // Insert email into newsletter table
    $stmt = $pdo->prepare("INSERT INTO newsletter (email) VALUES (?)");
    if ($stmt->execute([$email])) {
        echo "Subscribed successfully!";
    } else {
        echo "Failed to subscribe. Please try again.";
    }
} else {
    // Invalid request method or missing email parameter
    echo "Invalid request";
}
?>
