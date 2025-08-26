<?php
session_start();
include('connection.php');

// Function to fetch orders based on search criteria and status filter
function fetchOrders($pdo, $searchValue = '', $statusFilter = 'all') {
    // Base SQL query
    $sql = "SELECT orders.*, 
                products.PRODUCT_NAME AS product_name, 
                users.NAME AS user_name,
                CONCAT(users.ADDRESS, ', ', users.CITY, ', ', users.STATE, ' - ', users.PINCODE) AS full_address,
                users.PHONE_NUMBER, users.EMAIL
            FROM orders 
            LEFT JOIN products ON orders.product_id = products.ID 
            LEFT JOIN users ON orders.user_id = users.ID";

    // Add WHERE clause for search value and status filter if provided
    $conditions = [];
    $params = [];

    if (!empty($searchValue)) {
        $conditions[] = "(orders.order_id = ? OR users.PHONE_NUMBER LIKE ?)";
        $params[] = $searchValue;
        $params[] = "%{$searchValue}%";
    }

    if ($statusFilter !== 'all') {
        $conditions[] = "orders.order_status = ?";
        $params[] = $statusFilter;
    }

    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    // Prepare and execute SQL statement
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Fetch all orders
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle AJAX request to fetch and display orders
if (isset($_GET['fetch_orders'])) {
    $searchValue = isset($_GET['search']) ? $_GET['search'] : '';
    $statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';

    $orders = fetchOrders($pdo, $searchValue, $statusFilter);
    
    // Convert orders into HTML
    $html = '';
    foreach ($orders as $order) {
        $html .= "<tr>";
        $html .= "<td>{$order['order_id']}</td>";
        $html .= "<td>{$order['payment_id']}</td>";
        $html .= "<td>{$order['user_name']}</td>";
        $html .= "<td>{$order['full_address']}</td>";
        $html .= "<td>{$order['PHONE_NUMBER']}</td>";
        $html .= "<td>{$order['EMAIL']}</td>";
        $html .= "<td>{$order['product_name']}</td>";
        $html .= "<td>{$order['quantity']}</td>";
        $html .= "<td>{$order['size']}</td>";
        $html .= "<td>{$order['color']}</td>";
        $html .= "<td>{$order['total_amount']}</td>";
        $html .= "<td>{$order['payment_method']}</td>";
        $html .= "<td>{$order['order_status']}</td>";
        $html .= "<td>{$order['created_at']}</td>";
        $html .= "</tr>";
    }

    echo $html;
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <style>
        body {
            font-size: 14px; /* Reduce the font size */
        }
        .table-responsive {
            width: 100%; /* Make the table occupy full screen width */
        }
        table {
            width: 100%; /* Ensure the table itself is 100% wide */
        }
        .table th, .table td {
            font-size: 12px; /* Further reduce the font size for table content */
        }
    </style>
</head>
<body>
     <a href="admin.php" class="btn btn-success">Admin</a> 
<div class="container-fluid mt-5">
    <h3>Orders</h3>

    <!-- Search Input -->
    <div class="input-group mb-3">
        <input type="text" id="searchOrderInput" class="form-control" placeholder="Search by Order ID" aria-label="Search by Order ID" aria-describedby="basic-addon2">
        <div class="input-group-append">
            <button class="btn btn-outline-secondary" type="button" onclick="fetchOrders()">Search</button>
        </div>
    </div>

    <!-- Status Filter Radio Buttons -->
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="orderStatus" id="all" value="all" checked onclick="fetchOrders()">
        <label class="form-check-label" for="all">All</label>
    </div>
      <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="orderStatus" id="pending" value="Pending" onclick="fetchOrders()">
        <label class="form-check-label" for="processing">Pending</label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="orderStatus" id="processing" value="Processing" onclick="fetchOrders()">
        <label class="form-check-label" for="processing">Processing</label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="orderStatus" id="shipped" value="Shipped" onclick="fetchOrders()">
        <label class="form-check-label" for="shipped">Shipped</label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="orderStatus" id="delivered" value="Delivered" onclick="fetchOrders()">
        <label class="form-check-label" for="delivered">Delivered</label>
    </div>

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
                    <th>Size</th>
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
</div>

<script>
// Function to fetch orders based on search input and status filter
function fetchOrders() {
    let searchValue = $('#searchOrderInput').val();
    let statusFilter = $('input[name="orderStatus"]:checked').val();

    $.ajax({
        url: 'orders.php?fetch_orders=1', // Request sent to the same page
        type: 'GET',
        data: {
            search: searchValue,
            status: statusFilter
        },
        success: function(response) {
            $('#ordersTableBody').html(response);
        }
    });
}

// Initial fetch of orders on page load
$(document).ready(function() {
    fetchOrders();
});
</script>
</body>
</html>
