<?php
// Include connection file


if (!defined('IS_ADMIN_PATH')) {
    // If not defined, redirect to the main admin page or show an error
    die("Direct access is not permitted.");
    // Alternatively, you could redirect them:
    // header("Location: admin.php");
    // exit();
}
require_once 'connection.php';

// Fetch initial data for "Today" by default
$filter = $_POST['filter'] ?? 'today';

// Function to get filtered data
function getFilteredOrdersData($pdo, $filter)
{
    $whereCondition = "WHERE status != 'cancelled'"; // Exclude cancelled orders

    switch ($filter) {
        case 'today':
            $whereCondition .= " AND DATE(order_date) = CURDATE()";
            break;
        case 'this_week':
            $whereCondition .= " AND YEARWEEK(order_date, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'this_month':
            $whereCondition .= " AND MONTH(order_date) = MONTH(CURDATE()) AND YEAR(order_date) = YEAR(CURDATE())";
            break;
        case 'this_year':
            $whereCondition .= " AND YEAR(order_date) = YEAR(CURDATE())";
            break;
    }

    $ordersData = $pdo->query("
        SELECT DATE(order_date) as order_date, COUNT(*) as total_orders, SUM(total_amount) as total_revenue
        FROM orders
        $whereCondition
        GROUP BY DATE(order_date)
        ORDER BY order_date DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    return $ordersData;
}

if (isset($_POST['filter'])) {
    $ordersData = getFilteredOrdersData($pdo, $filter);

    $dates = [];
    $totalOrders = [];
    $totalRevenue = [];

    foreach ($ordersData as $data) {
        $dates[] = $data['order_date'];
        $totalOrders[] = $data['total_orders'];
        $totalRevenue[] = $data['total_revenue'];
    }

    // Return data for AJAX
    echo json_encode([
        'dates' => $dates,
        'totalOrders' => $totalOrders,
        'totalRevenue' => $totalRevenue,
        'totalOrdersCount' => array_sum($totalOrders),
        'totalRevenueSum' => array_sum($totalRevenue),
        'averageOrderValue' => array_sum($totalRevenue) / max(array_sum($totalOrders), 1),
    ]);
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analytics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container mt-5">
    <h2 class="text-center mb-4">Analytics</h2>

    <!-- Filter Dropdown -->
    <div class="mb-4 text-center">
        <select id="timeFilter" class="form-select w-auto d-inline-block">
            <option value="today">Today</option>
            <option value="this_week">This Week</option>
            <option value="this_month">This Month</option>
            <option value="this_year">This Year</option>
        </select>
    </div>

    <div class="row" id="stats">
        <!-- Total Orders -->
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Orders</h5>
                    <p class="display-4" id="totalOrders">0</p>
                </div>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Revenue</h5>
                    <p class="display-4" id="totalRevenue">₹0.00</p>
                </div>
            </div>
        </div>

        <!-- Average Order Value -->
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Average Order Value</h5>
                    <p class="display-4" id="averageOrderValue">₹0.00</p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-5">
        <h4 class="text-center">Orders and Revenue</h4>
        <canvas id="ordersChart"></canvas>
    </div>
</div>

<script>
    const ctx = document.getElementById('ordersChart').getContext('2d');
    let ordersChart;

    // Function to fetch and update data
    function fetchAnalyticsData(filter) {
        $.post('dashboard.php', { filter }, function (response) {
            const data = JSON.parse(response);

            // Update stats
            $('#totalOrders').text(data.totalOrdersCount);
            $('#totalRevenue').text(`₹${data.totalRevenueSum.toFixed(2)}`);
            $('#averageOrderValue').text(`₹${data.averageOrderValue.toFixed(2)}`);

            // Update chart
            if (ordersChart) ordersChart.destroy();
            ordersChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.dates,
                    datasets: [
                        {
                            label: 'Total Orders',
                            data: data.totalOrders,
                            borderColor: 'rgba(75, 192, 192, 1)',
                            backgroundColor: 'rgba(75, 192, 192, 0.2)',
                            fill: true,
                            tension: 0.4,
                        },
                        {
                            label: 'Total Revenue ($)',
                            data: data.totalRevenue,
                            borderColor: 'rgba(255, 99, 132, 1)',
                            backgroundColor: 'rgba(255, 99, 132, 0.2)',
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y-revenue',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Orders'
                            }
                        },
                        'y-revenue': {
                            beginAtZero: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Revenue ($)'
                            }
                        }
                    }
                }
            });
        });
    }

    // Initial data fetch
    fetchAnalyticsData('today');

    // Handle filter change
    $('#timeFilter').on('change', function () {
        fetchAnalyticsData($(this).val());
    });
</script>
</body>
</html>
