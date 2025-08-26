<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css"
        integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
</head>
<body>
    

<?php
session_start();

include('connection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_otp = $_POST['otp'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if ($entered_otp == $_SESSION['otp']) {
        // Function to check if a phone number exists in the database
        function isPhoneNumberExists($phone_number, $pdo) {
            $sql = "SELECT COUNT(*) FROM users WHERE PHONE_NUMBER = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$phone_number]);
            $count = $stmt->fetchColumn();
            return ($count > 0); // Return true if phone number exists
        }

        // Function to check if an email exists in the database
        function isEmailExists($email, $pdo) {
            $sql = "SELECT COUNT(*) FROM users WHERE EMAIL = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email]);
            $count = $stmt->fetchColumn();
            return ($count > 0); // Return true if email exists
        }

        // OTP is correct, store user data in the database
        $email = $_SESSION['email'];
        $username = $_SESSION['name'];
        
        $address = $_SESSION['address'];
        $city = $_SESSION['city'];
        $pincode = $_SESSION['pincode'];
        $state = $_SESSION['state'];
        $country_code = $_SESSION['country_code'];
        $phone_number = $_SESSION['phone_number'];

        // Check if phone number or email already exists
        if (isPhoneNumberExists($phone_number, $pdo)) {
            echo '<div class="alert alert-danger" role="alert">Phone number already exists. Please <a href="login.php">login</a>.</div>';
            echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 2000);</script>';
            exit; // Stop further execution
        }

        if (isEmailExists($email, $pdo)) {
            echo '<div class="alert alert-danger" role="alert">Email already exists. Please <a href="login.php">login</a>.</div>';
            echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 2000);</script>';
            exit; // Stop further execution
        }

        // Proceed with inserting user data into the database
        $sql = "INSERT INTO users (NAME, PASSWORD, ADDRESS, CITY, PINCODE, STATE, COUNTRY_CODE, PHONE_NUMBER, EMAIL) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        try {
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([$username, $password, $address, $city, $pincode, $state, $country_code, $phone_number, $email]);

            if ($result) {
                echo '<div class="alert alert-success" role="alert">Account created successfully. Redirecting to <a href="login.php">Login Page</a>...</div>';
                echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 2000);</script>';
            } else {
                echo '<div class="alert alert-danger" role="alert">Error: User registration failed.</div>';
            }
        } catch (PDOException $e) {
            echo '<div class="alert alert-danger" role="alert">Database Error: ' . $e->getMessage() . '</div>';
        }
    } else {
        echo "Invalid OTP. Please try again.";
    }
}
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js"
            integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous">
</body>
</html>


