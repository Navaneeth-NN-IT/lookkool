<?php
// Start the session only if it's not already active
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        html{
            margin:0;
            padding:0;
            overflow-x: hidden;
        }

        /* Header Styling */
        .unique-header {
            width: 100%;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }

        .unique-header__inner {
            background-color: #470B49;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            padding: 10px 50px; /* Reduced padding for a sleeker look */
        }

        .unique-header__logo {
            display: flex; 
            align-items: center; 
        }

        .unique-header__logo img {
            width: 180px; /* Slightly smaller logo */
            height: auto;
        }

        /* Hamburger Icon */
        .hamburger-menu {
            display: none;
        }

        .hamburger-icon {
            font-size: 22px; /* Slightly smaller icon size */
            color: #fff;
            cursor: pointer;
            margin-right: 10px;
        }

        .close-icon {
            display: none;
            font-size: 22px;
            color: #fff;
            cursor: pointer;
            transition: opacity 0.3s ease, transform 0.3s ease;
            margin-right: 10px;
        }

        /* Navbar Styling */
        .unique-nav {
            display: flex;
            font-size: 14px; /* Smaller font size */
            text-transform: uppercase;
            margin-top: -10px;
        }

        .unique-nav__link {
            margin: 0 20px;
            position: relative;
            font-family: "Montserrat", sans-serif;
            color: #fff;
            text-decoration: none;
            padding: 10px 0;
            transition: color 0.2s linear, transform 0.3s ease;
        }

        .unique-nav__link:after {
            content: "";
            display: block;
            width: 0;
            height: 2px;
            background-color: #fff;
            position: absolute;
            bottom: 0;
            left: 50%;
            transition: width 0.3s ease, left 0.3s ease;
        }

        .unique-nav__link:hover {
            color: #f1f1f1; /* Slight color change on hover */
            transform: translateY(-2px); /* Small upward movement on hover */
        }

        .unique-nav__link:hover:after {
            width: 100%;
            left: 0;
        }

        .unique-navbar {
            background-color: #470B49;
            height: 80px; /* Reduced height */
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.2); /* Slight shadow for depth */
        }

        .navbar-container {
            text-decoration: none !important;
        }

        .navbar a {
            text-decoration: none !important;
        }

        /* Custom hover underline */
        .navbar a:hover {
            text-decoration: none !important; /* Ensure no default underline */
        }

        .unique-nav__link:hover {
            text-decoration: none !important;
        }

        @media (max-width: 768px) {
            .top-bar__content {
                font-size: 7px; /* Reduce font size for smaller screens */
            }

            .remove {
                display: none;
            }

            .unique-header__logo img {
                width: 120px;
                height: auto;
                margin-left: 0;
            }

            .unique-navbar {
                margin-top: -10px;
            }

            .hamburger-menu {
                display: block !important;
            }

            .close-icon {
                display: none;
            }

            .unique-nav {
                display: none;
                position: absolute;
                top: 14%;
                left: 0;
                width: 100%;
                background-color: #470B49;
                padding: 20px;
                z-index: 1000;
                transition: opacity 0.6s ease;
            }

            .open-nav,
            .close-nav {
                display: none;
            }

            .navigation {
                position: initial;
            }

            .nav-list {
                flex-direction: row;
                justify-content: flex-start;
            }

            .nav-link {
                margin-left: 1em;
                font-size: 1.7rem;
            }

            .unique-nav.active {
                display: block;
            }

            .unique-nav__link {
                display: block;
                margin-bottom: 10px;
                color: #fff;
                font-size: 16px;
                text-decoration: none;
            }
        }
    </style>
</head>
<body>

        <header class="unique-header unique-navbar">
            <div class="container-fluid">
                <div class="unique-header__inner">
                    <div class="unique-header__logo">
                        <img src="images1/Logo1.jpg" alt="Logo">
                    </div>

                    <div class="hamburger-menu">
                        <div class="hamburger-icon">
                            <i class="fa-solid fa-bars" style="color: #fff;"></i>
                        </div>
                        <div class="close-icon">
                            <i class="fa-solid fa-xmark" style="color: #fff;"></i>
                        </div>
                    </div>

                    <nav class="unique-nav">
                        <div class="mob">
                          <a class="unique-nav__link" href="index.php">Home</a>
                          <a class="unique-nav__link" href="index.php#shop">Shop</a>
                          <a class="unique-nav__link" href="index.php#contact">Contact</a>
                          <a class="unique-nav__link" href="cart.php">Cart</a>
                        </div>
                    </nav>
                </div>
            </div>
        </header>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const hamburgerIcon = document.querySelector('.hamburger-icon');
                const closeIcon = document.querySelector('.close-icon');
                const navMenu = document.querySelector('.unique-nav');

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
            });
        </script>

        <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
</body>
</html>
