<?php
session_start();
include 'connection.php';
include 'mail.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['otp'])) {
        // Verify OTP
        $input_otp = $_POST['otp'];
        $otp = $_SESSION['otp'];
        $otp_expiry = $_SESSION['otp_expiry'];

        if ($input_otp == $otp && time() <= $otp_expiry) {
            // OTP is correct
            $name = $_SESSION['register_name'];
            $password = $_SESSION['register_password'];
            $address = $_SESSION['register_address'];
            $city = $_SESSION['register_city'];
            $pincode = $_SESSION['register_pincode'];
            $state = $_SESSION['register_state'];
            $country_code = $_SESSION['register_country_code'];
            $phone_number = $_SESSION['register_phone_number'];
            $email = $_SESSION['register_email'];

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $query = "INSERT INTO users (NAME, PASSWORD, ADDRESS, CITY, PINCODE, STATE, COUNTRY_CODE, PHONE_NUMBER, EMAIL)
                      VALUES ('$name', '$hashed_password', '$address', '$city', '$pincode', '$state', '$country_code', '$phone_number', '$email')";

            if (mysqli_query($conn, $query)) {
                echo "Registration successful.";
                session_destroy();
            } else {
                echo "Error: " . $query . "<br>" . mysqli_error($conn);
            }
        } else {
            echo "Invalid or expired OTP.";
        }
    } else {
        // Initial registration step
        $_SESSION['register_name'] = $_POST['name'];
        $_SESSION['register_password'] = $_POST['password'];
        $_SESSION['register_address'] = $_POST['address'];
        $_SESSION['register_city'] = $_POST['city'];
        $_SESSION['register_pincode'] = $_POST['pincode'];
        $_SESSION['register_state'] = $_POST['state'];
        $_SESSION['register_country_code'] = $_POST['country_code'];
        $_SESSION['register_phone_number'] = $_POST['phone_number'];
        $_SESSION['register_email'] = $_POST['email'];
    }
}
?>
