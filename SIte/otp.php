   
<?php
// Include your database connection
include('connection.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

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
function sendMail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com'; // Set the SMTP server to send through
        $mail->SMTPAuth   = true;
        $mail->Username   = 'support@lookkoolladiesworld.com'; // SMTP username
        $mail->Password   = 'Lookkool@123'; // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587; // TCP port to connect to

        //Recipients
        $mail->setFrom('support@lookkoolladiesworld.com', 'Look Kool, Coimbatore');
        $mail->addAddress($to); // Add a recipient

        // Content
        $mail->isHTML(true); // Set email format to HTML
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (PHPMailer\PHPMailer\Exception $e) {
        return false;
    }
}

// Example usage:
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['register'])) {
    // Retrieve form data
    $name = $_GET['name'];
    $password = password_hash($_GET['password'], PASSWORD_DEFAULT);
    $address = $_GET['address'];
    $city = $_GET['city'];
    $pincode = $_GET['pincode'];
    $state = $_GET['state'];
    $country_code = $_GET['country_code'];
    $phone_number = $_GET['phone_number'];
    $email = $_GET['email'];

    // Check if phone number or email already exists
    if (isPhoneNumberExists($phone_number, $pdo)) {
        // Phone number already exists
        echo '<div class="alert alert-danger" role="alert">Phone number already exists. Please <a href="login.php">login</a>.</div>';
        echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 2000);</script>';
        exit; // Stop further execution
    }

    if (isEmailExists($email, $pdo)) {
        // Email already exists
        echo '<div class="alert alert-danger" role="alert">Email already exists. Please <a href="login.php">login</a>.</div>';
        echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 2000);</script>';
        exit; // Stop further execution
    }

    // Generate OTP
    $otp = rand(10000, 99999);
    $subject = "OTP for Email Verification";
    $message = "Thank You for joining us. Your otp for email verification is $otp";

    // Send OTP email
    if (sendMail($email, $subject, $message)) {
        // OTP email sent successfully
        // Store the OTP in session for verification
        session_start();
        $_SESSION['otp'] = $otp;
        $_SESSION['name'] = $name;
        $_SESSION['password'] = $password;
        $_SESSION['address'] = $address;
        $_SESSION['city'] = $city;
        $_SESSION['pincode'] = $pincode;
        $_SESSION['state'] = $state;
        $_SESSION['country_code'] = $country_code;
        $_SESSION['phone_number'] = $phone_number;
        $_SESSION['email'] = $email;
    } else {
        // Failed to send OTP email
        echo '<div class="alert alert-danger" role="alert">Failed to send OTP email. Please try again.</div>';
        exit; // Stop further execution
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration</title>

    <!-- Bootstrap CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.4/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Kaushan+Script|Montserrat:400,600,500,700&amp;subset=cyrillic-ext" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css" integrity="sha512-sMXtMNL1zRzolHYKEujM2AqCLUR9F2C4/05cdbxjjLSRvMQIciEPCQZo++nk7go3BtSuK9kfa/s+a4f4i5pLkw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" integrity="sha512-tS3S5qG0BlhnQROyJXvNjeEM4UpMXHrQfTGmbQ1gKmelCxlSEBUaxhRBj/EFTzpbP4RVSrpEikbmdJobCvhE3g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <!-- Custom CSS -->
    <style>
        body {
            font-family: 'Arial', sans-serif;
            padding: 20px;
        }
    </style>
</head>
<body>
 

<div class="container">
    <div class="row justify-content-center mt-5">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title text-center mb-4">Enter OTP</h3>
                    <form id="otpForm" action="validate_otp.php" method="post">
                        <div class="mb-3">
                            <label for="otp" class="form-label">OTP</label>
                            <input type="text" class="form-control" id="otp" name="otp" required>
                        </div>
                        <!-- Add a hidden input field for the password -->
                        <input type="hidden" name="password" value="<?php echo htmlspecialchars($_GET['password']); ?>">

                        <button type="submit" class="btn btn-primary btn-block">Verify OTP</button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>





    <!-- Bootstrap JS and other scripts (usually placed at the end of the body) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.4/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.1.3/owl.carousel.min.js" integrity="sha512-soEBKBfInJjy3xOUkhkhuJFD4fTE1MW9av3ktrcdU3j8Fa6pNtk5IhY9txY3UNVCbIdonyicOoAOGlWKXrONKA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js" integrity="sha384-cVKIPhGWiC2Al4u+LWgxfKTRIcfu0JTxR+EQDz/bgldoEyl4H0zUF0QKbrJ0EcQF" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>

</body>
</html>
