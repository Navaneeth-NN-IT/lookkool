<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,600,500,700&amp;subset=cyrillic-ext" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <title>Document</title>
    <style>
           body, html {
        height: 100%;
      }
      body, html {
        height: 100%;
        font-family: "Poppins", sans-serif;
        font-weight: 700;
      }
      body {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: "Poppins", sans-serif;
        background: url('images/login.jpg') !important;
        background-size: cover !important;
        background-repeat: no-repeat;
        font-size: 12px;
        overflow-x: hidden; /* Prevents overflow from the pseudo-element */
      }

      body::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.6); /* Adjust the opacity as needed */
        z-index: 1; /* Ensure the overlay is above the background image */
      }
      .card-registration {
        border-radius: 15px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        z-index: 999;
        height:95%;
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
        font-size: 12px;
      }
      .login-link {
        text-align: center;
      }
     

      @media (max-width: 960px) {

        .form-control {
        font-size: 12px;
      }
      body {
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: "Poppins", sans-serif;
        background-color: #fff; 
        background-color: #3ABB83; 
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
                    <h3 class="fw-normal mb-5 text-center">SIGN UP</h3>
                    <form method="GET" action="otp.php" onsubmit="return validateForm()">
                        <div class="mb-4">
                            <input type="text" id="name" name="name" class="form-control form-control-lg" placeholder="Name" required>
                        </div>
                        <div class="mb-4">
                            <input type="password" id="password" name="password" class="form-control form-control-lg" placeholder="Create Password" required>
                        </div>
                        <div class="mb-4">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control form-control-lg" placeholder="Confirm Password" required>
                        </div>
                        <div class="mb-4">
                            <input type="text" id="address" name="address" class="form-control form-control-lg" placeholder="Residential Address" required>
                        </div>
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <input type="text" id="city" name="city" class="form-control form-control-lg" placeholder="City" required>
                            </div>
                            <div class="col-md-6">
                                <input type="text" id="pincode" name="pincode" class="form-control form-control-lg" placeholder="Pin Code" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <select name="state" id="state" class="form-control form-control-lg" required>
                                <option value="" disabled selected>Select State</option>
                               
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
                            </select>
                        </div>
                        <div class="row mb-4">
                            <div class="col-md-5 mb-3">
                                <select name="country_code" id="country_code" class="form-control form-control-lg" required>
                                    <option value="" disabled selected>Select Country Code</option>
                                    <option value="+91">India (+91)</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <input type="text" name="phone_number" id="phone_number" class="form-control form-control-lg" placeholder="Phone Number" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <input type="email" id="email" name="email" class="form-control form-control-lg" placeholder="Your Email (*verification needed)" required>
                        </div>
                        <div class="form-check d-flex justify-content-start mb-4">
                            <input class="form-check-input me-3" type="checkbox" value="" id="form2Example3c" required>
                            <label class="form-check-label" for="form2Example3c">
                                I do accept the <a href="privacy.html" class="text-dark"><u>Terms and Conditions</u></a> of your site.
                            </label>
                        </div>
                        <button type="submit" id="registerButton" name="register" class="btn btn-light btn-lg d-block w-100">Register</button>
                        <div class="login-link mt-3">
                            <p>Already have an account? <a href="login.php" class="text-decoration-none">Login</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function validateForm() {
        var password = document.getElementById("password").value;
        var confirm_password = document.getElementById("confirm_password").value;
        var phone_number = document.getElementById("phone_number").value;
        var email = document.getElementById("email").value;
        var pincode=document.getElementById("pincode").value;

        // Check if password and confirm password match
        if (password !== confirm_password) {
            alert("Passwords do not match");
            return false;
        }
        if (pincode.length !== 6) {
    alert("Pincode should contain exactly 6 digits.");
    return false;
}

        // Check if phone number has exactly 10 digits
        if (phone_number.length !== 10 || isNaN(phone_number)) {

            alert("Phone number must contain exactly 10 digits");
            return false;
        }

        // Check if email is in a valid format
        var email_pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!email_pattern.test(email)) {
            alert("Please enter a valid email address");
            return false;
        }

        // All validations passed
        return true;
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
</body>
</html>
