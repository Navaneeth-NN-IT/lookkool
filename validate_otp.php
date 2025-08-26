<?php
// --- 1. SETUP AND SESSION START ---
// This script must be run within a session to get the user's data.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include the database connection
include('connection.php');


// --- 2. SECURITY & VALIDATION ---
// Redirect if accessed directly or without the necessary data.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['otp'])) {
    header('Location: signup.php');
    exit();
}

// Check if the required session data exists. If not, the session is invalid or has expired.
if (!isset($_SESSION['otp']) || !isset($_SESSION['signup_data']) || !isset($_SESSION['otp_time'])) {
    // Clear potentially corrupted session data and send the user to log in.
    session_unset();
    session_destroy();
    header('Location: login.php?error=session_expired');
    exit();
}

// Check if the OTP has expired (e.g., 10 minutes)
$otp_time_limit = 600; // 10 minutes in seconds
if ((time() - $_SESSION['otp_time']) > $otp_time_limit) {
    // Clear expired data and send the user to log in with an error message.
    session_unset();
    session_destroy();
    header('Location: login.php?error=otp_expired');
    exit();
}


// --- 3. OTP VERIFICATION ---
$user_otp = $_POST['otp'];
$correct_otp = $_SESSION['otp'];

if ($user_otp == $correct_otp) {
    // OTP is correct. Proceed to create the user account.
    
    // Retrieve the user data stored in the session.
    $userData = $_SESSION['signup_data'];

    try {
        // Prepare the SQL query using placeholders to prevent SQL injection.
        // Column names are UPPERCASE to match your database schema.
        $sql = "INSERT INTO users (NAME, PASSWORD, ADDRESS, CITY, PINCODE, STATE, COUNTRY_CODE, PHONE_NUMBER, EMAIL) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        
        // Execute the query by passing the user data array.
        // The keys are already UPPERCASE from the corrected otp.php.
        $stmt->execute([
            $userData['NAME'],
            $userData['PASSWORD'], // This was already hashed in otp.php
            $userData['ADDRESS'],
            $userData['CITY'],
            $userData['PINCODE'],
            $userData['STATE'],
            $userData['COUNTRY_CODE'],
            $userData['PHONE_NUMBER'],
            $userData['EMAIL']
        ]);

        // SUCCESS: The user is now registered.
        // Clean up the session to remove registration data.
        unset($_SESSION['otp']);
        unset($_SESSION['otp_time']);
        unset($_SESSION['signup_data']);

        // Redirect to the login page with a success message.
        header('Location: login.php?success=registered');
        exit();

    } catch (PDOException $e) {
        // Handle a potential database error (e.g., a constraint violation).
        // It's best not to show the raw error to the user.
        // For debugging, you could log the error: error_log($e->getMessage());
        header('Location: signup.php?error=db_error');
        exit();
    }

} else {
    // OTP is incorrect.
    // Redirect the user back to the OTP page with an error message.
    header('Location: otp.php?error=invalid_otp');
    exit();
}
?>