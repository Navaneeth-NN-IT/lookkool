<?php
// Redirect logged-in users away from the signup page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;400;500;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
      .signup-container { display: flex; position: relative; z-index: 2; width: 100%; max-width: 900px; min-height: 600px; background-color: #fff; border-radius: 20px; box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4); overflow: hidden; animation: fadeInSlideUp 0.8s ease-out forwards; }
      @keyframes fadeInSlideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
      .signup-info { flex: 1; background-color: var(--theme-color); color: var(--light-text); padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
      .signup-info h2 { font-family: 'Poppins', sans-serif; font-size: 2.5rem; margin-bottom: 20px; font-weight: 700; }
      .signup-info p { font-weight: 300 !important; font-size: 1.1rem; line-height: 1.6; opacity: 0.9; }
      .signup-form { flex: 1; padding: 40px; display: flex; flex-direction: column; justify-content: center; overflow-y: auto; }
      .signup-form h3 { font-family: 'Poppins', sans-serif; color: var(--theme-color); text-align: center; margin-bottom: 2rem; font-size: 2.2rem; font-weight: 700; }
      .form-step { transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out; }
      .input-group { position: relative; margin-bottom: 1.5rem; }
      .form-control { border: none; border-bottom: 2px solid var(--border-color); border-radius: 0; padding: 10px 0; background: transparent; font-size: 1rem; transition: border-color 0.3s ease; }
      .form-control:focus { box-shadow: none; border-color: var(--theme-color); }
      .form-label { position: absolute; top: 10px; left: 0; font-size: 1rem; color: #6c757d; pointer-events: none; transition: all 0.3s ease; }
      .form-control:focus ~ .form-label, .form-control:not(:placeholder-shown) ~ .form-label { top: -15px; font-size: 0.8rem; color: var(--theme-color); }
      select.form-control { color: #6c757d; }
      select.form-control:focus { color: var(--dark-text); }
      .password-toggle-icon { position: absolute; top: 50%; right: 0; transform: translateY(-50%); cursor: pointer; color: #6c757d; transition: color 0.3s ease; }
      .signup-btn { background: var(--theme-color); color: white; border: none; border-radius: 50px; padding: 12px 0; font-weight: 500; font-size: 1.1rem; letter-spacing: 1px; width: 100%; transition: transform 0.2s ease, box-shadow 0.2s ease; }
      .signup-btn:hover { color: white; transform: translateY(-3px); box-shadow: 0 8px 15px rgba(71, 11, 73, 0.3); }
      .login-link-container { text-align: center; margin-top: 1.5rem; }
      .login-link-container a { color: var(--theme-color); text-decoration: none; font-weight: 500; }
      #form-step-2 { display: none; }
      .previous-btn { background: none; border: none; color: var(--dark-text); font-weight: 500; cursor: pointer; margin-bottom: 1rem; display: flex; align-items: center; transition: color 0.2s ease; }
      .previous-btn:hover { color: var(--theme-color); }
      
      /* === RESPONSIVE FIXES FOR MOBILE === */
      @media (max-width: 991px) { 
        body { 
            overflow-y: auto;       /* Allow scrolling */
            align-items: center;    /* Vertically center the content */
            padding: 40px 0;        /* Add top/bottom space for small screens */
        } 
        
        .signup-container { 
            flex-direction: column; 
            max-width: 450px; 
            min-height: auto; 
            box-shadow: none;
            margin: 0 15px;
            border-radius: 10px;
        } 

        /* Hide the decorative info panel on mobile */
        .signup-info { 
            display: none; 
        }

        .signup-form { 
            padding: 30px 25px; 
            overflow-y: visible; /* Let the body handle scrolling */
        }

        .signup-form h3 {
            font-size: 1.8rem;
        }
      }
</style>
</head>
<body>

<main class="signup-container">
    <div class="signup-info">
      <h2>Create Your Account</h2>
      <p>Join our community to get the best of fashion delivered to your doorstep. It only takes a minute!</p>
    </div>

    <div class="signup-form">
      <div id="alertPlaceholder"></div>
      <h3>Sign Up</h3>
      
      <form id="signupForm" method="GET" action="otp.php" onsubmit="return validateFinalForm()">
        <div id="form-step-1" class="form-step">
            <!-- Step 1 fields... -->
            <div class="input-group"><input type="text" id="name" name="name" class="form-control" placeholder=" " required><label for="name" class="form-label">Full Name</label></div>
            <div class="input-group"><input type="tel" id="phone_number" name="phone_number" class="form-control" placeholder=" " required><label for="phone_number" class="form-label">10-Digit Mobile Number</label></div>
            <div class="input-group"><input type="email" id="email" name="email" class="form-control" placeholder=" " required><label for="email" class="form-label">Email Address (*verification needed)</label></div>
            <div class="input-group"><input type="password" id="password" name="password" class="form-control" placeholder=" " required><label for="password" class="form-label">Create Password</label><i class="fas fa-eye password-toggle-icon" id="togglePassword"></i></div>
            <div class="input-group"><input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder=" " required><label for="confirm_password" class="form-label">Confirm Password</label><i class="fas fa-eye password-toggle-icon" id="toggleConfirmPassword"></i></div>
            <button type="button" id="nextButton" class="btn signup-btn mt-3">Next</button>
        </div>

        <div id="form-step-2" class="form-step">
            <button type="button" id="prevButton" class="previous-btn"><i class="fas fa-arrow-left me-2"></i> Back</button>
            <!-- Step 2 fields... -->
            <div class="input-group"><input type="text" id="address" name="address" class="form-control" placeholder=" " required><label for="address" class="form-label">Street Address</label></div>
            <div class="input-group"><input type="text" id="city" name="city" class="form-control" placeholder=" " required><label for="city" class="form-label">City</label></div>
            <div class="input-group"><input type="text" id="pincode" name="pincode" class="form-control" placeholder=" " required><label for="pincode" class="form-label">Pincode</label></div>
            <div class="input-group"><select name="state" id="state" class="form-select" required><option value="" disabled selected>Select State</option>
            <option value="TN">Tamil Nadu</option>
                                <option value="AN">Andaman and Nicobar Islands</option>
                                <option value="AP">Andhra Pradesh</option>
                                <option value="AR">Arunachal Pradesh</option>
                                <option value="AS">Assam</option>
                                <option value="BR">Bihar</option>
                                <option value="CG">Chandigarh</option>
                                <option value="CH">Chhattisgarh</option>
                                <option value="DH">Dadra and Nagar Haveli</option>
                                <option value="DD">Daman and Diu</option>
                                <option value="DL">Delhi</option>
                                <option value="GA">Goa</option>
                                <option value="GJ">Gujarat</option>
                                <option value="HR">Haryana</option>
                                <option value="HP">Himachal Pradesh</option>
                                <option value="JK">Jammu and Kashmir</option>
                                <option value="JH">Jharkhand</option>
                                <option value="KA">Karnataka</option>
                                <option value="KL">Kerala</option>
                                <option value="LD">Lakshadweep</option>
                                <option value="MP">Madhya Pradesh</option>
                                <option value="MH">Maharashtra</option>
                                <option value="MN">Manipur</option>
                                <option value="ML">Meghalaya</option>
                                <option value="MZ">Mizoram</option>
                                <option value="NL">Nagaland</option>
                                <option value="OD">Odisha</option>
                                <option value="PY">Puducherry</option>
                                <option value="PB">Punjab</option>
                                <option value="RJ">Rajasthan</option>
                                <option value="SK">Sikkim</option>
                                <option value="TN">Tamil Nadu</option>
                                <option value="TS">Telangana</option>
                                <option value="TR">Tripura</option>
                                <option value="UK">Uttarakhand</option>
                                <option value="UP">Uttar Pradesh</option>
                                <option value="WB">West Bengal</option>
            
            
            </select></div>
            <input type="hidden" name="country_code" value="+91">
            <div class="form-check d-flex mb-4"><input class="form-check-input me-2" type="checkbox" id="terms" required><label class="form-check-label" for="terms">I accept the <a href="privacy.html" target="_blank" class="text-dark"><u>Terms and Conditions</u></a>.</label></div>
            <button type="submit" id="registerButton" class="btn signup-btn">Register</button>
        </div>
      </form>

      <div class="login-link-container"><p>Already have an account? <a href="login.php">Login</a></p></div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Element References ---
    const nextButton = document.getElementById('nextButton');
    const prevButton = document.getElementById('prevButton');
    const formStep1 = document.getElementById('form-step-1');
    const formStep2 = document.getElementById('form-step-2');
    const alertPlaceholder = document.getElementById('alertPlaceholder');

    // --- Alert Function (with auto-dismiss) ---
    function showAlert(message, type = 'warning') {
        alertPlaceholder.innerHTML = '';
        const wrapper = document.createElement('div');
        wrapper.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert"><span>${message}</span><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>`;
        alertPlaceholder.append(wrapper.firstChild);
        setTimeout(() => {
            const alert = bootstrap.Alert.getOrCreateInstance(alertPlaceholder.querySelector('.alert'));
            if(alert) { alert.close(); }
        }, 5000);
    }

    // --- Validation Functions ---
    function validateStep1() {
        // ... (this function remains the same as before)
        const email = document.getElementById("email").value;
        const phone = document.getElementById("phone_number").value;
        const password = document.getElementById("password").value;
        const confirm_password = document.getElementById("confirm_password").value;

        if (!document.getElementById("name").value) { showAlert('Please enter your name.'); return false; }
        if (!phone || phone.length !== 10 || isNaN(phone)) { showAlert("Mobile number must be 10 digits."); return false; }
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showAlert("Please enter a valid email address."); return false; }
        if (!password || password.length < 6) { showAlert('Password must be at least 6 characters long.'); return false; }
        if (password !== confirm_password) { showAlert("Passwords do not match."); return false; }
        return true;
    }

    function validateFinalForm() {
        // ... (this function also remains the same)
        if (!validateStep1()) return false;
        if (!document.getElementById("address").value) { showAlert('Please enter your address.'); return false; }
        if (!document.getElementById("city").value) { showAlert('Please enter your city.'); return false; }
        const pincode = document.getElementById("pincode").value;
        if (!pincode || pincode.length !== 6 || isNaN(pincode)) { showAlert("Pincode must be 6 digits."); return false; }
        if (!document.getElementById("state").value) { showAlert('Please select your state.'); return false; }
        if (!document.getElementById("terms").checked) { showAlert('You must accept the terms and conditions.'); return false; }
        return true;
    }

    // --- Password Toggle ---
    function setupPasswordToggle(toggleId, fieldId) {
        // ... (this function remains the same)
        const toggle = document.getElementById(toggleId);
        const field = document.getElementById(fieldId);
        if(toggle && field) {
            toggle.addEventListener('click', function() {
                const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
                field.setAttribute('type', type);
                this.classList.toggle('fa-eye-slash');
            });
        }
    }
    setupPasswordToggle('togglePassword', 'password');
    setupPasswordToggle('toggleConfirmPassword', 'confirm_password');

    // --- Event Listeners ---
    prevButton.addEventListener('click', function() {
        formStep2.style.display = 'none';
        formStep1.style.display = 'block';
    });

    // UPDATED: Next Button Logic with AJAX
    nextButton.addEventListener('click', async function() {
        // 1. Perform client-side validation first
        if (!validateStep1()) {
            return; // Stop if basic validation fails
        }

        // Show a loading state on the button
        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Checking...';

        // 2. Prepare data for the AJAX request
        const formData = new FormData();
        formData.append('email', document.getElementById('email').value);
        formData.append('phone_number', document.getElementById('phone_number').value);

        try {
            // 3. Send the request to the new PHP script
            const response = await fetch('check_user_existence.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            // 4. Handle the response
            if (data.status === 'success') {
                // If available, proceed to the next step
                formStep1.style.display = 'none';
                formStep2.style.display = 'block';
            } else {
                // If email/phone exists, show the error message from the server
                showAlert(data.message, 'danger');
            }
        } catch (error) {
            // Handle network or server errors
            console.error('Error:', error);
            showAlert('Could not connect to the server. Please try again later.', 'danger');
        } finally {
            // 5. Always restore the button to its normal state
            this.disabled = false;
            this.innerHTML = 'Next';
        }
    });
});
</script>
</body>
</html>