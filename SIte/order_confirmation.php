<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link  href="https://fonts.googleapis.com/css?family=Kaushan+Script|Montserrat:400,600,500,700&amp;subset=cyrillic-ext"
        rel="stylesheet">
    <link href="nav.css" rel="stylesheet">
    <style>

body {
            font-family: "Montserrat", sans-serif;
            margin: 0;
           
        }
       /* Customize card header */
.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

/* Style card body */
.card-body {
    padding: 20px;
}

/* Style card title */
.card-title {
    font-size: 1.2rem;
    font-weight: bold;
}

/* Style card text */
.card-text {
    margin-bottom: 10px;
}

/* Style card footer */
.card-footer {
    background-color: #f8f9fa;
    border-top: 1px solid #dee2e6;
}

/* Style Cancel Order button */
.btn-danger {
    color: #fff;
    background-color: #dc3545;
    border-color: #dc3545;
}

.btn-danger:hover {
    color: #fff;
    background-color: #c82333;
    border-color: #bd2130;
}

@media (max-width: 768px) {
.image img{
    width:170px;
    margin-bottom:30px;
}

.card-text {
    margin-bottom: 10px;
    font-size:14px;
}
.card-title {
    font-size: 16px;
    font-weight: bold;
}
.card-footer h6 {
    
    font-size: 12px;
}
 .navbar-container{
    width:110% !important;
        margin-left:-20px
    }
    }
    .navbar-container{
        margin-bottom:30px;
        margin-top:-65px;
        min-width:102% !important;
        margin-left:-20px !important
    }

    </style>
</head>
<body>

<div class="navbar-container" id="navbar-container"></div>
<div class="container mt-5">
    <h2 class="text-center mb-4">Your Orders</h2>
    <div class="row">
        <?php
        // Include database connection file
        session_start();
        include('connection.php');

        // Fetch orders for the logged-in user
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$userId]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($orders) {
                foreach ($orders as $order) {
                    $orderId = $order['id'];
                    $productId = $order['product_id'];
                    $quantity = $order['quantity'];
                    $color=$order['color'];
                    $size=$order['size'];
                    $totalAmount = $order['total_amount'];
                    $orderStatus = $order['order_status'];
                    $orderDate = $order['created_at'];
                    $orderId=$order['order_id'];
                    $paymentId=$order['payment_id'];

                    $dateOnly = date('Y-m-d', strtotime($orderDate));

                    // Retrieve product details based on product_id
                    $stmtProduct = $pdo->prepare("SELECT * FROM products WHERE ID = ?");
                    $stmtProduct->execute([$productId]);
                    $product = $stmtProduct->fetch(PDO::FETCH_ASSOC);

                    if ($product) {
                        $productName = $product['PRODUCT_NAME'];
                        $productDescription = $product['DESCRIPTION'];
                        $productPrice = $product['PRICE'];
                        
                        $imageArray = explode(',', $product['IMAGE']);

                        // Get the first image file location
                        $productImage = trim($imageArray[0]); // Trim to remove any leading or trailing spaces

                        // Determine which button to display based on order status
                        // $buttonText = $orderStatus === 'Delivered' ? 'Return Order' : 'Cancel Order';
                        $buttonClass = $orderStatus === 'Delivered' ? 'btn-warning' : 'btn-warning';

                        // Display order card
                        echo "<div class='col-md-6 mb-4'>";
                        echo "<div class='card'>";
                        echo "<div class='card-header'>Order Placed: $dateOnly</div>";
                        echo "<div class='card-body'>";
                        echo "<div class='row'>";
                        echo "<div class='col-md-4 image d-flex justify-content-center align-items-center'>";
                        echo "<img src='$productImage' class='img-fluid'>";
                        echo "</div>";
                        echo "<div class='col-md-8'>";
                        echo "<h5 class='card-title'>Order ID: $orderId</h5>";
                        echo "<h5 class='card-title'>$productName</h5>";
                        echo "<p class='card-text'>Quantity: $quantity</p>";
                        echo "<p class='card-text'>Color: $color</p>";
                        echo "<p class='card-text'>Size: $size</p>";
                        echo "<p class='card-text'>Total: $totalAmount</p>";
                        echo "<p class='card-text'>Order Status: $orderStatus</p>";
                        echo "<p class='card-text'>Payment ID: $paymentId</p>";
                        
                        echo "</div>";
                        echo "</div>";
                        echo "</div>";
                        echo "<div class='card-footer text-muted'>";
                        echo "<h6>'Contact support to Cancel/Return the order'</h6>";
                        echo "</div>";
                        echo "</div>";
                        echo "</div>";
                    }
                }
            } else {
                echo '<p class="text-muted">No orders found.</p>';
            }
        } else {
            echo '<p class="text-muted">User ID not found. Please log in.</p>';
        }
        ?>
    </div>
</div>


<script>
    // JavaScript function to cancel an order
    function cancelOrder(orderId) {
        if (confirm('Are you sure you want to cancel this order?')) {
            // Send AJAX request to cancel order
            // Example: fetch('cancel_order.php?order_id=' + orderId);
            alert('Order cancelled successfully.');
            window.location.reload(); // Reload the page after cancelling the order
        }
    }

    // JavaScript function to initiate return for a delivered order
    function initiateReturn(orderId) {
        if (confirm('Are you sure you want to initiate a return for this order?')) {
            // Send AJAX request to initiate return
            // Example: fetch('initiate_return.php?order_id=' + orderId);
            alert('Return initiated successfully.');
            window.location.reload(); // Reload the page after initiating return
        }
    }
</script>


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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
</body>
</html>

