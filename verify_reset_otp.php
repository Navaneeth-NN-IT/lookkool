<?php
// --- 1. SETUP AND SESSION START ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security check: If the user hasn't started the reset process, send them back.
if (!isset($_SESSION['reset_email'])) {
    header('Location: forgot_password.php');
    exit();
}

// --- 2. AJAX OTP VERIFICATION LOGIC ---
// This block only runs when the form is submitted via JavaScript.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = $_POST['otp'] ?? '';
    $response = ['status' => 'error', 'message' => 'An unknown error occurred.'];
    
    // Check if the OTP from the session still exists
    if (!isset($_SESSION['reset_otp']) || !isset($_SESSION['reset_otp_time'])) {
        $response['message'] = 'Your session has expired. Please start over.';
    } elseif (empty($otp)) {
        $response['message'] = 'Please enter the OTP.';
    } elseif ((time() - $_SESSION['reset_otp_time']) > 600) { // 10-minute expiry
        $response['message'] = 'Your OTP has expired. Please request a new one.';
        // Clear expired session data
        unset($_SESSION['reset_otp'], $_SESSION['reset_otp_time'], $_SESSION['reset_email']);
    } elseif ($otp == $_SESSION['reset_otp']) {
        // SUCCESS: OTP is correct. Mark as verified for the next step.
        $_SESSION['otp_verified'] = true;
        $response['status'] = 'success';
    } else {
        $response['message'] = 'The OTP you entered is incorrect.';
    }

    // Send the JSON response back to the JavaScript and stop the script.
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
    <title>Verify OTP | Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
      /* This is the same CSS from your login page for perfect consistency */
      :root { --theme-color: #470B49; --light-text: #f8f9fa; --dark-text: #343a40; --border-color: #ced4da; }
      html, body { height: 100%; font-family: 'Poppins', sans-serif; }
      body { display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; }
      body::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(71, 11, 73, 0.85), rgba(0, 0, 0, 0.9)); z-index: 1; }
      .reset-container { display: flex; position: relative; z-index: 2; width: 100%; max-width: 900px; min-height: 550px; background-color: #fff; border-radius: 20px; box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4); overflow: hidden; animation: fadeInSlideUp 0.8s ease-out forwards; }
      @keyframes fadeInSlideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
      .reset-info { flex: 1; background-color: var(--theme-color); color: var(--light-text); padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
      .reset-info h2 { font-size: 2.2rem; margin-bottom: 20px; font-weight: 700; }
      .reset-info p { font-weight: 300 !important; font-size: 1rem; line-height: 1.6; opacity: 0.9; }
      .reset-form-panel { flex: 1; padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; }
      .reset-form-panel h3 { color: var(--theme-color); text-align: center; margin-bottom: 2.5rem; font-size: 2rem; font-weight: 700; }
      .input-group { position: relative; margin-bottom: 2rem; }
      .form-control { border: none; border-bottom: 2px solid var(--border-color); border-radius: 0; padding: 10px 0; background: transparent; font-size: 1.2rem; transition: border-color 0.3s ease; text-align: center; letter-spacing: 0.5em; }
      .form-control:focus { box-shadow: none; border-color: var(--theme-color); }
      .form-label { position: absolute; top: 10px; left: 0; font-size: 1rem; color: #6c757d; pointer-events: none; transition: all 0.3s ease; }
      .form-control:focus ~ .form-label, .form-control:not(:placeholder-shown) ~ .form-label { top: -15px; font-size: 0.8rem; color: var(--theme-color); }
      .action-btn { background: var(--theme-color); color: white; border: none; border-radius: 50px; padding: 12px 0; font-weight: 500; font-size: 1.1rem; letter-spacing: 1px; width: 100%; transition: transform 0.2s ease, box-shadow 0.2s ease; }
      .action-btn:hover { color: white; transform: translateY(-3px); box-shadow: 0 8px 15px rgba(71, 11, 73, 0.3); }
      .sub-link-container { text-align: center; }
      .sub-link-container a { color: var(--theme-color); text-decoration: none; font-weight: 500; }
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
      <h2>Check Your Email</h2>
      <p>We've sent a 6-digit code to <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong>. Enter it below to proceed.</p>
    </div>
    <div class="reset-form-panel">
      <div id="alertPlaceholder"></div>
      <h3>Enter Verification Code</h3>
      <form id="verifyForm" onsubmit="return false;">
        <div class="input-group">
          <input type="text" id="otp" name="otp" class="form-control" placeholder=" " required maxlength="6" pattern="\d{6}" autocomplete="one-time-code">
          <label for="otp" class="form-label">6-Digit Code</label>
        </div>
        <button type="submit" id="verifyButton" class="btn action-btn mt-3">Verify</button>
      </form>
       <div class="sub-link-container mt-4">
          <p>Didn't get a code? <a href="forgot_password.php">Request a new one</a>.</p>
      </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('verifyForm');
    const button = document.getElementById('verifyButton');
    const alertPlaceholder = document.getElementById('alertPlaceholder');

    function showAlert(message, type = 'warning') {
        alertPlaceholder.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Verifying...';
        
        try {
            const formData = new FormData(this);
            const response = await fetch('verify_reset_otp.php', { method: 'POST', body: formData });
            
            // This is the crucial part that defines the 'data' variable
            const data = await response.json();

            if (data.status === 'success') {
                // If verification is successful, redirect to the final step
                window.location.href = 'reset_password.php';
            } else {
                // Otherwise, show the error message from the server
                showAlert(data.message, 'danger');
            }
        } catch (error) {
            showAlert('An unexpected error occurred. Please try again.', 'danger');
        } finally {
            button.disabled = false;
            button.innerHTML = 'Verify';
        }
    });
});
</script>
</body>
</html>