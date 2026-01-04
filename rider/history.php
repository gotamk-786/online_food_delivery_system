<?php
include '../config.php';

if (!isset($_SESSION['rider_id'])) {
    header("Location: login.php");
    exit();
}

$rider_id = (int) $_SESSION['rider_id'];

$history = [];
$history_query = "SELECT o.order_id, o.total_amount, o.delivery_address, o.delivered_at, r.restaurant_name, c.customer_name
                  FROM customer_orders o
                  JOIN restaurant_users r ON o.restaurant_id = r.restaurant_id
                  JOIN customer_users c ON o.customer_id = c.customer_id
                  WHERE o.rider_id = '$rider_id' AND o.order_status = 'delivered'
                  ORDER BY o.delivered_at DESC";
$history_result = mysqli_query($conn, $history_query);
if ($history_result) {
    while ($row = mysqli_fetch_assoc($history_result)) {
        $history[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery History</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:15px; overflow:hidden; box-shadow:0 15px 35px rgba(15,23,42,0.08); margin-top:20px; }
        th, td { padding:14px; border-bottom:1px solid #eef2f7; text-align:left; }
        thead { background:#f1f5f9; }
    </style>
</head>
<body>
    <div class="navbar">
        <div><strong>Delivery History</strong></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="orders.php">My Deliveries</a>
            <a href="history.php">History</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Completed Deliveries</h1>
        <p>Review all deliveries you've completed so far.</p>

        <?php if (empty($history)): ?>
            <p>No completed deliveries yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Restaurant</th>
                        <th>Customer</th>
                        <th>Delivery Address</th>
                        <th>Amount</th>
                        <th>Delivered At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $order): ?>
                        <tr>
                            <td>#<?php echo $order['order_id']; ?></td>
                            <td><?php echo htmlspecialchars($order['restaurant_name']); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($order['delivery_address']); ?></td>
                            <td>PKR <?php echo number_format($order['total_amount'], 2); ?></td>
                            <td><?php echo $order['delivered_at'] ? date('M d, Y h:i A', strtotime($order['delivered_at'])) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
