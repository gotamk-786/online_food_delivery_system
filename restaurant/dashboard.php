<?php
include '../config.php';

if (!isset($_SESSION['restaurant_id'])) {
    header("Location: login.php");
    exit();
}

$restaurant_id = (int) $_SESSION['restaurant_id'];

$restaurant_query = "SELECT r.*, c.city_name, c.city_id
                     FROM restaurant_users r
                     LEFT JOIN cities c ON r.city_id = c.city_id
                     WHERE r.restaurant_id = '$restaurant_id' LIMIT 1";
$restaurant_result = mysqli_query($conn, $restaurant_query);
$restaurant = mysqli_fetch_assoc($restaurant_result);

if (!$restaurant) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$stats = [
    'today' => 0,
    'pending' => 0,
    'completed' => 0,
    'total' => 0
];

$today_query = "SELECT COUNT(*) as count FROM customer_orders
                WHERE restaurant_id = '$restaurant_id' AND DATE(order_date) = CURDATE()";
$pending_query = "SELECT COUNT(*) as count FROM customer_orders
                  WHERE restaurant_id = '$restaurant_id'
                  AND order_status IN ('pending','accepted','preparing')";
$completed_query = "SELECT COUNT(*) as count FROM customer_orders
                    WHERE restaurant_id = '$restaurant_id' AND order_status = 'delivered'";
$total_query = "SELECT COUNT(*) as count FROM customer_orders
                WHERE restaurant_id = '$restaurant_id'";

foreach ([
    'today' => $today_query,
    'pending' => $pending_query,
    'completed' => $completed_query,
    'total' => $total_query
] as $key => $sql) {
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $stats[$key] = (int) mysqli_fetch_assoc($result)['count'];
    }
}

$recent_orders = [];
$recent_query = "SELECT order_id, customer_name, total_amount, order_status, order_date
                 FROM v_recent_restaurant_orders
                 WHERE restaurant_id = '$restaurant_id'
                 ORDER BY order_date DESC
                 LIMIT 5";
$recent_result = mysqli_query($conn, $recent_query);
if ($recent_result) {
    while ($row = mysqli_fetch_assoc($recent_result)) {
        $recent_orders[] = $row;
    }
}

$weather_alert = null;
if (!empty($restaurant['city_id'])) {
    $weather_query = "SELECT *
                      FROM weather_records
                      WHERE city_id = '{$restaurant['city_id']}' AND is_active = 1
                      ORDER BY FIELD(impact_level,'severe','moderate','low'), updated_at DESC
                      LIMIT 1";
    $weather_result = mysqli_query($conn, $weather_query);
    $weather_alert = mysqli_fetch_assoc($weather_result);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f5f7fa;
            color: #1f2933;
        }

        .navbar {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #fff;
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .navbar a {
            color: #fff;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 600;
        }

        .container {
            padding: 30px;
        }

        .page-header h1 {
            font-size: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(15, 23, 42, 0.08);
        }

        .stat-card h3 {
            font-size: 0.95rem;
            color: #6b7280;
            margin-bottom: 10px;
        }

        .stat-card p {
            font-size: 2rem;
            font-weight: 700;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(15,23,42,0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #eef2f7;
            text-align: left;
            font-size: 0.95rem;
        }

        thead {
            background: #f1f5f9;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending { background: rgba(234, 179, 8, 0.2); color: #92400e; }
        .status-accepted, .status-preparing { background: rgba(59, 130, 246, 0.2); color: #1e3a8a; }
        .status-delivered { background: rgba(34, 197, 94, 0.2); color: #166534; }
        .status-cancelled { background: rgba(248, 113, 113, 0.2); color: #b91c1c; }

        .weather-banner {
            background: #fff4e6;
            border-left: 6px solid #f97316;
            padding: 15px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .status-chip {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 999px;
            font-weight: 600;
        }

        .status-open {
            background: rgba(34, 197, 94, 0.15);
            color: #15803d;
        }

        .status-closed {
            background: rgba(248, 113, 113, 0.15);
            color: #b91c1c;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">Welcome, <?php echo htmlspecialchars($restaurant['restaurant_name']); ?></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="menu.php">Menu</a>
            <a href="orders.php">Orders</a>
            <a href="open_close.php">Open/Close</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <p><?php echo htmlspecialchars($restaurant['city_name']); ?> &middot; 
                <span class="status-chip status-<?php echo $restaurant['is_open'] ? 'open' : 'closed'; ?>">
                    <?php echo $restaurant['is_open'] ? 'Currently Open' : 'Currently Closed'; ?>
                </span>
            </p>
        </div>

        <?php if ($weather_alert): ?>
            <div class="weather-banner">
                <strong>Weather Alert (<?php echo ucfirst($weather_alert['impact_level']); ?>)</strong>
                <p><?php echo htmlspecialchars($weather_alert['condition_type']); ?> &middot; Delay: <?php echo $weather_alert['delay_minutes']; ?> min</p>
                <?php if (!empty($weather_alert['description'])): ?>
                    <p><?php echo htmlspecialchars($weather_alert['description']); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Today's Orders</h3>
                <p><?php echo $stats['today']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Pending Orders</h3>
                <p><?php echo $stats['pending']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Completed Orders</h3>
                <p><?php echo $stats['completed']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Orders</h3>
                <p><?php echo $stats['total']; ?></p>
            </div>
        </div>

        <div class="grid">
            <div class="card">
                <h3>Recent Orders</h3>
                <table>
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_orders)): ?>
                            <tr><td colspan="4">No orders found yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['order_id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td>PKR <?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo str_replace(' ', '_', strtolower($order['order_status'])); ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h3>Operations</h3>
                <p>Keep your restaurant status updated to ensure customers can order at the right time.</p>
                <p style="margin-top:15px;">Current Status:</p>
                <p class="status-chip status-<?php echo $restaurant['is_open'] ? 'open' : 'closed'; ?>">
                    <?php echo $restaurant['is_open'] ? 'Open for Orders' : 'Closed'; ?>
                </p>
                <p style="margin-top:15px;color:#6b7280;font-size:0.9rem;">
                    Need to change availability? Submit an open/close request to the admin panel.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
