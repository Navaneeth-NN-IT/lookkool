<?php
session_start();
include('connection.php');

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // User is not logged in, redirect to login page
    header("Location: admin_login.php");
    exit();
}


// Function to fetch all orders
function getAllOrders($pdo) {
    $stmt = $pdo->query("SELECT * FROM orders");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Function to fetch all categories
function getAllCategories($pdo) {
    $stmt = $pdo->query("SELECT * FROM categories");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Function to fetch all products
function getAllProducts($pdo) {
    $stmt = $pdo->query("SELECT products.*, categories.category_name 
                         FROM products 
                         INNER JOIN categories ON products.category_id = categories.category_id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch orders, categories, and products
$orders = getAllOrders($pdo);
$categories = getAllCategories($pdo);
$products = getAllProducts($pdo);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
    .table th,
    .table td {
        vertical-align: middle;
    }

    /* Fixed Table Headers and Scrolling */
    .table-fixed-header {
        height: 400px;
        /* Set the specific height for the table */
        overflow-y: auto;
        /* Enable vertical scrolling */
    }

    /* Set the position of the table head to fixed */
    .table-fixed-header thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        /* Ensure the header appears above the table body */
        background-color: #f8f9fa;
        /* Background color for header */
    }
    </style>
</head>

<body>
    <div class="container-fluid mt-5">
        <h2 class="mb-4">Admin Panel</h2>

        <a href="send_email.php" class="btn btn-success">Open Email</a> 
        
        <h3>Orders</h3>

   
        <!-- Orders Table -->

        <div class="table-responsive table-fixed-header">
            <table class="table table-bordered table-striped">
                <thead class="thead-dark">
                    <tr>
                        <th>Order ID</th>
                        <th>Payment ID</th>
                        <th>User Name</th>
                        <th>Address</th>
                        <th>Mobile Number</th>
                        <th>Email</th>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Car Model</th>
                        <th>Color</th>
                        <th>Total Amount</th>
                        <th>Payment Method</th>
                        <th>Order Status</th>
                        <th>Created At</th>
                        
                    </tr>
                </thead>
                <tbody id="ordersTableBody">
                    <!-- Orders will be dynamically populated here -->
                </tbody>
            </table>
        </div>

        <!-- Products Table -->
        <h3 class="mt-5">Products</h3>
        <div class="table-responsive table-fixed-header">
            <table class="table table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Category </th>
                        <th>Color</th>
                        <th>Brand</th>
                        <th>Specification</th>
                        <th>Warranty Info</th>
                        <th>Active Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <?php 
                    $status = ($product['is_active'] == 0) ? 'Active' : 'Disabled';
                    ?>
                    <tr>
                        <td><?php echo $product['ID']; ?></td>
                        <td><?php echo $product['PRODUCT_NAME']; ?></td>
                        <td><?php echo $product['DESCRIPTION']; ?></td>
                        <td><?php echo $product['PRICE']; ?></td>
                        <td><?php echo $product['category_name']; ?></td>
                        <td><?php echo $product['color']; ?></td>
                        <td><?php echo $product['brand']; ?></td>
                        <td><?php echo $product['specification']; ?></td>
                        <td><?php echo $product['warranty_info']; ?></td>
                        <td><?php echo $status; ?></td>
                        <td><a href='edit_product.php?id=<?php echo $product['ID']; ?>'
                                class='btn btn-primary btn-sm'>Edit</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <!-- Add new product button -->
        <div class="mt-3">
            <a href="add_product.php" class="btn btn-success">Add New Product</a>
        </div>

        <!-- Categories Table -->
        <h3 class="mt-5">Categories</h3>
        <div class="table-responsive table-fixed-header">
            <table class="table table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?php echo $category['category_id']; ?></td>
                        <td><?php echo $category['category_name']; ?></td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm delete-btn"
                                data-category-id="<?php echo $category['category_id']; ?>">
                                Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <!-- New row for adding a new category -->
                    <tr>
                        <td colspan="2">
                            <input type="text" class="form-control" id="newCategoryName"
                                placeholder="Enter category name">
                        </td>
                        <td>
                            <button class="btn btn-success btn-sm" id="addCategoryBtn">Add</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal for New Order Alert -->
        <div class="modal fade" id="newOrderModal" tabindex="-1" role="dialog" aria-labelledby="newOrderModalLabel"
            aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="newOrderModalLabel">New Order Alert</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        A new order has been received!
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" id="takeOrderBtn">Take Order</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Audio Element for Beep Sound -->
        <audio id="beepSound" loop>
            <source src="beep.mp3" type="audio/mpeg">
        </audio>

        <!-- Services Table -->
  <!-- Services Table -->
  <h3 class="mt-5">Services</h3>
        <div class="table-responsive table-fixed-header">
            <table class="table table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>Service ID</th>
                        <th>Service Name</th>
                        <th>Service Description</th>
                        <th>Icon</th>
                        
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="servicesTableBody">
                    <?php
                    // Function to fetch all services
                    function getAllServices($pdo) {
                        $stmt = $pdo->query("SELECT * FROM services");
                        return $stmt->fetchAll(PDO::FETCH_ASSOC);
                    }

                    // Fetch services
                    $services = getAllServices($pdo);
                    ?>

                    <?php foreach ($services as $service): ?>
                    <tr id="service-row-<?php echo $service['service_id']; ?>">
                        <td><?php echo $service['service_id']; ?></td>
                        <td><?php echo $service['service_name']; ?></td>
                        <td><?php echo $service['service_description']; ?></td>
                        <td><?php echo $service['icon']; ?></td>
                       
                        <td>
                        <button type="button" class="btn btn-primary btn-sm edit-service-btn" data-service-id="<?php echo $service['service_id']; ?>">Edit</button>
                            <button type="button" class="btn btn-danger btn-sm delete-service-btn" data-service-id="<?php echo $service['service_id']; ?>">Delete</button>
                        </td>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            <a href="add_service.php" class="btn btn-success">Add Service</a>
        </div>
    </div>

        <!-- Bootstrap JS -->
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

        <script>
        $(document).ready(function() {
            let lastOrderId = null; // Store the last order ID

            // Function to fetch orders based on search input and status filter
            function fetchOrders(searchValue = '', statusFilter = 'all') {
                $.ajax({
                    url: 'fetch_orders.php', // Change the URL to your backend script
                    type: 'GET',
                    data: {
                        search: searchValue,
                        status: statusFilter
                    },
                    success: function(response) {
                        $('#ordersTableBody').html(response);

                        // Check if there is a new order
                        let newOrderId = $('#ordersTableBody tr:first-child td:first-child').text();
                        if (lastOrderId !== null && newOrderId !== lastOrderId) {
                            // New order received
                            $('#newOrderModal').modal('show');
                            document.getElementById('beepSound').play();
                        }
                        lastOrderId = newOrderId;
                    }
                });
            }

            // Fetch orders on page load
            fetchOrders();

            // Periodically check for new orders every 30 seconds
            setInterval(fetchOrders, 10000);

            // Handle search input keyup event
            $('#searchInput').on('keyup', function() {
                let searchValue = $(this).val().trim();
                let statusFilter = $('#statusFilter').val();
                fetchOrders(searchValue, statusFilter);
            });

            // Handle status filter change event
            $('#statusFilter').on('change', function() {
                let statusFilter = $(this).val();
                let searchValue = $('#searchInput').val().trim();
                fetchOrders(searchValue, statusFilter);
            });

            // Handle Take Order button click
            $('#takeOrderBtn').on('click', function() {
                document.getElementById('beepSound').pause();
                document.getElementById('beepSound').currentTime = 0;
                $('#newOrderModal').modal('hide');
            });

            // Function to add a new category
            $('#addCategoryBtn').click(function() {
                var categoryName = $('#newCategoryName').val().trim();
                if (categoryName !== '') {
                    $.ajax({
                        url: 'add_category.php',
                        method: 'POST',
                        data: {
                            categoryName: categoryName
                        },
                        success: function(response) {
                            location.reload();
                        },
                        error: function(xhr, status, error) {
                            console.error("XHR status:", status);
                            console.error("XHR error:", error);
                            console.error("XHR response:", xhr.responseText);
                        }
                    });
                }
            });

            // Handle delete button click
            $('.delete-btn').click(function() {
                var categoryId = $(this).data('category-id');
                if (confirm('Are you sure you want to delete this category?')) {
                    $.ajax({
                        url: 'delete_category.php',
                        method: 'POST',
                        data: {
                            category_id: categoryId
                        },
                        success: function(response) {
                            location.reload();
                        },
                        error: function(xhr, status, error) {
                            console.error("XHR status:", status);
                            console.error("XHR error:", error);
                            console.error("XHR response:", xhr.responseText);
                        }
                    });
                }
            });
        });
        </script>


<script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.delete-service-btn');

            deleteButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    const serviceId = this.getAttribute('data-service-id');
                    if (confirm('Are you sure you want to delete this service?')) {
                        fetch('delete_service.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ service_id: serviceId })
                        })
                        .then(response => response.text())
                        .then(data => {
                            if (data === 'Service deleted successfully') {
                                document.getElementById('service-row-' + serviceId).remove();
                            } else {
                                console.error('Error deleting service:', data);
                            }
                        })
                        .catch(error => {
                            console.error('Error deleting service:', error);
                        });
                    }
                });
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
    const editButtons = document.querySelectorAll('.edit-service-btn');
    editButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            const serviceId = this.getAttribute('data-service-id');
            window.location.href = 'edit_service.php?id=' + serviceId;
        });
    });

    const deleteButtons = document.querySelectorAll('.delete-service-btn');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            const serviceId = this.getAttribute('data-service-id');
            if (confirm('Are you sure you want to delete this service?')) {
                fetch('delete_service.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ service_id: serviceId })
                })
                .then(response => response.text())
                .then(data => {
                    if (data === 'Service deleted successfully') {
                        document.getElementById('service-row-' + serviceId).remove();
                    } else {
                        console.error('Error deleting service:', data);
                    }
                })
                .catch(error => {
                    console.error('Error deleting service:', error);
                });
            }
        });
    });
});

    </script>


</body>

</html>