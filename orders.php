<?php
if (!defined('IS_ADMIN_PATH')) {
    die("Direct access is not permitted.");
}
require 'connection.php';

date_default_timezone_set('Asia/Kolkata');

// =========================================================================
//  UPDATED: FETCH ALL ORDERS LOGIC
//  Now fetches wallet_amount_used.
// =========================================================================
$query = "
    SELECT 
        o.order_id, o.razorpay_order_id, o.order_date, o.total_amount, o.status AS order_status,
        o.subtotal, o.delivery_charge, o.platform_fee, o.coupon_used, o.discount_amount,
        o.wallet_amount_used, -- Fetches the wallet amount used
        o.shipping_name, o.shipping_address, o.shipping_city, o.shipping_pincode,
        o.shipping_state, o.shipping_country_code, o.shipping_phone_number,
        u.email AS user_email
    FROM orders o 
    JOIN users u ON o.user_id = u.ID
    ORDER BY o.order_date DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute();
$allOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($allOrders as $key => $order) {
    $itemsQuery = $pdo->prepare("
        SELECT 
            oi.quantity, oi.price_per_unit, p.product_name, pv.color, pv.size,
            (SELECT pi.image_path FROM productimages pi JOIN productvariants pv_img ON pi.variant_id = pv_img.variant_id WHERE pv_img.product_id = p.product_id AND pv_img.color = pv.color ORDER BY pi.image_id ASC LIMIT 1) AS image_path
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        JOIN productvariants pv ON oi.variant_id = pv.variant_id
        WHERE oi.order_id = :order_id
    ");
    $itemsQuery->execute(['order_id' => $order['order_id']]);
    $allOrders[$key]['items'] = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - All Orders</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f5f7; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        .container-fluid { max-width: 95%; margin: 40px auto; background: #ffffff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05); overflow: hidden; padding: 0; }
        .container-header { margin: 0; padding: 20px; background-color: #4a90e2; color: white; text-align: center; }
        .order-summary { cursor: pointer; padding: 15px 20px; background-color: #f9fafb; border-bottom: 1px solid #eaeaea; transition: background-color 0.3s ease; display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto; align-items: center; gap: 20px; }
        .order-summary:hover { background-color: #f2f4f6; }
        .order-id, .order-user, .order-time, .order-status { font-weight: 600; }
        .order-details { display: none; padding: 20px; background-color: #ffffff; }
        .table th, .table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eaeaea; vertical-align: middle; }
        .table th { background-color: #f4f5f7; font-weight: 600; }
        .product-image { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; }
        .toggle-icon { font-size: 20px; transition: transform 0.3s ease; justify-self: end; }
        .order-summary.open .toggle-icon { transform: rotate(180deg); }
        .price-breakdown { width: 100%; max-width: 450px; margin-left: auto; margin-top: 20px; }
        .price-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
        .price-row:last-child { border-bottom: none; }
        .price-row.total { font-weight: bold; font-size: 1.1em; border-top: 2px solid #333; padding-top: 10px; }
        .price-row.discount { color: #198754; }
        .price-row.wallet { color: #470B49; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 14px; font-weight: 600; text-align: center; min-width: 120px; }
        .status-processing { background-color: #fef3c7; color: #92400e; }
        .status-packed { background-color: #dbeafe; color: #1e40af; }
        .status-shipped { background-color: #dcfce7; color: #166534; }
        .status-delivered { background-color: #e0f7fa; color: #00695c; }
        .status-cancelled { background-color: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

<div class="modal fade" id="userInfoModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Shipping Information</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p><strong>Name:</strong> <span id="shippingName"></span></p><p><strong>Email:</strong> <span id="shippingEmail"></span></p>
        <p><strong>Phone:</strong> <span id="shippingPhone"></span></p><p><strong>Address:</strong> <span id="shippingAddress"></span></p>
        <p><strong>City:</strong> <span id="shippingCity"></span></p><p><strong>Pin Code:</strong> <span id="shippingPinCode"></span></p>
        <p><strong>State:</strong> <span id="shippingState"></span></p>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>

<div class="container-fluid">
    <h3 class="container-header">All Customer Orders</h3>
    <div class="p-3">
        <div class="row g-3">
            <div class="col-md-6"><input type="text" id="searchBox" class="form-control" placeholder="Search by Order ID, Razorpay ID, or Phone..."></div>
            <div class="col-md-6">
                <select id="statusFilter" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Processing">Processing</option><option value="Packed">Packed</option><option value="Shipped">Shipped</option>
                    <option value="Delivered">Delivered</option><option value="Cancelled">Cancelled</option>
                </select>
            </div>
        </div>
    </div>
    
    <div id="orders-container">
    <?php foreach ($allOrders as $order): 
        $status_class = strtolower(str_replace(' ', '-', $order['order_status']));
    ?>
        <div class="order-summary" data-order-id="<?= $order['order_id'] ?>" data-razorpay-id="<?= htmlspecialchars($order['razorpay_order_id']) ?>" data-user-phone="<?= htmlspecialchars($order['shipping_phone_number']) ?>">
            <span class="order-id">Order #LK<?= htmlspecialchars($order['order_id']) ?></span>
            <span class="order-user"><strong>User:</strong> <?= htmlspecialchars($order['shipping_name']) ?></span>
            <span class="order-time"><?= date('d M Y, h:i A', strtotime($order['order_date'])) ?></span>
            <span class="status-badge status-<?= $status_class ?>"><?= htmlspecialchars($order['order_status']) ?></span>
            <span class="toggle-icon"><i class="bi bi-chevron-down"></i></span>
        </div>
        
        <div class="order-details" id="details-<?= $order['order_id'] ?>">
            <table class="table">
                <thead><tr><th>Product</th><th>Variant</th><th>Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                    <?php foreach ($order['items'] as $item): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <!-- ========================================================= -->
                                    <!--   THE FIX: Changed src="../" to src="/../"              -->
                                    <!--   Even better is to remove ../ entirely as shown below.   -->
                                    <!-- ========================================================= -->
                                    <img src="/<?= htmlspecialchars($item['image_path'] ?? 'images1/default.jpg') ?>" class="product-image me-3">
                                    <span><?= htmlspecialchars($item['product_name']) ?></span>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($item['color']) ?> / <?= htmlspecialchars($item['size']) ?></td>
                            <td><?= htmlspecialchars($item['quantity']) ?></td>
                            <td class="text-end">₹<?= number_format($item['price_per_unit'], 2) ?></td>
                            <td class="text-end">₹<?= number_format($item['price_per_unit'] * $item['quantity'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="price-breakdown">
                <div class="price-row"><span>Subtotal</span><span>₹<?= number_format((float)$order['subtotal'], 2) ?></span></div>
                <?php if ((float)$order['discount_amount'] > 0): ?>
                <div class="price-row discount"><span>Discount (<?= htmlspecialchars($order['coupon_used']) ?>)</span><span>-₹<?= number_format((float)$order['discount_amount'], 2) ?></span></div>
                <?php endif; ?>
                <div class="price-row"><span>Delivery Charge</span><span>₹<?= number_format((float)$order['delivery_charge'], 2) ?></span></div>
                <div class="price-row"><span>Platform Fee</span><span>₹<?= number_format((float)$order['platform_fee'], 2) ?></span></div>
                <div class="price-row total"><span>Order Total</span><span>₹<?= number_format((float)$order['total_amount'], 2) ?></span></div>
                
                <?php if (isset($order['wallet_amount_used']) && (float)$order['wallet_amount_used'] > 0): 
                    $amountPaidOnline = (float)$order['total_amount'] - (float)$order['wallet_amount_used'];
                ?>
                <div class="price-row wallet"><span>Paid by Wallet</span><span>-₹<?= number_format((float)$order['wallet_amount_used'], 2) ?></span></div>
                <div class="price-row" style="font-weight: bold;"><span>Amount Paid Online</span><span>₹<?= number_format($amountPaidOnline, 2) ?></span></div>
                <?php endif; ?>
            </div>
            
            <hr>
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="my-2">
                     <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#userInfoModal" 
                        data-shipping-name="<?= htmlspecialchars($order['shipping_name']) ?>"
                        data-shipping-email="<?= htmlspecialchars($order['user_email']) ?>"
                        data-shipping-phone="<?= htmlspecialchars($order['shipping_phone_number']) ?>"
                        data-shipping-address="<?= htmlspecialchars($order['shipping_address']) ?>"
                        data-shipping-city="<?= htmlspecialchars($order['shipping_city']) ?>"
                        data-shipping-pincode="<?= htmlspecialchars($order['shipping_pincode']) ?>"
                        data-shipping-state="<?= htmlspecialchars($order['shipping_state']) ?>">View Shipping Info</button>
                    <button class="btn btn-secondary btn-sm print-invoice-btn" data-order-details='<?= htmlspecialchars(json_encode($order), ENT_QUOTES, 'UTF-8') ?>'>Print Invoice</button>
                </div>
                <div class="d-flex align-items-center my-2">
                    <label for="order-status-<?= $order['order_id'] ?>" class="me-2">Status:</label>
                    <select id="order-status-<?= $order['order_id'] ?>" class="form-select form-select-sm status-dropdown" data-order-id="<?= $order['order_id'] ?>" style="width: auto;">
                        <option value="Processing" <?= $order['order_status'] === 'Processing' ? 'selected' : '' ?>>Processing</option>
                        <option value="Packed" <?= $order['order_status'] === 'Packed' ? 'selected' : '' ?>>Packed</option>
                        <option value="Shipped" <?= $order['order_status'] === 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                        <option value="Delivered" <?= $order['order_status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                        <option value="Cancelled" <?= $order['order_status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    $('#orders-container').on('click', '.order-summary', function(e) {
        if ($(e.target).is('select, button, a, input')) return;
        
        const orderId = $(this).data('order-id');
        $('#details-' + orderId).slideToggle(300);
        $(this).toggleClass('open');
        $(this).find('.toggle-icon i').toggleClass('bi-chevron-down bi-chevron-up');
    });

    $('#userInfoModal').on('show.bs.modal', function(event) {
        const button = $(event.relatedTarget);
        $('#shippingName').text(button.data('shipping-name'));
        $('#shippingEmail').text(button.data('shipping-email'));
        $('#shippingPhone').text(button.data('shipping-phone'));
        $('#shippingAddress').text(button.data('shipping-address'));
        $('#shippingCity').text(button.data('shipping-city'));
        $('#shippingPinCode').text(button.data('shipping-pincode'));
        $('#shippingState').text(button.data('shipping-state'));
    });

    $('#orders-container').on('change', '.status-dropdown', function () {
        const orderId = $(this).data('order-id');
        const newStatus = $(this).val();
        const userEmail = $(this).closest('.order-details').find('.btn[data-shipping-email]').data('shipping-email');
        $.ajax({
            url: 'update_order_status.php', type: 'POST', data: { order_id: orderId, new_status: newStatus, user_email: userEmail }, dataType: 'json',
            success: function (response) {
                if (response.success) {
                    const badge = $(`.order-summary[data-order-id='${orderId}']`).find('.status-badge');
                    badge.text(newStatus).removeClass().addClass('status-badge status-' + newStatus.toLowerCase().replace(' ', '-'));
                } else { alert('Error: ' + response.message); }
            },
            error: function () { alert('Failed to connect to the server. Please try again.'); }
        });
    });

    $('#orders-container').on('click', '.print-invoice-btn', function() {
        const orderData = $(this).data('order-details');
        
        let itemsHtml = '';
        orderData.items.forEach(item => {
            itemsHtml += `
                <tr>
                    <td>${item.product_name} (${item.color} / ${item.size})</td>
                    <td class="text-center">${item.quantity}</td>
                    <td class="text-end">₹${parseFloat(item.price_per_unit).toFixed(2)}</td>
                    <td class="text-end">₹${(item.quantity * item.price_per_unit).toFixed(2)}</td>
                </tr>`;
        });
        
        let discountHtml = (parseFloat(orderData.discount_amount) > 0) ? `<tr><th colspan="3" class="text-end">Discount (${orderData.coupon_used})</th><td class="text-end text-success">-₹${parseFloat(orderData.discount_amount).toFixed(2)}</td></tr>` : '';

        // --- UPDATED: Payment breakdown logic for the invoice ---
        let paymentBreakdownHtml = '';
        if (orderData.wallet_amount_used && parseFloat(orderData.wallet_amount_used) > 0) {
            let amountPaidOnline = parseFloat(orderData.total_amount) - parseFloat(orderData.wallet_amount_used);
            paymentBreakdownHtml = `
                <tr class="fw-bold"><th colspan="3" class="text-end border-0">Order Total</th><td class="text-end border-0">₹${parseFloat(orderData.total_amount).toFixed(2)}</td></tr>
                <tr><th colspan="3" class="text-end border-0" style="font-weight:normal;">Paid by Wallet</th><td class="text-end border-0">-₹${parseFloat(orderData.wallet_amount_used).toFixed(2)}</td></tr>
                <tr class="fw-bold fs-5"><th colspan="3" class="text-end">Amount Paid Online</th><td class="text-end">₹${amountPaidOnline.toFixed(2)}</td></tr>
            `;
        } else {
            paymentBreakdownHtml = `<tr class="fw-bold fs-5"><th colspan="3" class="text-end">Grand Total</th><td class="text-end">₹${parseFloat(orderData.total_amount).toFixed(2)}</td></tr>`;
        }

        const invoiceHtml = `
            <html><head><title>Invoice - Order #LK${orderData.order_id}</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <style> body { font-family: 'Inter', sans-serif; padding: 20px; } .invoice-header { text-align: center; margin-bottom: 40px; } .address-section { display: flex; justify-content: space-between; margin-bottom: 40px; } .address-section div { width: 48%; } .text-end { text-align: right; } .text-center { text-align: center; } @media print { .no-print { display: none; } } </style></head>
            <body>
                <div class="container">
                    <div class="invoice-header"><h1>Invoice</h1><p><strong>Order ID:</strong> #LK${orderData.order_id}</p><p><strong>Order Date:</strong> ${new Date(orderData.order_date).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' })}</p></div>
                    <div class="address-section">
                        <div><h5>From:</h5><address><strong>Look Kool</strong><br>Coimbatore<br>TN, India</address></div>
                        <div><h5>To:</h5><address><strong>${orderData.shipping_name}</strong><br>${orderData.shipping_address}<br>${orderData.shipping_city}, ${orderData.shipping_state} ${orderData.shipping_pincode}<br>Phone: ${orderData.shipping_phone_number}</address></div>
                    </div>
                    <h5>Order Items</h5>
                    <table class="table table-bordered">
                        <thead class="table-light"><tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr></thead>
                        <tbody>${itemsHtml}</tbody>
                        <tfoot>
                            <tr><th colspan="3" class="text-end">Subtotal</th><td class="text-end">₹${parseFloat(orderData.subtotal).toFixed(2)}</td></tr>
                            ${discountHtml}
                            <tr><th colspan="3" class="text-end">Delivery</th><td class="text-end">₹${parseFloat(orderData.delivery_charge).toFixed(2)}</td></tr>
                            <tr><th colspan="3" class="text-end">Platform Fee</th><td class="text-end">₹${parseFloat(orderData.platform_fee).toFixed(2)}</td></tr>
                            ${paymentBreakdownHtml}
                        </tfoot>
                    </table>
                    <div class="text-center mt-4 no-print"><button onclick="window.print()" class="btn btn-primary">Print Invoice</button></div>
                </div></body></html>`;
        const invoiceWindow = window.open('', '_blank');
        invoiceWindow.document.write(invoiceHtml);
        invoiceWindow.document.close();
    });

    function filterOrders() {
        const searchValue = $('#searchBox').val().toLowerCase();
        const statusValue = $('#statusFilter').val();
        $('.order-summary').each(function() {
            const orderId = 'lk' + $(this).data('order-id').toString();
            const razorpayId = ($(this).data('razorpay-id') || '').toLowerCase();
            const userPhone = $(this).data('user-phone').toString();
            const orderStatus = $(this).find('.status-badge').text();
            const matchesSearch = searchValue === '' || orderId.includes(searchValue) || razorpayId.includes(searchValue) || userPhone.includes(searchValue);
            const matchesStatus = !statusValue || orderStatus === statusValue;
            if (matchesSearch && matchesStatus) { $(this).show(); } 
            else { $(this).hide(); $('#details-' + $(this).data('order-id')).hide(); $(this).removeClass('open').find('.toggle-icon i').removeClass('bi-chevron-up').addClass('bi-chevron-down'); }
        });
    }
    $('#searchBox, #statusFilter').on('input change', filterOrders);
});
</script>

</body>
</html>