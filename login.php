<?php
// login.php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If the user is already logged in, redirect them away from the login page
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// --- NEW PART: CAPTURE THE REDIRECT URL FROM THE QUERY STRING ---
$redirect_url = ''; 
// Check if a redirect_url was passed by auth_check.php and sanitize it for the HTML 'value' attribute.
if (isset($_GET['redirect_url'])) {
    $redirect_url = htmlspecialchars($_GET['redirect_url']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
  <style>
      :root {
        --theme-color: #470B49;
        --light-text: #f8f9fa;
        --dark-text: #343a40;
        --border-color: #ced4da;
      }
      html, body { height: 100%; font-family: 'Poppins', sans-serif; font-weight: 400; margin: 0; padding: 0; }
      body { display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; }
      body::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(71, 11, 73, 0.85), rgba(0, 0, 0, 0.9)); z-index: 1; }
      .login-container { display: flex; position: relative; z-index: 2; width: 100%; max-width: 900px; min-height: 550px; background-color: #fff; border-radius: 20px; box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4); overflow: hidden; animation: fadeInSlideUp 0.8s ease-out forwards; }
      @keyframes fadeInSlideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
      .login-info { flex: 1; background-color: var(--theme-color); color: var(--light-text); padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
      .login-info h2 { font-family: 'Poppins', sans-serif; font-size: 2.5rem; margin-bottom: 20px; font-weight: 700; }
      .login-info p { font-weight: 300 !important; font-size: 1.1rem; line-height: 1.6; opacity: 0.9; }
      .login-form { flex: 1; padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; }
      .login-form h3 { font-family: 'Poppins', sans-serif; color: var(--theme-color); text-align: center; margin-bottom: 2.5rem; font-size: 2.2rem; font-weight: 700; }
      .input-group { position: relative; margin-bottom: 2rem; }
      .form-control { border: none; border-bottom: 2px solid var(--border-color); border-radius: 0; padding: 10px 0; background: transparent; font-size: 1rem; transition: border-color 0.3s ease; }
      .form-control:focus { box-shadow: none; border-color: var(--theme-color); }
      .form-label { position: absolute; top: 10px; left: 0; font-size: 1rem; color: #6c757d; pointer-events: none; transition: all 0.3s ease; }
      .form-control:focus ~ .form-label, .form-control:not(:placeholder-shown) ~ .form-label { top: -15px; font-size: 0.8rem; color: var(--theme-color); }
      #togglePassword { position: absolute; top: 50%; right: 0; transform: translateY(-50%); cursor: pointer; color: #6c757d; transition: color 0.3s ease; }
      #togglePassword:hover { color: var(--theme-color); }
      .login-btn { background: var(--theme-color); color: white; border: none; border-radius: 50px; padding: 12px 0; font-weight: 500; font-size: 1.1rem; letter-spacing: 1px; width: 100%; transition: transform 0.2s ease, box-shadow 0.2s ease; }
      .login-btn:hover { color: white; transform: translateY(-3px); box-shadow: 0 8px 15px rgba(71, 11, 73, 0.3); }
      .guest-link { display: block; text-align: center; color: var(--dark-text); text-decoration: none; font-weight: 500; transition: color 0.2s ease-in-out; }
      .guest-link:hover { color: var(--theme-color); text-decoration: underline; }
      .login-links p { margin-bottom: 0.5rem; color: var(--dark-text); }
      .login-links a { color: var(--theme-color); text-decoration: none; font-weight: 500; transition: opacity 0.2s ease; }
      .login-links a:hover { opacity: 0.8; }
      #alertPlaceholder .alert { border-radius: 10px; }

      /* === RESPONSIVE FIXES === */
      @media (max-width: 991px) { 
        body { 
            overflow-y: auto;       /* Allow scrolling */
            align-items: center;    /* Vertically center the content */
            padding: 40px 0;        /* Add padding so it's not glued to the top/bottom edges */
        } 
        
        .login-container { 
            flex-direction: column; 
            max-width: 450px;
            min-height: auto; 
            box-shadow: none;
            margin: 0 15px; /* Use margin for horizontal spacing only */
            border-radius: 10px;
        } 
        
        .login-info { 
            display: none; 
        } 

        .login-form { 
            padding: 30px 25px;
        } 
        .login-form h3 { 
            font-size: 1.8rem;
            margin-bottom: 2rem;
        } 
      }
</style>
</head>
<body>

<main class="login-container">
    <div class="login-info">
      <h2>Welcome Back</h2>
      <p>Enter your credentials to access your account and continue your stylish journey with us.</p>
    </div>
    <div class="login-form">
      <div id="alertPlaceholder"></div>
      <h3>Login</h3>
      
      <form onsubmit="return false;">
        <div class="input-group">
          <input type="email" id="loginEmail" class="form-control" placeholder=" " required>
          <label for="loginEmail" class="form-label">Email Address</label>
        </div>
        <div class="input-group">
          <input type="password" id="loginPassword" class="form-control" placeholder=" " required>
          <label for="loginPassword" class="form-label">Password</label>
          <i class="fas fa-eye" id="togglePassword"></i>
        </div>
        
        <!-- This hidden input now correctly receives the value from the PHP variable at the top -->
        <input type="hidden" id="redirectUrlField" value="<?php echo $redirect_url; ?>">

        <button type="button" id="loginButton" class="btn login-btn mt-3">Login</button>
      </form>
      
      <div class="text-center my-3">
          <span class="text-muted">or</span>
      </div>
      <a href="index.php" class="guest-link">Continue as a Guest →</a>

      <div class="login-links text-center mt-4">
        <p>Don't have an account? <a href="signup.php">Sign Up</a></p>
        <p><a href="forgot_password.php">Forgot Password?</a></p>
      </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>

<script>
// Your existing JavaScript does not need any changes.
// It already correctly reads the 'redirectUrlField' value and sends it.
document.addEventListener('DOMContentLoaded', function() {
    const loginButton = document.getElementById('loginButton');
    const togglePassword = document.getElementById('togglePassword');
    const passwordField = document.getElementById('loginPassword');
    const emailField = document.getElementById('loginEmail');
    const alertPlaceholder = document.getElementById('alertPlaceholder');
    // --- THIS FIELD IS NOW POPULATED BY PHP ---
    const redirectField = document.getElementById('redirectUrlField');

    function showAlert(message, type) {
        alertPlaceholder.innerHTML = '';
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.role = 'alert';
        alertDiv.innerHTML = `<span>${message}</span><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>`;
        alertPlaceholder.appendChild(alertDiv);
    }

    function handleLogin() {
        const email = emailField.value.trim();
        const password = passwordField.value.trim();
        // The redirectUrl is now correctly read from the hidden field, which was populated by PHP
        const redirectUrl = redirectField.value.trim();

        if (!email || !password) {
            showAlert('Please enter both email and password.', 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('email', email);
        formData.append('password', password);
        // Add the redirect URL to the form data if it exists
        if (redirectUrl) {
            formData.append('redirect_url', redirectUrl);
        }

        fetch('login_process.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // The backend will now provide the 'redirect' URL.
                window.location.href = data.redirect || 'index.php';
            } else {
                showAlert(data.message || 'Invalid credentials. Please try again.', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('An error occurred. Please try again later.', 'danger');
        });
    }

    loginButton.addEventListener('click', handleLogin);
    togglePassword.addEventListener('click', function() {
        const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordField.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });

    passwordField.addEventListener('keydown', function(event) { if (event.key === 'Enter') { handleLogin(); } });
    emailField.addEventListener('keydown', function(event) { if (event.key === 'Enter') { handleLogin(); } });
});
</script>
</body>
</html>