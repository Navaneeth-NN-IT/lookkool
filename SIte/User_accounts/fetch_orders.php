<?php
session_start();
include('connection.php');

// Function to fetch orders based on search criteria and status filter
function fetchOrders($pdo, $searchValue, $statusFilter) {
    // Base SQL query
   $sql = "SELECT orders.*, 
                products.PRODUCT_NAME AS product_name, 
                users.NAME AS user_name,
                users.ADDRESS,
                users.CITY,
                users.STATE,
                users.PINCODE,
                users.PHONE_NUMBER,
                users.EMAIL,
                CONCAT(users.ADDRESS, ', ', users.CITY, ', ', users.STATE, ' - ', users.PINCODE) AS full_address
        FROM orders 
        LEFT JOIN products ON orders.product_id = products.ID 
        LEFT JOIN users ON orders.user_id = users.ID";

    // Add WHERE clause for search value if provided
    if (!empty($searchValue)) {
        $sql .= " WHERE orders.order_id = ? OR users.PHONE_NUMBER LIKE ?";
    }

    // Prepare and execute SQL statement
    $stmt = $pdo->prepare($sql);

    // Bind search value parameter if provided
    if (!empty($searchValue)) {
        $stmt->bindValue(1, $searchValue, PDO::PARAM_INT);
        $stmt->bindValue(2, "%{$searchValue}%", PDO::PARAM_STR);
    }

    $stmt->execute();

    // Fetch all orders
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Filter orders based on the status filter
    if ($statusFilter === 'pending') {
        $orders = array_filter($orders, function($order) {
            return $order['order_status'] !== 'Delivered';
        });
    } elseif ($statusFilter === 'delivered') {
        $orders = array_filter($orders, function($order) {
            return $order['order_status'] === 'Delivered';
        });
    }

    // Sort orders by date in descending order
    usort($orders, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });

    // Convert filtered orders into HTML
    $html = '';
    foreach ($orders as $order) {
        $html .= "<tr>";
        $html .= "<td>{$order['order_id']}</td>";
        $html .= "<td>{$order['payment_id']}</td>";
        $html .= "<td>{$order['user_name']}</td>"; // Display user name instead of ID
        $html .= "<td>{$order['full_address']}</td>";
         $html .= "<td>{$order['PHONE_NUMBER']}</td>"; 
           $html .= "<td>{$order['EMAIL']}</td>"; 
        $html .= "<td>{$order['product_name']}</td>"; // Display product name instead of ID
        $html .= "<td>{$order['quantity']}</td>";
        $html .= "<td>{$order['car_model']}</td>";
        $html .= "<td>{$order['color']}</td>";
        $html .= "<td>{$order['total_amount']}</td>";
        $html .= "<td>{$order['payment_method']}</td>";
        $html .= "<td>
                        <form method='post' action='update_order_status.php'>
                            <input type='hidden' name='order_id' value='{$order['id']}'>
                            <select class='form-control' name='change_status'>
                            <option value='Pending' " . ($order['order_status'] === 'Pending' ? 'selected' : '') . ">Pending</option>
                            <option value='Processing' " . ($order['order_status'] === 'Processing' ? 'selected' : '') . ">Processing</option>
                            <option value='Shipped' " . ($order['order_status'] === 'Shipped' ? 'selected' : '') . ">Shipped</option>
                            <option value='Delivered' " . ($order['order_status'] === 'Delivered' ? 'selected' : '') . ">Delivered</option>
                            <option value='Cancelled' " . ($order['order_status'] === 'Cancelled' ? 'selected' : '') . ">Cancelled</option>
                            <option value='Returning to seller' " . ($order['order_status'] === 'Returning to seller' ? 'selected' : '') . ">Returning to seller</option>
                        </select>
                            <button type='submit' class='btn btn-primary'>Change</button>
                        </form>
    
                </td>";
        $html .= "<td>{$order['created_at']}</td>";
        
        $html .= "</tr>";
    }

    // Return the filtered orders as HTML
    return $html;
}

// Get search value and status filter from AJAX request
$searchValue = isset($_GET['search']) ? $_GET['search'] : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Fetch orders based on search criteria and status filter
$html = fetchOrders($pdo, $searchValue, $statusFilter);

// Return the filtered orders as HTML
echo $html;
?>
