<?php
// --- 1. SETUP & SECURITY CHECK ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Security check: Redirect if the user hasn't verified their OTP in this session.
if (!isset($_SESSION['otp_verified']) || $_SESSION['otp_verified'] !== true) {
    header('Location: forgot_password.php?error=verification_missing');
    exit();
}

// --- 2. AJAX PASSWORD UPDATE LOGIC ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include 'connection.php';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

    if (strlen($password) < 6) {
        $response['message'] = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $response['message'] = 'The new passwords do not match.';
    } else {
        // All checks passed, update the password in the database
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET PASSWORD = ? WHERE EMAIL = ?");
        
        // Use the email stored securely in the session
        if ($stmt->execute([$hashed_password, $_SESSION['reset_email']])) {
            $response = ['status' => 'success', 'message' => 'Password reset successfully!'];
            // Clean up all session data after a successful reset
            session_unset();
            session_destroy();
        } else {
            $response['message'] = 'Failed to update password. Please try again.';
        }
    }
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
    <title>Set New Password | Look Kool</title>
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
      .form-control { border: none; border-bottom: 2px solid var(--border-color); border-radius: 0; padding: 10px 0; background: transparent; font-size: 1rem; transition: border-color 0.3s ease; }
      .form-control:focus { box-shadow: none; border-color: var(--theme-color); }
      .form-label { position: absolute; top: 10px; left: 0; font-size: 1rem; color: #6c757d; pointer-events: none; transition: all 0.3s ease; }
      .form-control:focus ~ .form-label, .form-control:not(:placeholder-shown) ~ .form-label { top: -15px; font-size: 0.8rem; color: var(--theme-color); }
      .password-toggle-icon { position: absolute; top: 50%; right: 0; transform: translateY(-50%); cursor: pointer; color: #6c757d; }
      .action-btn { background: var(--theme-color); color: white; border: none; border-radius: 50px; padding: 12px 0; font-weight: 500; font-size: 1.1rem; letter-spacing: 1px; width: 100%; transition: transform 0.2s ease, box-shadow 0.2s ease; }
      .action-btn:hover { color: white; transform: translateY(-3px); box-shadow: 0 8px 15px rgba(71, 11, 73, 0.3); }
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
      <h2>Create a New Password</h2>
      <p>Your new password must be at least 6 characters long. Make it strong and memorable!</p>
    </div>
    <div class="reset-form-panel">
      <div id="alertPlaceholder"></div>
      <h3>Set New Password</h3>
      <form id="resetForm" onsubmit="return false;">
        <div class="input-group">
          <input type="password" id="password" name="password" class="form-control" placeholder=" " required>
          <label for="password" class="form-label">New Password</label>
          <i class="fas fa-eye password-toggle-icon" id="togglePassword"></i>
        </div>
        <div class="input-group">
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder=" " required>
          <label for="confirm_password" class="form-label">Confirm New Password</label>
          <i class="fas fa-eye password-toggle-icon" id="toggleConfirmPassword"></i>
        </div>
        <button type="submit" id="resetButton" class="btn action-btn mt-3">Reset Password</button>
      </form>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('resetForm');
    const button = document.getElementById('resetButton');
    const alertPlaceholder = document.getElementById('alertPlaceholder');

    function showAlert(message, type = 'warning') {
        alertPlaceholder.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Resetting...';
        
        try {
            const formData = new FormData(this);
            const response = await fetch('reset_password.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.status === 'success') {
                // On success, disable the form, show a success message, and redirect
                document.getElementById('password').disabled = true;
                document.getElementById('confirm_password').disabled = true;
                button.disabled = true;
                
                showAlert('Password reset successfully! Redirecting to login...', 'success');
                
                setTimeout(() => {
                    window.location.href = 'login.php?success=reset'; // Add a success param for the login page
                }, 3000); // Wait 3 seconds
            } else {
                showAlert(data.message, 'danger');
                button.disabled = false;
                button.innerHTML = 'Reset Password';
            }
        } catch (error) {
            showAlert('An unexpected error occurred. Please try again.', 'danger');
            button.disabled = false;
            button.innerHTML = 'Reset Password';
        }
    });

    // Password visibility toggles
    function setupPasswordToggle(toggleId, fieldId) {
        const toggle = document.getElementById(toggleId);
        const field = document.getElementById(fieldId);
        if(toggle && field) {
            toggle.addEventListener('click', function() {
                const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
                field.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        }
    }
    setupPasswordToggle('togglePassword', 'password');
    setupPasswordToggle('toggleConfirmPassword', 'confirm_password');
});
</script>
</body>
</html>