<?php
// --- 1. SETUP: Includes and Namespace Imports ---
// This section now comes first, at the top level of the script.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// All includes and requires go here
include 'connection.php';
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// The 'use' statement follows the requires
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


// --- 2. PROCESSING LOGIC ---
// This block handles the form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Please enter a valid email address.';
    } else {
        // Check if the user exists
        $stmt = $pdo->prepare("SELECT ID FROM users WHERE EMAIL = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            // User exists, proceed to send OTP
            $otp = rand(100000, 999999);
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.hostinger.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'support@lookkoolladiesworld.com';
                $mail->Password   = 'Lookkool@123';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port       = 465;

                $mail->setFrom('support@lookkoolladiesworld.com', 'Look Kool');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Your Password Reset Code';
                $mail->Body    = "Your password reset code is: <h2 style='font-family: sans-serif; color: #470B49;'>$otp</h2>";
                
                $mail->send();

                // Store data in session and send success response
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_otp'] = $otp;
                $_SESSION['reset_otp_time'] = time();
                $response = ['status' => 'success', 'message' => 'OTP sent successfully.'];

            } catch (Exception $e) {
                // For debugging: error_log("Mailer Error: {$mail->ErrorInfo}");
                $response['message'] = 'Failed to send email. Please try again later.';
            }
        } else {
            // Email not found in the database
            $response['message'] = 'No account found with that email address.';
        }
    }
    // Send the JSON response and stop script execution
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
// --- END OF PROCESSING LOGIC ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
      /* Renaming for clarity and to avoid conflicts with login.css */
      .reset-container { display: flex; position: relative; z-index: 2; width: 100%; max-width: 900px; min-height: 550px; background-color: #fff; border-radius: 20px; box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4); overflow: hidden; animation: fadeInSlideUp 0.8s ease-out forwards; }
      .reset-info { flex: 1; background-color: #470B49; color: #f8f9fa; padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
      .reset-info h2 { font-family: 'Poppins', sans-serif; font-size: 2.2rem; margin-bottom: 20px; font-weight: 700; }
      .reset-info p { font-weight: 300 !important; font-size: 1rem; line-height: 1.6; opacity: 0.9; }
      .reset-form-panel { flex: 1; padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; }
      .reset-form-panel h3 { font-family: 'Poppins', sans-serif; color: #470B49; text-align: center; margin-bottom: 2rem; font-size: 2rem; font-weight: 700; }
      /* All other CSS from previous answer remains the same */
      :root { --theme-color: #470B49; --light-text: #f8f9fa; --dark-text: #343a40; --border-color: #ced4da; }
      html, body { height: 100%; font-family: 'Poppins', sans-serif; }
      body { display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; }
      body::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(71, 11, 73, 0.85), rgba(0, 0, 0, 0.9)); z-index: 1; }
      @keyframes fadeInSlideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
      .input-group { position: relative; margin-bottom: 1.5rem; }
      .form-control { border: none; border-bottom: 2px solid var(--border-color); border-radius: 0; padding: 10px 0; background: transparent; font-size: 1rem; transition: border-color 0.3s ease; }
      .form-control:focus { box-shadow: none; border-color: var(--theme-color); }
      .form-label { position: absolute; top: 10px; left: 0; font-size: 1rem; color: #6c757d; pointer-events: none; transition: all 0.3s ease; }
      .form-control:focus ~ .form-label, .form-control:not(:placeholder-shown) ~ .form-label { top: -15px; font-size: 0.8rem; color: var(--theme-color); }
      .signup-btn { background: var(--theme-color); color: white; border: none; border-radius: 50px; padding: 12px 0; font-weight: 500; font-size: 1.1rem; letter-spacing: 1px; width: 100%; transition: transform 0.2s ease, box-shadow 0.2s ease; }
      .signup-btn:hover { color: white; transform: translateY(-3px); box-shadow: 0 8px 15px rgba(71, 11, 73, 0.3); }
      .login-link-container { text-align: center; }
      .login-link-container a { color: var(--theme-color); text-decoration: none; font-weight: 500; }
        /* === NEW RESPONSIVE FIXES === */
      @media (max-width: 991px) { 
        body { 
            overflow-y: auto;       /* Allow scrolling */
            align-items: center;    /* Vertically center */
            padding: 40px 0;        /* Add top/bottom padding */
        } 
        
        .reset-container { 
            flex-direction: column; 
            max-width: 450px;
            min-height: auto; 
            box-shadow: none;
            margin: 0 15px;
            border-radius: 10px;
        } 
        
        /* Hide the decorative info panel on mobile */
        .reset-info { 
            display: none; 
        } 

        .reset-form-panel { 
            padding: 40px 25px;
        } 
        .reset-form-panel h3 { 
            font-size: 1.8rem;
        } 
      }
    </style>
</head>
<body>
<main class="reset-container">
    <div class="reset-info">
      <h2>Forgot Your Password?</h2>
      <p>No problem. Enter your email address below, and we'll send you a code to reset your password.</p>
    </div>
    <div class="reset-form-panel">
      <div id="alertPlaceholder"></div>
      <h3>Reset Password</h3>
      <form id="forgotForm" onsubmit="return false;">
        <div class="input-group">
          <input type="email" id="email" name="email" class="form-control" placeholder=" " required>
          <label for="email" class="form-label">Enter your Email Address</label>
        </div>
        <button type="submit" id="sendOtpButton" class="btn signup-btn mt-3">Send Reset Code</button>
      </form>
      <div class="login-link-container mt-4">
          <p>Remembered your password? <a href="login.php">Login here</a></p>
      </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// The JavaScript remains the same as the previous correct version.
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('forgotForm');
    const button = document.getElementById('sendOtpButton');
    const alertPlaceholder = document.getElementById('alertPlaceholder');

    function showAlert(message, type = 'warning') {
        alertPlaceholder.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Sending...';
        
        try {
            const formData = new FormData(this);
            const response = await fetch('forgot_password.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.status === 'success') {
                window.location.href = 'verify_reset_otp.php';
            } else {
                showAlert(data.message, 'danger');
            }
        } catch (error) {
            showAlert('An unexpected error occurred. Please try again.', 'danger');
        } finally {
            button.disabled = false;
            button.innerHTML = 'Send Reset Code';
        }
    });
});
</script>
</body>
</html>