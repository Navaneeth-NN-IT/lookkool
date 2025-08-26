<?php
include('connection.php');

// Get the razorpay_order_id from the AJAX request
$razorpayOrderId = $_POST['razorpay_order_id'];

// Prepare the query with the Razorpay Order ID
$query = "
    SELECT 
        o.order_id, 
        o.user_id, 
        o.order_date, 
        o.total_amount, 
        o.status AS order_status, 
        o.payment_status, 
        o.razorpay_order_id,
        o.product_id, 
        o.variant_id, 
        o.quantity, 
        p.product_name, 
        p.base_price, 
        pv.color, 
        pv.size, 
        pv.hexcode, 
        pv.stock_count, 
        (SELECT pi.image_path 
         FROM productimages pi
         INNER JOIN productvariants pv2 ON pi.variant_id = pv2.variant_id
         WHERE pv2.product_id = pv.product_id 
           AND pv2.color = pv.color
         LIMIT 1) AS image_path,
        u.name AS user_name,
        u.email AS user_email,
        u.phone_number AS user_phone,
        u.address AS user_address,
        u.city AS user_city,
        u.pincode AS user_pincode,
        u.state AS user_state,
        u.country_code AS user_country_code
    FROM orders o
    INNER JOIN products p ON o.product_id = p.product_id
    INNER JOIN productvariants pv ON o.variant_id = pv.variant_id
    INNER JOIN users u ON o.user_id = u.ID
    WHERE o.razorpay_order_id = :razorpay_order_id
    ORDER BY o.order_date, o.product_id, o.variant_id
";

// Prepare and execute the query
$stmt = $pdo->prepare($query);
$stmt->execute([':razorpay_order_id' => $razorpayOrderId]);

// Fetch all order and user details
$orderDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if order exists
if ($orderDetails) {
    // Generate the invoice HTML content
    $invoiceHtml = "
    <html>
    <head>
        <title>Invoice</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 20px;
            }
            .invoice-header {
                margin-bottom: 30px;
            }
            .invoice-header h1 {
                margin: 0;
                font-size: 24px;
                text-align: center;
            }
            .address {
                font-size: 14px;
                color: #555;
                line-height: 1.6;
            }
            .invoice-info {
                font-size: 16px;
                margin-top: 10px;
            }
            .invoice-details {
                margin-top: 20px;
            }
            .invoice-details table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            .invoice-details th, .invoice-details td {
                padding: 8px;
                text-align: left;
                border-bottom: 1px solid #ddd;
            }
            .invoice-details th {
                background-color: #f4f4f4;
            }
            .invoice-details img {
                width: 50px;
                height: 50px;
                object-fit: cover;
                border-radius: 4px;
            }
            .total-amount {
                text-align: right;
                font-size: 18px;
                font-weight: bold;
                margin-top: 20px;
            }
            .from-to-address {
                text-align: left;
            }
        </style>
    </head>
    <body>
        <div class='invoice-header'>
            <h1>Invoice</h1>
            <div class='from-to-address'>
                <p><strong>From:</strong></p>
                <p>Look Kool LadiesWorld</p>
                <p>39/8, Union Road
  Kavundampalayam, Coimbatore-641030</p>
                
                <p>Email: support@lookkoolladiesworld.com</p>
            </div>
            <div class='invoice-info'>
                <p><strong>To:</strong></p>
                <p> {$orderDetails[0]['user_name']}</p>
                <p>{$orderDetails[0]['user_address']}</p>
                <p>{$orderDetails[0]['user_city']}, {$orderDetails[0]['user_state']} - {$orderDetails[0]['user_pincode']}</p>
                <p>Phone: {$orderDetails[0]['user_phone']}</p>
                <p>Email: {$orderDetails[0]['user_email']}</p>
                <p><strong>Order ID:</strong> {$orderDetails[0]['razorpay_order_id']}</p>
            </div>
        </div>

        <div class='invoice-details'>
            <table>
                <thead>
                    <tr>
                        <th>Product Image</th>
                        <th>Product Name</th>
                        <th>Size</th>
                        <th>Color</th>
                        <th>Quantity</th>
                        <th>Price Per Unit</th>
                        <th>Total Price</th>
                    </tr>
                </thead>
                <tbody>";

    // Loop through all the products for the same order
    $totalAmount = 0;
    foreach ($orderDetails as $item) {
        $totalPrice = $item['quantity'] * $item['base_price'];
        $totalAmount += $totalPrice;

        $invoiceHtml .= "
                    <tr>
                        <td><img src='{$item['image_path']}' alt='Product Image'></td>
                        <td>{$item['product_name']}</td>
                        <td>{$item['size']}</td>
                        <td>{$item['color']}</td>
                        <td>{$item['quantity']}</td>
                        <td>₹{$item['base_price']}</td>
                        <td>₹" . number_format($totalPrice, 2) . "</td>
                    </tr>";
    }

    $invoiceHtml .= "
                </tbody>
            </table>
        </div>

        <div class='total-amount'>
            <p><strong>Total Amount: ₹" . number_format($totalAmount, 2) . "</strong></p>
        </div>
    </body>
    </html>
    ";

    // Return the generated HTML
    echo $invoiceHtml;
} else {
    echo "Order not found.";
}
?>
