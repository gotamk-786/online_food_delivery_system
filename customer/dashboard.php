<?php
include '../config.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = (int) $_SESSION['customer_id'];

$customer_query = "SELECT cu.*, c.city_name
                   FROM customer_users cu
                   LEFT JOIN cities c ON cu.city_id = c.city_id
                   WHERE cu.customer_id = '$customer_id'
                   LIMIT 1";
$customer_result = mysqli_query($conn, $customer_query);
$customer = mysqli_fetch_assoc($customer_result);

if (!$customer) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$weather_alert = null;
if (!empty($customer['city_id'])) {
    $weather_query = "SELECT *
                      FROM weather_records
                      WHERE city_id = '{$customer['city_id']}' AND is_active = 1
                      ORDER BY FIELD(impact_level,'severe','moderate','low'), updated_at DESC
                      LIMIT 1";
    $weather_result = mysqli_query($conn, $weather_query);
    $weather_alert = mysqli_fetch_assoc($weather_result);
}

$recent_orders = [];
$orders_query = "SELECT o.order_id, o.order_status, o.total_amount, o.order_date, r.restaurant_name
                 FROM customer_orders o
                 JOIN restaurant_users r ON o.restaurant_id = r.restaurant_id
                 WHERE o.customer_id = '$customer_id'
                 ORDER BY o.order_date DESC LIMIT 5";
$orders_result = mysqli_query($conn, $orders_query);
if ($orders_result) {
    while ($row = mysqli_fetch_assoc($orders_result)) {
        $recent_orders[] = $row;
    }
}

$recommended = [];
$recommend_query = "SELECT restaurant_id, restaurant_name, cuisine_type, rating, is_open
                    FROM restaurant_users
                    WHERE city_id = '{$customer['city_id']}' AND is_active = 1
                    ORDER BY rating DESC, restaurant_name ASC
                    LIMIT 6";
$recommend_result = mysqli_query($conn, $recommend_query);
if ($recommend_result) {
    while ($row = mysqli_fetch_assoc($recommend_result)) {
        $recommended[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; }
        .subtitle { color:#6b7280; margin-top:5px; }
        .weather-banner { background:#fff4e6; border-left:6px solid #fbbf24; padding:15px; border-radius:12px; margin-top:20px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:20px; margin-top:25px; }
        .card { background:#fff; border-radius:15px; padding:20px; box-shadow:0 15px 35px rgba(15,23,42,0.08); }
        .card h3 { margin-bottom:10px; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:10px; border-bottom:1px solid #eef2f7; text-align:left; font-size:0.95rem; }
        thead { background:#f1f5f9; }
        .restaurant-card { border:1px solid #e5e7eb; padding:15px; border-radius:12px; margin-bottom:15px; }
        .status-chip { display:inline-block; padding:4px 12px; border-radius:999px; font-size:0.8rem; font-weight:600; }
        .open { background:rgba(34,197,94,0.15); color:#15803d; }
        .closed { background:rgba(248,113,113,0.15); color:#b91c1c; }
        .btn { display:inline-block; margin-top:10px; padding:10px 16px; border-radius:10px; text-decoration:none; font-weight:600; color:#fff; background:#667eea; }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <strong>Hi <?php echo htmlspecialchars($customer['customer_name']); ?></strong>
        </div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="orders.php">Orders</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Welcome back!</h1>
        <p class="subtitle">City: <?php echo htmlspecialchars($customer['city_name'] ?? 'N/A'); ?></p>

        <?php if ($weather_alert): ?>
            <div class="weather-banner">
                <strong>Weather Update (<?php echo ucfirst($weather_alert['impact_level']); ?>)</strong>
                <p><?php echo htmlspecialchars($weather_alert['condition_type']); ?> · Delay: <?php echo $weather_alert['delay_minutes']; ?> min</p>
                <?php if (!empty($weather_alert['description'])): ?>
                    <p><?php echo htmlspecialchars($weather_alert['description']); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grid">
            <div class="card">
                <h3>Recent Orders</h3>
                <?php if (empty($recent_orders)): ?>
                    <p>You haven't placed any orders yet.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Restaurant</th>
                                <th>Status</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['order_id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['restaurant_name']); ?></td>
                                    <td><?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?></td>
                                    <td>PKR <?php echo number_format($order['total_amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <a href="orders.php" class="btn">Track Orders</a>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Recommended Restaurants</h3>
                <?php if (empty($recommended)): ?>
                    <p>No restaurants available in your city yet. Please check back later.</p>
                <?php else: ?>
                    <?php foreach ($recommended as $restaurant): ?>
                        <div class="restaurant-card">
                            <strong><?php echo htmlspecialchars($restaurant['restaurant_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($restaurant['cuisine_type'] ?? 'Various'); ?></small><br>
                            <span class="status-chip <?php echo $restaurant['is_open'] ? 'open' : 'closed'; ?>">
                                <?php echo $restaurant['is_open'] ? 'Open Now' : 'Closed'; ?>
                            </span>
                            <p style="margin-top:8px;">Rating: <?php echo number_format($restaurant['rating'], 1); ?>/5</p>
                            <a href="menu.php?restaurant_id=<?php echo (int) $restaurant['restaurant_id']; ?>" class="btn">View Menu</a>
                        </div>
                    <?php endforeach; ?>
                    <a href="restaurants.php" class="btn">Browse All</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
