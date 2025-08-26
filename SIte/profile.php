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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile</title>
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,700&display=swap" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css?family=Kaushan+Script|Montserrat:400,600,500,700&amp;subset=cyrillic-ext"
        rel="stylesheet">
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
            font-family: "Montserrat", sans-serif;
            background-color: #fff;
        }

        /* Container for profile */
        .profile-container {
            max-width: 900px;
            margin: 50px auto;
            background-color: #fff;
            padding: 20px;
          
        }

        /* Profile header */
        .profile-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 20px;
            border-bottom: 1px solid #ddd;
            margin-bottom: 20px;
        }

        .profile-header h2 {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        .profile-header a {
            text-decoration: none;
            color: #007bff;
            transition: color 0.3s;
        }

        .profile-header a:hover {
            color: #0056b3;
        }

        /* Profile image */
        .profile-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            overflow: hidden;
        }

        .profile-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Profile details */
        .profile-details {
            margin-bottom: 20px;
        }

        .profile-details h3 {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }

        .profile-details p {
            font-size: 16px;
            color: #666;
            margin-bottom: 5px;
        }

        /* Profile actions */
        .profile-actions {
            text-align: center;
        }

        .profile-actions a {
            display: inline-block;
            margin: 0 10px;
            padding: 10px 20px;
            background-color: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .profile-actions a:hover {
            background-color: #0056b3;
        }
		/* Button style */
.btn1 {
    display: inline-block;
    padding: 10px 20px;
    background-color: #fff  !important; /* White background */
    color: #000 !important; /* Black text color */
    text-decoration: none;
    border: 2px solid #000; /* Black border */
    border-radius: 5px;
    transition: background-color 0.3s, color 0.3s, border-color 0.3s;
    cursor: pointer;
    font-size: 16px;
}

/* Hover effect for buttons */
.btn1:hover {
    background-color: #470B49!important; /* Green background on hover */
    color: #fff !important; /* White text color on hover */
    border-color: #470B49 !important; /* Green border on hover */
}

/* Primary button */
.btn-primary {
    border-color: #000; /* Black border for primary button */
}

.btn-primary:hover {
    background-color: #0056b3; /* Darker blue background on hover */
    border-color: #0056b3; /* Darker blue border on hover */
}

/* Secondary button */
.btn-secondary {
    border-color: #000; /* Black border for secondary button */
}

.btn-secondary:hover {
    background-color: #5a6268; /* Darker gray background on hover */
    border-color: #5a6268; /* Darker gray border on hover */
}

/* Danger button */
.btn-danger {
    border-color: #000; /* Black border for danger button */
}

.btn-danger:hover {
    background-color: #c82333; /* Darker red background on hover */
    border-color: #c82333; /* Darker red border on hover */
}
.profile-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 10px;
}

.btn1 {
  flex: 1;
}

@media screen and (max-width: 768px) {
  .profile-actions {
    flex-direction: column;
    align-items: center;
    margin-left: -10px;
  }

  .btn1 {
    flex: none;
    width: calc(100% - 0px);
  }
}

@media (max-width: 768px) {
    .btn1 {
    display: inline-block;
    padding: 10px 20px;
    background-color: #fff  !important; /* White background */
    color: #000 !important; /* Black text color */
    text-decoration: none;
    border: 2px solid #000; /* Black border */
    border-radius: 5px;
    transition: background-color 0.3s, color 0.3s, border-color 0.3s;
    cursor: pointer;
    font-size: 12px;
}

/* Hover effect for buttons */
.btn1:hover {
    background-color: #3abb83 !important; /* Green background on hover */
    color: #fff !important; /* White text color on hover */
    border-color: #3abb83 !important; /* Green border on hover */
}
.profile-container {
            width: 300px;
            margin: 50px auto;
            background-color: #fff;
            padding: 20px;
            display: flex;
  flex-direction: column;
  

          
        }
        .profile-image {
  margin: 20px auto; /* Center the image horizontally */
}

      

}
.navbar-container{
    margin-top:-60px;
}

    </style>
</head>
<body>
<div class="navbar-container" id="navbar-container"></div>
    <div class="profile-container">
        <div class="profile-header">
            <h2>User Profile</h2>
          
        </div>
        <!--<div class="profile-image">-->
        <!--    <img src="images/profile.jpg" alt="User Profile Picture">-->
        <!--</div>-->
        <div class="profile-details">
            <h3><?php echo $userFirstName; ?></h3>
            <p><strong>Address:</strong> <?php echo $userAddress; ?></p>
            <p><strong>City:</strong> <?php echo $userCity; ?></p>
            <p><strong>State:</strong> <?php echo $userState; ?></p>
            <p><strong>Pincode:</strong> <?php echo $pinCode; ?></p>
            <p><strong>Phone:</strong> <?php echo $userPhoneNumber; ?></p>
        </div>
        <div class="profile-actions">
		<a href="edit_profile.php" class="btn1 ">Edit Profile</a>
		<a href="order_confirmation.php" class="btn1 ">Your Orders</a>
		<a href="logout.php" class="btn1 ">Logout</a>

        </div>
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




 
     <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
</body>
</html>
