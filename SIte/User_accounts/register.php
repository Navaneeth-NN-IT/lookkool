<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration</title>

    <!-- Bootstrap CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.4/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Kaushan+Script|Montserrat:400,600,500,700&amp;subset=cyrillic-ext" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css" integrity="sha512-sMXtMNL1zRzolHYKEujM2AqCLUR9F2C4/05cdbxjjLSRvMQIciEPCQZo++nk7go3BtSuK9kfa/s+a4f4i5pLkw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" integrity="sha512-tS3S5qG0BlhnQROyJXvNjeEM4UpMXHrQfTGmbQ1gKmelCxlSEBUaxhRBj/EFTzpbP4RVSrpEikbmdJobCvhE3g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <!-- Custom CSS -->
    <style>
        body {
            font-family: 'Arial', sans-serif;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php
        // Include your database connection
        include('connection.php');

        // Function to check if a phone number exists in the database
        function isPhoneNumberExists($phone_number, $pdo) {
            $sql = "SELECT COUNT(*) FROM users WHERE PHONE_NUMBER = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$phone_number]);
            $count = $stmt->fetchColumn();
            return ($count > 0); // Return true if phone number exists
        }

        // Function to check if an email exists in the database
        function isEmailExists($email, $pdo) {
            $sql = "SELECT COUNT(*) FROM users WHERE EMAIL = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email]);
            $count = $stmt->fetchColumn();
            return ($count > 0); // Return true if email exists
        }

        // Example usage:
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
            // Retrieve form data
            $name = $_POST['name'];
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $address = $_POSTT['address'];
            $city = $_POST['city'];
            $pincode = $_POST['pincode'];
            $state = $_POST['state'];
            $country_code = $_POST['country_code'];
            $phone_number = $_POST['phone_number'];
            $email = $_POST['email'];

            // Check if phone number or email already exists
            if (isPhoneNumberExists($phone_number, $pdo)) {
                // Phone number already exists
                echo '<div class="alert alert-danger" role="alert">Phone number already exists. Please <a href="login.php">login</a>.</div>';
                echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 2000);</script>';
                exit; // Stop further execution
            }

            if (isEmailExists($email, $pdo)) {
                // Email already exists
                echo '<div class="alert alert-danger" role="alert">Email already exists. Please <a href="login.php">login</a>.</div>';
                echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 2000);</script>';
                exit; // Stop further execution
            }

            // Proceed with inserting user data into the database
            $sql = "INSERT INTO users (NAME, PASSWORD, ADDRESS, CITY, PINCODE, STATE, COUNTRY_CODE, PHONE_NUMBER, EMAIL) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            try {
                $stmt = $pdo->prepare($sql);
                $result = $stmt->execute([$name, $password, $address, $city, $pincode, $state, $country_code, $phone_number, $email]);

                if ($result) {
                    // Account created successfully
                    echo '<div class="alert alert-success" role="alert">Account created successfully. Redirecting to <a href="index.php">home page</a>...</div>';
                    echo '<script>setTimeout(function() { window.location.href = "index.php"; }, 2000);</script>';
                } else {
                    // Error inserting user data
                    echo '<div class="alert alert-danger" role="alert">Error: User registration failed.</div>';
                }
            } catch (PDOException $e) {
                // Database error
                echo '<div class="alert alert-danger" role="alert">Database Error: ' . $e->getMessage() . '</div>';
            }
        }
        ?>
    </div>

    <!-- Bootstrap JS and other scripts (usually placed at the end of the body) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.4/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.1.3/owl.carousel.min.js" integrity="sha512-soEBKBfInJjy3xOUkhkhuJFD4fTE1MW9av3ktrcdU3j8Fa6pNtk5IhY9txY3UNVCbIdonyicOoAOGlWKXrONKA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" integrity="sha384-IQsoLXl5PILFhosVNubq5LC7Qb9DXgDA9i+tQ8Zj3iwWAwPtgFTxbJ8NT4GN1R8p" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js" integrity="sha384-cVKIPhGWiC2Al4u+LWgxfKTRIcfu0JTxR+EQDz/bgldoEyl4H0zUF0QKbrJ0EcQF" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>

</body>
</html>
