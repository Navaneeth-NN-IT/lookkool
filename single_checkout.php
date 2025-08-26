<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('connection.php');

// Redirect user to login page if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Check if the order has been completed
if (isset($_SESSION['order_completed']) && $_SESSION['order_completed'] === true) {
    // Redirect to the order confirmation page or any other page
    header("Location: index.php");
    exit;
}

// Check if a product ID is provided via GET parameter
if (!isset($_GET['productId'])) {
    echo 'Product not found';
    exit;
}

$productId = $_GET['productId'];

// Retrieve product details from the database based on product ID
$stmt = $pdo->prepare("SELECT * FROM products WHERE ID = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo 'Product not found';
    exit;
}

// Extract the first image from the comma-separated list
$images = explode(',', $product['IMAGE']);
$firstImage = trim($images[0]);

// Fetch user's address details from database
$stmtAddress = $pdo->prepare("SELECT ADDRESS, CITY, STATE, PINCODE, PHONE_NUMBER FROM users WHERE id = ?");
$stmtAddress->execute([$userId]);
$userAddress = $stmtAddress->fetch(PDO::FETCH_ASSOC);

if (!$userAddress) {
    header("Location: index.php");
    exit;
}

$fullAddress = "{$userAddress['ADDRESS']}, {$userAddress['CITY']}, {$userAddress['STATE']} - {$userAddress['PINCODE']}, Phone: {$userAddress['PHONE_NUMBER']}";

// Set default values for quantity and car model
$quantity = isset($_GET['quantity']) ? $_GET['quantity'] : 1; // Default value is 1

$selectedColor = isset($_GET['color']) ? $_GET['color'] : 'Not specified';
$selectedSize =  isset($_GET['size']) ? $_GET['size'] : 'Not specified';

// Calculate total amount
$productPrice = $product['PRICE'];
$totalAmount = $productPrice * $quantity;
$shippingCharges = 10;
$deliveryCharges = 50;

// Add extra charges if total amount is less than 999
if ($totalAmount < 999) {
    $totalAmount += ($shippingCharges + $deliveryCharges);
    $shippingChargesText = "₹10";
    $deliveryChargesText = "₹50";
} else {
    $shippingCharges = 0;
    $deliveryCharges = 0;
    $shippingChargesText = "Free";
    $deliveryChargesText = "Free";
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
     <link rel="preconnect" href="https://fonts.googleapis.com">
       <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: "Lora", serif;
            font-weight: 600;
            margin: 0;
        }

        .checkoutbox {
            max-width: 800px;
            margin: 60px auto;
            padding: 20px;
        }

        h1 {
            text-align: center;
            margin-bottom: 20px;
            font-size: 34px;
        }
.shipping-details h4{
    margin-left:0;
}
        .shipping-details {
            margin-bottom: 20px;
            margin-left:0;
        }

        .product-details {
            text-align: left;
            font-size: 14px;
            
        }
        .product-details p,h4{
            margin-left:30px;
            
        }

        .product {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 8px;
        }

        .product img {
            max-width: 150px;
            height: auto;
        }

        .product-info {
            flex: 1;
        }

        .product-info h4 {
            margin-bottom: 10px;
        }

        .product-info p {
            margin-bottom: 10px;
            color: #000;
            font-weight:300;
        }

        .checkout-form {
            margin-top: 20px;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }

        .checkout-form label {
            display: block;
            margin-bottom: 8px;
        }

        .checkout-form button {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: #470B49;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 30px;
        }

        /* Preloader styles */
        #preloader {
            position: fixed;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            z-index: 9999;
            background: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #preloader img {
            width: 100px;
            height: 100px;
        }

        /* Media query for mobile view */
        @media (max-width: 768px) {
            .product {
                flex-direction: row;
                align-items: center;
            }

            .product img {
                max-width: 100px;
                height: auto;
            }

            .checkoutbox {
                max-width: 800px;
                margin: 50px auto;
                padding: 20px;
            }

            h1 {
                text-align: center;
                margin-bottom: 20px;
                font-size: 24px;
                font-weight: 700;
            }

            .shipping-details {
                margin-bottom: 20px;
                font-size: 14px;
            }

            .shipping-details h4 {
                font-size: 14px;
            }

            .product-details {
                text-align: left;
                font-size: 10px;
            }

            .product-info {
                text-align: left;
                margin-top: 10px;
            }
       .navbar-container{
        min-width:109% !important;
        margin-left:-20px !important;
    }
    }
    .navbar-container{
        width:102% !important;
        margin-left:-20px
    }
  
    </style>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>

<body>
    <div class="navbar-container" id="navbar-container"></div>
    <div class="container checkoutbox">
        <h1>Checkout</h1>

        <div class="shipping-details">
            <h4>Shipping Address</h4>
            <p><?php echo htmlspecialchars($fullAddress); ?></p>
        </div>

        <div class="product-details">
            <div class="product">
                <img src="<?php echo htmlspecialchars($firstImage); ?>" alt="Product Image">
                <div class="product-info">
                    <h4><?php echo htmlspecialchars($product['PRODUCT_NAME']); ?></h4>
                    
                    <p><b>Price:</b> &#x20B9;<?php echo number_format($product['PRICE'], 2); ?></p>
                    <p><b>Quantity:</b> <?php echo $quantity; ?></p>
                    
                    <p><b>Color:</b> <?php echo htmlspecialchars($selectedColor); ?></p>
                    <p><b>Size:</b> <?php echo htmlspecialchars($selectedSize); ?></p>
                    <p><b>Shipping Charges: </b><?php echo $shippingChargesText; ?></p>
                    <p><b>Delivery Charges: </b><?php echo $deliveryChargesText; ?></p>
                    <p><b>Total Amount:</b> &#x20B9;<?php echo number_format($totalAmount, 2); ?></p>
                </div>
            </div>
        </div>

        <form id="paymentForm" action="place_order.php" method="POST" class="checkout-form">
            <input type="hidden" name="productId" value="<?php echo htmlspecialchars($productId); ?>">
            <input type="hidden" name="quantity" value="<?php echo htmlspecialchars($quantity); ?>">
            <input type="hidden" name="totalAmount" value="<?php echo htmlspecialchars($totalAmount); ?>">
         
            <input type="hidden" name="color" value="<?php echo htmlspecialchars($selectedColor); ?>">
            <input type="hidden" name="size" value="<?php echo htmlspecialchars($selectedSize); ?>">
            <button id="rzp-button" type="button">Proceed to Payment</button>
        </form>

        <!-- Bootstrap Modal -->
        <div class="modal fade" id="processingModal" tabindex="-1" role="dialog" aria-labelledby="processingModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="processingModalLabel">Processing Your Order</h5>
                    </div>
                    <div class="modal-body">
                        Please wait, we are confirming your order...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('rzp-button').onclick = function(e) {
            e.preventDefault();
            var form = document.getElementById('paymentForm');
            var formData = new FormData(form);

            fetch('create_order.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok ' + response.statusText);
                }
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    alert(data.error);
                } else {
                    var options = {
                        "key": "rzp_test_sk8YF416YqOFEu",
                        "amount": data.amount,
                        "currency": data.currency,
                        "name": data.name,
                        "description": "Test Transaction",
                        "image": "images/payment.png",
                        "order_id": data.order_id,
                        "handler": function(response) {
                            // Show the modal
                            $('#processingModal').modal('show');

                            // Send payment details along with form data to place_order.php
                            var xhr = new XMLHttpRequest();
                            xhr.open("POST", "place_order.php", true);
                            xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                            xhr.onreadystatechange = function () {
                                if (xhr.readyState === 4 && xhr.status === 200) {
                                    // Handle the response from place_order.php
                                    var response = xhr.responseText;
                                    if (response.includes("Failed to")) {
                                        alert(response);
                                        $('#processingModal').modal('hide');
                                    } else {
                                        window.location.href = "order_confirmation.php";
                                    }
                                }
                            };
                            var params = "razorpay_payment_id=" + response.razorpay_payment_id +
                                         "&razorpay_order_id=" + response.razorpay_order_id +
                                         "&razorpay_signature=" + response.razorpay_signature +
                                         "&productId=" + encodeURIComponent(formData.get('productId')) +
                                         "&quantity=" + encodeURIComponent(formData.get('quantity')) +
                                         "&totalAmount=" + encodeURIComponent(formData.get('totalAmount')) +
                                         "&size=" + encodeURIComponent(formData.get('size')) +
                                         "&color=" + encodeURIComponent(formData.get('color'));
                            xhr.send(params);
                        },
                        "prefill": {
                            "name": data.name,
                            "email": data.email,
                            "contact": data.contact
                        },
                        "notes": {
                            "address": data.address
                        },
                        "theme": {
                            "color": "#470B49"
                        }
                    };
                    var rzp1 = new Razorpay(options);
                    rzp1.open();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        };

        document.addEventListener("DOMContentLoaded", function() {
            var navbarContainer = document.getElementById("navbar-container");
            fetch('navbar.html')
                .then(response => response.text())
                .then(data => {
                    navbarContainer.innerHTML = data;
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
    <!-- Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous">
    </script>

</body>
</html>
