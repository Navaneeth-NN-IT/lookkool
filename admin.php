<?php
session_start();

// Set session timeout to 30 minutes
$timeout = 18000; // 30 minutes in seconds

// Check if the timeout field exists
if (isset($_SESSION['timeout'])) {
    // Calculate the session's lifetime
    $duration = time() - (int)$_SESSION['timeout'];
    if ($duration > $timeout) {
        // Destroy the session and redirect to login page
        session_unset();
        session_destroy();
        header("Location: admin.php");
        exit();
    }
}


define('IS_ADMIN_PATH', true);

// Update the timeout field with the current time
$_SESSION['timeout'] = time();

// Check if the password is submitted
if (isset($_POST['password'])) {
    if ($_POST['password'] === 'lookkool@123') {
        $_SESSION['admin_logged_in'] = true;
    } else {
        $error = "Incorrect password. Please try again.";
    }
}

// If not logged in, show the password form
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header text-center">
                            Admin Login
                        </div>
                        <div class="card-body">
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>
                            <form method="post">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Login</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Set default section to 'dashboard' if no section is selected
$section = isset($_GET['section']) ? $_GET['section'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Look Kool, Coimbatore</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    
    <!-- CSS LIBRARIES -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- THE CSS FIX: Add jQuery UI stylesheet -->
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    
    <style>
        /* Sidebar */
        .sidebar {
            height: 100vh;
            width: 250px;
            background-color: #343a40;
            position: fixed;
            top: 0;
            left: 0;
            padding-top: 20px;
        }

        .sidebar a {
            color: white;
            padding: 15px;
            text-decoration: none;
            display: block;
            font-size: 16px;
        }

        .sidebar a:hover {
            background-color: #575757;
        }

        .sidebar .active {
            background-color: #007bff;
        }

        /* Content */
        .content {
            margin-left: 250px;
            padding: 20px;
        }

        .header {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header .search-bar input {
            width: 300px;
            padding: 5px;
        }

        .main-title {
            font-size: 24px;
            font-weight: bold;
        }

        .card {
            margin-bottom: 20px;
        }

        .form-control {
            width: 100%;
        }

        .table th, .table td {
            text-align: center;
        }

        .btn-primary {
            margin: 10px;
        }

        /* Hide sections by default */
        .section {
            display: none;
        }

        /* Notification badge */
        .notification-badge {
            font-size: 12px;
            padding: 4px 8px;
            display: none; /* Hidden initially */
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <h2 class="text-white text-center">Look Kool Admin Panel</h2>
        <a href="admin.php?section=dashboard" class="sidebar-item <?php echo ($section == 'dashboard') ? 'active' : ''; ?>">Dashboard</a>
        <a href="admin.php?section=orders" class="sidebar-item <?php echo ($section == 'orders') ? 'active' : ''; ?>">Orders
            <!-- Notification badge will be here -->
        </a>
        <a href="admin.php?section=products" class="sidebar-item <?php echo ($section == 'products') ? 'active' : ''; ?>">Products</a>
        <a href="admin.php?section=add-product" class="sidebar-item <?php echo ($section == 'add-product') ? 'active' : ''; ?>">Add Product</a>
        <a href="admin.php?section=categories" class="sidebar-item <?php echo ($section == 'categories') ? 'active' : ''; ?>">Categories</a>
        <a href="admin.php?section=coupons" class="sidebar-item <?php echo ($section == 'coupons') ? 'active' : ''; ?>">Coupons</a>
        <a href="admin.php?section=marketing" class="sidebar-item <?php echo ($section == 'marketing') ? 'active' : ''; ?>">Marketing</a>
        <a href="admin.php?section=users" class="sidebar-item <?php echo ($section == 'users') ? 'active' : ''; ?>">Users</a>
        <a href="adminlogout.php" class="sidebar-item">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="content">
        <!-- Load the selected section dynamically -->
        <?php
            // Load the respective section
            switch ($section) {
                case 'dashboard': include('dashboard.php'); break;
                case 'orders': include('orders.php'); break;
                case 'products': include('products.php'); break;
                case 'add-product': include('add-product.php'); break;
                case 'coupons': include('coupons.php'); break;
                case 'categories': include('categories.php'); break;
                case 'marketing': include('marketing.php'); break;
                case 'users': include('users.php'); break;
                default:
                    echo '<h3>Welcome to the Admin Dashboard</h3>';
                    echo '<p>Please select a section from the sidebar.</p>';
                    break;
            }
        ?>
    </div>

    <!-- Notification Sound -->
    <audio id="notificationSound" src="audio/notification.mp3" preload="auto"></audio>

    <!-- JAVASCRIPT LIBRARIES (ORDER IS CRITICAL) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- THE JAVASCRIPT FIX: Add jQuery UI script -->
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.js"></script>

    <!-- YOUR EXISTING NOTIFICATION SCRIPT (UNCHANGED) -->
    <script>
        let isOrdersClicked = false; // Prevent sound if "Orders" is clicked

        // Initialize previousOrderCount from localStorage or default to 0
        let previousOrderCount = parseInt(localStorage.getItem('previousOrderCount')) || 0;

        // Function to check for new orders
        function checkNewOrders() {
            if (isOrdersClicked) {
                return; // Skip notification if "Orders" is clicked
            }

            $.ajax({
                url: 'check_new_orders.php',
                type: 'POST',
                dataType: 'json',
                success: function(response) {
                    const totalOrdersCount = response.total_orders_count;

                    // Play sound only if the total order count has increased
                    if (totalOrdersCount > previousOrderCount) {
                        const sound = document.getElementById('notificationSound');
                        sound.play();

                        // Show notification badge near "Orders"
                        const ordersLink = document.querySelector('.sidebar-item[href*="orders"]');
                        if (ordersLink) {
                            let badge = ordersLink.querySelector('.notification-badge');
                            if (!badge) {
                                badge = document.createElement('span');
                                badge.className = 'notification-badge badge bg-danger ms-2';
                                ordersLink.appendChild(badge);
                            }
                            badge.textContent = totalOrdersCount - previousOrderCount;
                            badge.style.display = 'inline';
                        }
                    }

                    // Update the previousOrderCount and save it to localStorage
                    previousOrderCount = totalOrdersCount;
                    localStorage.setItem('previousOrderCount', totalOrdersCount);
                },
                error: function() {
                    console.error('Failed to check for new orders.');
                }
            });
        }

        // Stop the notification sound when "Orders" is clicked
        function stopNotificationSound() {
            const sound = document.getElementById('notificationSound');
            sound.pause();
            sound.currentTime = 0; // Reset to the beginning
        }

        // Attach click event to "Orders" link
        document.querySelector('.sidebar-item[href*="orders"]').addEventListener('click', function() {
            stopNotificationSound();
            isOrdersClicked = true;

            // Hide the notification badge
            const ordersLink = document.querySelector('.sidebar-item[href*="orders"]');
            const badge = ordersLink.querySelector('.notification-badge');
            if (badge) {
                badge.style.display = 'none';
            }

            // Reset the flag after a period (e.g., 5 minutes)
            setTimeout(function() {
                isOrdersClicked = false;
            }, 300000);
        });

        // Start checking for new orders every 1 second
        setInterval(checkNewOrders, 1000);
    </script>
</body>
</html>