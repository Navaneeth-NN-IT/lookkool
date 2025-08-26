<?php
// --- BACKEND PROCESSING ---
// This block runs first when the signup form is submitted.

include('connection.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Initialize variables to control the page display
$display_message = '';
$message_type = 'danger'; // Default to danger for errors
$show_otp_form = false;   // Flag to decide if we show the OTP input

// Function to check if a phone number exists
function isPhoneNumberExists($phone_number, $pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE PHONE_NUMBER = ?");
    $stmt->execute([$phone_number]);
    return $stmt->fetchColumn() > 0;
}

// Function to check if an email exists
function isEmailExists($email, $pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE EMAIL = ?");
    $stmt->execute([$email]);
    return $stmt->fetchColumn() > 0;
}

// Function to send the OTP email
function sendMail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'support@lookkoolladiesworld.com';
        $mail->Password   = 'Lookkool@123';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Using SMTPS is often more reliable
        $mail->Port       = 465;                      // Port for SMTPS

        $mail->setFrom('support@lookkoolladiesworld.com', 'Look Kool, Coimbatore');
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // For debugging: error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// Check if the form was submitted from signup.php
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['name'])) {
    
    $phone_number = $_GET['phone_number'];
    $email = $_GET['email'];

    // Check for existing user
    if (isPhoneNumberExists($phone_number, $pdo)) {
        $display_message = 'This phone number is already registered. Please <a href="login.php" class="alert-link">login</a>.';
    } elseif (isEmailExists($email, $pdo)) {
        $display_message = 'This email is already registered. Please <a href="login.php" class="alert-link">login</a>.';
    } else {
        // All checks passed, proceed to send OTP
        $otp = rand(100000, 999999); // 6-digit OTP
        $subject = "Your OTP for Account Verification";
        $message = "
            <p>Thank you for joining Look Kool!</p>
            <p>Your One-Time Password (OTP) for email verification is:</p>
            <h2 style='text-align:center; color: #470B49;'>$otp</h2>
            <p>This OTP is valid for 10 minutes.</p>
            <p>If you did not request this, please ignore this email.</p>
        ";

        if (sendMail($email, $subject, $message)) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            
            // THE FIX: Store data in session with UPPERCASE keys to match the database columns
            $_SESSION['signup_data'] = [
                'NAME'         => $_GET['name'],
                'PASSWORD'     => password_hash($_GET['password'], PASSWORD_DEFAULT),
                'ADDRESS'      => $_GET['address'],
                'CITY'         => $_GET['city'],
                'PINCODE'      => $_GET['pincode'],
                'STATE'        => $_GET['state'],
                'COUNTRY_CODE' => $_GET['country_code'],
                'PHONE_NUMBER' => $phone_number,
                'EMAIL'        => $email
            ];
            $_SESSION['otp'] = $otp;
            $_SESSION['otp_time'] = time();

            $display_message = "An OTP has been sent to <strong>" . htmlspecialchars($email) . "</strong>. Please check your inbox (and spam folder).";
            $message_type = 'success';
            $show_otp_form = true;
        } else {
            $display_message = 'We could not send an OTP to your email. Please double-check the address and try again.';
        }
    }
} else {
    // If someone lands here directly, check if they are in the middle of verification
    if (session_status() === PHP_SESSION_NONE) session_start();
    if(isset($_SESSION['otp'])) {
        $display_message = "Please enter the OTP sent to your email to complete verification.";
        $message_type = 'info';
        $show_otp_form = true;
    } else {
        // Otherwise, send them back to signup
        header('Location: signup.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Account | Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
      :root { --theme-color: #470B49; --light-text: #f8f9fa; --dark-text: #343a40; --border-color: #ced4da; }
      html, body { height: 100%; font-family: 'Poppins', sans-serif; margin: 0; padding: 0; }
      body { display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; }
      body::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(71, 11, 73, 0.85), rgba(0, 0, 0, 0.9)); z-index: 1; }
      .otp-container { display: flex; position: relative; z-index: 2; width: 100%; max-width: 900px; min-height: 550px; background-color: #fff; border-radius: 20px; box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4); overflow: hidden; animation: fadeInSlideUp 0.8s ease-out forwards; }
      @keyframes fadeInSlideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
      .otp-info { flex: 1; background-color: var(--theme-color); color: var(--light-text); padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
      
      /* Font size adjustments */
      .otp-info h2 { font-size: 2.2rem; margin-bottom: 20px; font-weight: 700; }
      .otp-info p { font-weight: 300 !important; font-size: 1rem; line-height: 1.6; opacity: 0.9; }
      
      .otp-form-panel { flex: 1; padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; }
      .otp-form-panel h3 { color: var(--theme-color); text-align: center; margin-bottom: 2.5rem; font-size: 2rem; font-weight: 700; }
      
      .input-group { position: relative; margin-bottom: 2rem; }
      .form-control { border: none; border-bottom: 2px solid var(--border-color); border-radius: 0; padding: 10px 0; background: transparent; font-size: 1rem; transition: border-color 0.3s ease; text-align: center; letter-spacing: 0.5em; }
      .form-control:focus { box-shadow: none; border-color: var(--theme-color); }
      .form-label { position: absolute; top: 10px; left: 0; font-size: 0.9rem; color: #6c757d; pointer-events: none; transition: all 0.3s ease; }
      .form-control:focus ~ .form-label, .form-control:not(:placeholder-shown) ~ .form-label { top: -15px; font-size: 0.75rem; color: var(--theme-color); }
      .otp-btn { background: var(--theme-color); color: white; border: none; border-radius: 50px; padding: 12px 0; font-weight: 500; font-size: 1.1rem; letter-spacing: 1px; width: 100%; transition: transform 0.2s ease, box-shadow 0.2s ease; }
      .otp-btn:hover { color: white; transform: translateY(-3px); box-shadow: 0 8px 15px rgba(71, 11, 73, 0.3); }
      .resend-link a { color: var(--theme-color); text-decoration: none; font-weight: 500; }
      @media (max-width: 991px) { body { overflow: auto; } .otp-container { flex-direction: column; max-width: 500px; min-height: auto; margin: 40px 15px; } }
    </style>
</head>
<body>

<main class="otp-container">
    <div class="otp-info">
      <h2>Just One More Step!</h2>
      <p>We've sent a 6-digit verification code to your email address. Please enter it below to complete your registration.</p>
    </div>
    <div class="otp-form-panel">
      <h3>Verify Your Account</h3>
      
      <?php if ($display_message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
            <?php echo $display_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php if ($show_otp_form): ?>
        <form id="otpForm" action="validate_otp.php" method="post">
            <div class="input-group">
                <input type="text" class="form-control" id="otp" name="otp" placeholder=" " required maxlength="6" pattern="\d{6}" title="Please enter a 6-digit OTP" autocomplete="one-time-code">
                <label for="otp" class="form-label">Enter 6-Digit OTP</label>
            </div>
            <button type="submit" class="btn otp-btn">Verify & Create Account</button>
        </form>
        <p class="text-center mt-4 resend-link">Didn't receive the code? <a href="signup.php">Go back and try again</a>.</p>
      <?php endif; ?>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>