<?php
include '../config.php';

if (!isset($_SESSION['rider_id'])) {
    header("Location: login.php");
    exit();
}

$rider_id = (int) $_SESSION['rider_id'];

$stats = [
    'assigned' => 0,
    'completed' => 0,
    'in_progress' => 0
];

$assigned_query = "SELECT COUNT(*) as count FROM customer_orders
                   WHERE rider_id = '$rider_id' AND order_status IN ('ready','picked_up','on_the_way')";
$completed_query = "SELECT COUNT(*) as count FROM customer_orders
                    WHERE rider_id = '$rider_id' AND order_status = 'delivered'";
$in_progress_query = "SELECT COUNT(*) as count FROM customer_orders
                      WHERE rider_id = '$rider_id' AND order_status NOT IN ('delivered','cancelled','rejected')";

foreach ([
    'assigned' => $assigned_query,
    'completed' => $completed_query,
    'in_progress' => $in_progress_query
] as $key => $sql) {
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $stats[$key] = (int) mysqli_fetch_assoc($result)['count'];
    }
}

$recent_orders = [];
$recent_query = "SELECT o.order_id, o.order_status, o.total_amount, o.order_date, r.restaurant_name, c.customer_name
                 FROM customer_orders o
                 JOIN restaurant_users r ON o.restaurant_id = r.restaurant_id
                 JOIN customer_users c ON o.customer_id = c.customer_id
                 WHERE o.rider_id = '$rider_id'
                 ORDER BY o.order_date DESC LIMIT 5";
$recent_result = mysqli_query($conn, $recent_query);
if ($recent_result) {
    while ($row = mysqli_fetch_assoc($recent_result)) {
        $recent_orders[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rider Dashboard</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; }
        .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:20px; margin-top:20px; }
        .stat-card { background:#fff; padding:20px; border-radius:15px; box-shadow:0 15px 35px rgba(15,23,42,0.08); }
        .stat-card h3 { margin-bottom:8px; color:#6b7280; }
        .stat-card p { font-size:2rem; font-weight:700; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:15px; overflow:hidden; box-shadow:0 15px 35px rgba(15,23,42,0.08); margin-top:25px; }
        th, td { padding:14px; border-bottom:1px solid #eef2f7; text-align:left; }
        thead { background:#f1f5f9; }
    </style>
</head>
<body>
    <div class="navbar">
        <div><strong>Hello, <?php echo htmlspecialchars($_SESSION['rider_name']); ?></strong></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="orders.php">My Deliveries</a>
            <a href="history.php">History</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Your Performance</h1>
        <p>Track assignments and stay on top of deliveries.</p>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Active Assignments</h3>
                <p><?php echo $stats['assigned']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Deliveries in Progress</h3>
                <p><?php echo $stats['in_progress']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Completed Deliveries</h3>
                <p><?php echo $stats['completed']; ?></p>
            </div>
        </div>

        <h2 style="margin-top:30px;">Recent Deliveries</h2>
        <?php if (empty($recent_orders)): ?>
            <p>No deliveries yet. Check the orders tab for assignments.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Restaurant</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th>Amount</th>
                        <th>Assigned</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['order_id']; ?></td>
                            <td><?php echo htmlspecialchars($order['restaurant_name']); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td><?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?></td>
                            <td>PKR <?php echo number_format($order['total_amount'], 2); ?></td>
                            <td><?php echo date('M d, Y h:i A', strtotime($order['order_date'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
