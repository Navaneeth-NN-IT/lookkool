<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,600,500,700&amp;subset=cyrillic-ext" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <title>Sign Up</title>
    <style>
        body {
            font-family: "Montserrat", sans-serif;
            background-color: #fff;
        }
        .card-registration {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-control {
            border: 1px solid #000;
            font-size: 14px;
        }
        .form-control::placeholder {
            font-size: 12px;
        }
        .form-check-input {
            width: 1.3em;
            height: 1.3em;
            margin-top: 0.25rem;
        }
        .login-link a {
            color: #000;
        }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card card-registration">
                <div class="card-body p-5">
                    <h3 class="fw-normal mb-5 text-center">Sign Up</h3>
                    <form method="POST" action="register.php" id="registrationForm">
                        <div id="registrationFields">
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" id="name" name="name" class="form-control form-control-lg" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Create Password</label>
                                <input type="password" id="password" name="password" class="form-control form-control-lg" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control form-control-lg" required>
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label">Residential Address</label>
                                <input type="text" id="address" name="address" class="form-control form-control-lg" required>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6 mb-3">
                                    <label for="city" class="form-label">City</label>
                                    <input type="text" id="city" name="city" class="form-control form-control-lg" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="pincode" class="form-label">Pin Code</label>
                                    <input type="text" id="pincode" name="pincode" class="form-control form-control-lg" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="state" class="form-label">State</label>
                                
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
                            <div class="row mb-3">
                                <div class="col-md-5 mb-3">
                                    <label for="country_code" class="form-label">Country Code</label>
                                    <select name="country_code" id="country_code" class="form-control form-control-lg" required>
                                        <option value="" disabled selected>Select Country Code</option>
                                        <option value="+91">India (+91)</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label for="phone_number" class="form-label">Phone Number</label>
                                    <input type="text" name="phone_number" id="phone_number" class="form-control form-control-lg" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Your Email</label>
                                <input type="email" id="email" name="email" class="form-control form-control-lg" required>
                            </div>
                            <div class="form-check d-flex justify-content-start mb-3">
                                <input class="form-check-input me-3" type="checkbox" value="" id="form2Example3c" required>
                                <label class="form-check-label" for="form2Example3c">
                                    I do accept the <a href="#" class="text-dark"><u>Terms and Conditions</u></a> of your site.
                                </label>
                            </div>
                            <button type="button" id="sendOtpButton" class="btn btn-primary btn-lg d-block w-100" onclick="sendOtp()">Send OTP</button>
                        </div>
                        <div id="otpFields" style="display:none;">
                            <div class="mb-3">
                                <label for="otp" class="form-label">Enter OTP</label>
                                <input type="text" id="otp" name="otp" class="form-control form-control-lg" required>
                            </div>
                            <button type="submit" id="verifyOtpButton" class="btn btn-primary btn-lg d-block w-100">Verify OTP</button>
                        </div>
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
    function sendOtp() {
        var email = document.getElementById("email").value;
        var phone_number = document.getElementById("phone_number").value;
        if (validateEmail(email) && validatePhoneNumber(phone_number)) {
            var xhr = new XMLHttpRequest();
            xhr.open("POST", "send_otp.php", true);
            xhr.setRequestHeader("Content-Type", "application/json");
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        alert("OTP sent to your email. Please check.");
                        document.getElementById("registrationFields").style.display = "none";
                        document.getElementById("otpFields").style.display = "block";
                    } else {
                        alert(response.message);
                    }
                }
            };
            var data = JSON.stringify({"email": email, "phone_number": phone_number});
            xhr.send(data);
        }
    }

    function validateEmail(email) {
        var email_pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!email_pattern.test(email)) {
            alert("Please enter a valid email address");
            return false;
        }
        return true;
    }

    function validatePhoneNumber(phone_number) {
        if (phone_number.length !== 10 || isNaN(phone_number)) {
            alert("Phone number must contain exactly 10 digits");
            return false;
        }
        return true;
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
</body>
</html>
