<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <title>Login</title>
    <style>
      body, html {
        height: 100%;
        font-family: "Lora", serif;
        font-weight: 600;
      }
      body {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
       
        background: url('images/background.jpg') !important;
        background-size: cover !important;
        background-repeat: no-repeat;
        font-size: 14px;
        overflow: hidden; /* Prevents overflow from the pseudo-element */
      }

      body::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        
        z-index: 1; /* Ensure the overlay is above the background image */
      }

      .card-registration {
        border-radius: 15px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.6);
        z-index: 2; /* Ensure the card is above the overlay */
      }
      .form-outline input.form-control {
        border: none;
        box-shadow: none;
      }
      .form-check-input {
        width: 1.3em;
        height: 1.3em;
        margin-top: 0.25rem;
      }
      .form-control {
        font-size: 16px;
      }
      .login-link {
        text-align: center;
      }
      .login-link a {
        color: #470B49;
      }
      h3{
        font-family: "Montserrat", sans-serif !important;
        font-weight: 700;
      }
      .login-btn{
          background-color:#470B49;
          color:white;
      }
       .login-btn:hover{
        
          color:white !important;
      }
      @media (max-width: 960px) {
        .form-control {
          font-size: 12px;
        }
        body {
          font-size: 10px;
        }
      }
    </style>
</head>
<body>
<div class="container">
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="card card-registration">
        <div class="card-body p-5">
          <h3 class="fw-normal mb-5 text-center">LOGIN</h3>
          <div class="mb-4">
            <input type="text" id="loginEmail" class="form-control form-control-lg" placeholder="Email">
          </div>
          <div class="mb-4">
            <input type="password" id="loginPassword" class="form-control form-control-lg" placeholder="Password">
          </div>
          <button type="button" id="loginButton" class="btn   w-100 login-btn">Login</button>
          <div class="login-link mt-3">
            <p>Don't have an account? <a href="signup.php" class="text-decoration-none">Sign Up</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loginButton = document.getElementById('loginButton');

    loginButton.addEventListener('click', function() {
        const email = document.getElementById('loginEmail').value;
        const password = document.getElementById('loginPassword').value;

        // Basic client-side validation
        if (!email || !password) {
            alert('Please enter both email and password.');
            return;
        }

        // Example AJAX request to handle login
        const formData = new FormData();
        formData.append('email', email);
        formData.append('password', password);

        fetch('login_process.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Redirect to home page upon successful login
                window.location.href = 'index.php';
            } else {
                alert('Invalid email or password. Please try again.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    });
});
</script>
</body>
</html>
