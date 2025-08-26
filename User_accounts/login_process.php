<?php
// Include your database connection
include('connection.php');

// Retrieve email and password from POST request
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// Validate input
if (empty($email) || empty($password)) {
    // Return error response if email or password is empty
    http_response_code(400); // Bad request
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}

// Check if user with the provided email exists in the database
$sql = "SELECT * FROM users WHERE EMAIL = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // User with the provided email not found
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => 'Invalid email .']);
    exit;
}


if (!password_verify($password, $user['PASSWORD'])) {
    // Incorrect password
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'message' => ' password.']);
    exit;
}


session_start();
$_SESSION['user_id'] = $user['ID']; 

// Return success response
echo json_encode(['success' => true]);
exit;
?>
