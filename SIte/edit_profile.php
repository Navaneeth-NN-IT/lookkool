<?php
session_start();

// Include database connection file
require_once 'connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Retrieve user details from the database
$user_id = $_SESSION['user_id'];

try {
    // Prepare SQL statement to select user data based on user ID
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if user exists
    if (!$user) {
        throw new Exception("User not found");
    }

    // Extract user details from the database result
    $userFirstName = $user['NAME'];
    $userAddress = $user['ADDRESS'];
    $userCity = $user['CITY'];
    $userState = $user['STATE'];
    $pinCode = $user['PINCODE'];
    $userPhoneNumber = $user['PHONE_NUMBER'];
} catch (Exception $e) {
    // Handle database query errors
    echo "Error: " . $e->getMessage();
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve updated profile information from the form
    $address = $_POST['address'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $phone_number = $_POST['phone_number'];
    $pincode=$_POST['pincode'];

    // Update user information in the database
    try {
        $stmt = $pdo->prepare("UPDATE users SET ADDRESS = ?, CITY = ?, STATE = ?, PHONE_NUMBER = ?, PINCODE=? WHERE id = ?");
        $stmt->execute([$address, $city, $state, $phone_number,$pincode, $user_id]);

        // Redirect to profile page after successful update
        header("Location: profile.php");
        exit;
    } catch (Exception $e) {
        // Handle database update errors
        echo "Error updating profile: " . $e->getMessage();
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="nav.css">
    <style>
        /* Reset CSS */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Roboto", sans-serif;
            background-color: #fff;
        }

        /* Container for edit profile */
        .edit-profile-container {
            max-width: 600px;
            margin: 50px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        /* Form styling */
        form {
            margin-top: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }

        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .btn-primary {
            background-color: #007bff;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-primary:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div id="navbar-container"></div>
    <div class="edit-profile-container">
        <h2>Edit Profile</h2>
        <form action="" method="post">
            <label for="address">Address</label>
            <input type="text" id="address" name="address" value="<?php echo $userAddress; ?>" required>

            <label for="city">City</label>
            <input type="text" id="city" name="city" value="<?php echo $userCity; ?>" required>

            <label for="state">State</label>
            <input type="text" id="state" name="state" value="<?php echo $userState; ?>" required>

            <label for="state">Pincode</label>
            <input type="text" id="pincode" name="pincode" value="<?php echo $pinCode; ?>" required>

            <label for="phone_number">Phone Number</label>
            <input type="text" id="phone_number" name="phone_number" value="<?php echo $userPhoneNumber; ?>" required>

            <button type="submit" class="btn-primary">Save Changes</button>
        </form>
    </div>

  
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        var navbarContainer = document.getElementById("navbar-container");
        fetch('navbar.html')
            .then(response => response.text())
            .then(data => {
                navbarContainer.innerHTML = data;
                // Execute any JavaScript code from the navbar.html file
                // This could include event listeners or other interactive features
                const hamburgerIcon = navbarContainer.querySelector('.hamburger-icon');
                const closeIcon = navbarContainer.querySelector('.close-icon');
                const navMenu = navbarContainer.querySelector('.nav');

                hamburgerIcon.addEventListener('click', function() {
                    navMenu.classList.toggle('active');
                    hamburgerIcon.style.display = 'none';
                    closeIcon.style.display = 'block';
                });

                closeIcon.addEventListener('click', function() {
                    navMenu.classList.remove('active');
                    hamburgerIcon.style.display = 'block';
                    closeIcon.style.display = 'none';
                });
            })
            .catch(error => {
                console.error('Error fetching navbar:', error);
            });
    });
</script>
</body>
</html>
