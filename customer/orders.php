<?php
include '../config.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = (int) $_SESSION['customer_id'];
$status_filter = $_GET['status'] ?? 'all';
$statuses = ['all','pending','accepted','preparing','ready','picked_up','on_the_way','delivered','rejected','cancelled'];
if (!in_array($status_filter, $statuses, true)) {
    $status_filter = 'all';
}

$where = "WHERE o.customer_id = '$customer_id'";
if ($status_filter !== 'all') {
    $where .= " AND o.order_status = '$status_filter'";
}

$orders = [];
$query = "SELECT o.*, r.restaurant_name
          FROM customer_orders o
          JOIN restaurant_users r ON o.restaurant_id = r.restaurant_id
          $where
          ORDER BY o.order_date DESC";
$result = mysqli_query($conn, $query);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $orders[] = $row;
    }
}

$placed = isset($_GET['placed']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Orders</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; }
        .filters { margin-top:20px; }
        select { padding:10px; border-radius:10px; border:1px solid #d1d5db; }
        .orders { margin-top:25px; }
        .order-card { background:#fff; padding:20px; border-radius:15px; box-shadow:0 15px 35px rgba(15,23,42,0.08); margin-bottom:20px; }
        .status-badge { padding:6px 12px; border-radius:999px; font-weight:600; font-size:0.85rem; display:inline-block; }
        .timeline { margin-top:10px; display:flex; gap:10px; flex-wrap:wrap; }
        .timeline-step { padding:6px 12px; border-radius:999px; background:#e5e7eb; font-size:0.85rem; }
        .timeline-step.active { background:#667eea; color:#fff; }
        .alert { padding:12px; border-radius:10px; margin-top:15px; background:rgba(34,197,94,0.15); color:#166534; font-weight:600; }
    </style>
</head>
<body>
    <div class="navbar">
        <div><strong>Your Orders</strong></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="orders.php">Orders</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Track Your Deliveries</h1>
        <?php if ($placed): ?>
            <div class="alert">Order placed successfully! We'll keep you updated.</div>
        <?php endif; ?>

        <div class="filters">
            <form method="GET">
                <label>Filter by status:</label>
                <select name="status" onchange="this.form.submit()">
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?php echo $status; ?>" <?php echo $status_filter === $status ? 'selected' : ''; ?>>
                            <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="orders">
            <?php if (empty($orders)): ?>
                <p>No orders found.</p>
            <?php else: ?>
                <?php foreach ($orders as $order): 
                    $steps = ['pending','accepted','preparing','ready','picked_up','on_the_way','delivered'];
                ?>
                    <div class="order-card">
                        <h3>#<?php echo $order['order_id']; ?> - <?php echo htmlspecialchars($order['restaurant_name']); ?></h3>
                        <p><?php echo date('M d, Y h:i A', strtotime($order['order_date'])); ?></p>
                        <p>Total: PKR <?php echo number_format($order['total_amount'], 2); ?> · Payment: <?php echo ucfirst($order['payment_method']); ?> (<?php echo ucfirst($order['payment_status']); ?>)</p>
                        <span class="status-badge"><?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?></span>
                        <div class="timeline">
                            <?php foreach ($steps as $step): ?>
                                <div class="timeline-step <?php echo ($step === $order['order_status']) ? 'active' : ''; ?>">
                                    <?php echo ucwords(str_replace('_', ' ', $step)); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!empty($order['special_instructions'])): ?>
                            <p style="margin-top:10px;"><strong>Note:</strong> <?php echo htmlspecialchars($order['special_instructions']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
