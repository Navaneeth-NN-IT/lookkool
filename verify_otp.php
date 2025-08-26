<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <title>Verify OTP</title>
    <style>
        body, html {
            height: 100%;
            font-family: "Roboto", sans-serif;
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
            overflow: hidden;
        }
        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }
        .card-registration {
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.6);
            z-index: 2;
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
        h3 {
            font-family: "Montserrat", sans-serif !important;
            font-weight: 700;
        }
        .login-btn {
            background-color: #470B49;
            color: white;
        }
        .login-btn:hover {
            color: white !important;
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
                    <h3 class="fw-normal mb-5 text-center">Verify OTP</h3>
                    <div class="mb-4">
                        <input type="text" id="otp" class="form-control form-control-lg" placeholder="Enter OTP">
                    </div>
                    <button type="button" id="verifyButton" class="btn w-100 login-btn">Verify OTP</button>
                    <div class="login-link mt-3">
                        <p>Didn't receive the OTP? <a href="forgot_password.php" class="text-decoration-none">Resend OTP</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const verifyButton = document.getElementById('verifyButton');

    verifyButton.addEventListener('click', function() {
        const otp = document.getElementById('otp').value;

        if (!otp) {
            alert('Please enter the OTP.');
            return;
        }

        const formData = new FormData();
        formData.append('otp', otp);

        fetch('verify_otp_process.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'reset_password.php';
            } else {
                alert(data.message || 'Invalid OTP. Please try again.');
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
