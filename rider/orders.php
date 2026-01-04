<?php
include '../config.php';

if (!isset($_SESSION['rider_id'])) {
    header("Location: login.php");
    exit();
}

$rider_id = (int) $_SESSION['rider_id'];
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['action'])) {
    $order_id = (int) $_POST['order_id'];
    $action = $_POST['action'];

    $order_query = "SELECT order_status FROM customer_orders WHERE order_id = '$order_id' AND rider_id = '$rider_id' LIMIT 1";
    $order_result = mysqli_query($conn, $order_query);
    if ($order_result && mysqli_num_rows($order_result) === 1) {
        $order = mysqli_fetch_assoc($order_result);
        $status = $order['order_status'];

        if ($action === 'accept' && $status === 'ready') {
            $update = "UPDATE customer_orders SET order_status = 'picked_up', picked_up_at = NOW() WHERE order_id = '$order_id'";
            if (mysqli_query($conn, $update)) {
                $message = "Order #$order_id accepted and picked up.";
                $message_type = "success";
            } else {
                $message = "Failed to update order.";
                $message_type = "error";
            }
        } elseif ($action === 'out_for_delivery' && $status === 'picked_up') {
            $update = "UPDATE customer_orders SET order_status = 'on_the_way' WHERE order_id = '$order_id'";
            if (mysqli_query($conn, $update)) {
                $message = "Order #$order_id marked as out for delivery.";
                $message_type = "success";
            } else {
                $message = "Failed to update order.";
                $message_type = "error";
            }
        } elseif ($action === 'delivered' && $status === 'on_the_way') {
            $update = "UPDATE customer_orders SET order_status = 'delivered', delivered_at = NOW() WHERE order_id = '$order_id'";
            if (mysqli_query($conn, $update)) {
                mysqli_query($conn, "UPDATE rider_users SET total_deliveries = total_deliveries + 1 WHERE rider_id = '$rider_id'");
                $message = "Order #$order_id marked as delivered.";
                $message_type = "success";
            } else {
                $message = "Failed to update order.";
                $message_type = "error";
            }
        } else {
            $message = "Invalid action for current order status.";
            $message_type = "error";
        }
    }
}

$orders = [];
$orders_query = "SELECT o.*, r.restaurant_name, r.address AS restaurant_address, c.customer_name, c.phone AS customer_phone, c.address AS customer_address
                 FROM customer_orders o
                 JOIN restaurant_users r ON o.restaurant_id = r.restaurant_id
                 JOIN customer_users c ON o.customer_id = c.customer_id
                 WHERE o.rider_id = '$rider_id' AND o.order_status NOT IN ('delivered','cancelled','rejected')
                 ORDER BY FIELD(o.order_status,'ready','picked_up','on_the_way'), o.order_date ASC";
$orders_result = mysqli_query($conn, $orders_query);
if ($orders_result) {
    while ($row = mysqli_fetch_assoc($orders_result)) {
        $orders[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Deliveries</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; }
        .alert { padding:12px; border-radius:10px; margin-top:15px; font-weight:600; }
        .alert-success { background:rgba(34,197,94,0.15); color:#166534; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
        .orders { margin-top:25px; display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:20px; }
        .order-card { background:#fff; border-radius:15px; padding:20px; box-shadow:0 15px 35px rgba(15,23,42,0.08); }
        .order-card h3 { margin-bottom:5px; }
        .status { display:inline-block; padding:4px 12px; border-radius:999px; font-weight:600; margin-bottom:10px; }
        .status-ready { background:rgba(59,130,246,0.15); color:#1d4ed8; }
        .status-picked_up { background:rgba(16,185,129,0.15); color:#047857; }
        .status-on_the_way { background:rgba(14,165,233,0.15); color:#0c4a6e; }
        .btn { padding:8px 12px; border:none; border-radius:10px; font-weight:600; cursor:pointer; color:#fff; }
        .btn-primary { background:#0ea5e9; }
        .btn-dark { background:#1f2933; }
        .btn-success { background:#10b981; }
        form { display:inline; }
    </style>
</head>
<body>
    <div class="navbar">
        <div><strong>My Deliveries</strong></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="orders.php">My Deliveries</a>
            <a href="history.php">History</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Assigned Orders</h1>
        <p>Follow each delivery through completion. Customers and restaurants see these updates instantly.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="orders">
            <?php if (empty($orders)): ?>
                <p>No active deliveries. Check back once an order is assigned.</p>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <h3>#<?php echo $order['order_id']; ?> · <?php echo htmlspecialchars($order['restaurant_name']); ?></h3>
                        <p>Pickup: <?php echo htmlspecialchars($order['restaurant_address']); ?></p>
                        <p>Drop-off: <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                        <p>Customer: <?php echo htmlspecialchars($order['customer_name']); ?> (<?php echo htmlspecialchars($order['customer_phone']); ?>)</p>
                        <p>Total: PKR <?php echo number_format($order['total_amount'], 2); ?></p>
                        <p><small>Assigned: <?php echo date('M d, Y h:i A', strtotime($order['order_date'])); ?></small></p>
                        <span class="status status-<?php echo str_replace(' ', '_', strtolower($order['order_status'])); ?>">
                            <?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?>
                        </span>
                        <div style="margin-top:12px;">
                            <?php if ($order['order_status'] === 'ready'): ?>
                                <form method="POST">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                                    <button type="submit" name="action" value="accept" class="btn btn-primary">Accept Order</button>
                                </form>
                            <?php elseif ($order['order_status'] === 'picked_up'): ?>
                                <form method="POST">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                                    <button type="submit" name="action" value="out_for_delivery" class="btn btn-dark">Out for Delivery</button>
                                </form>
                            <?php elseif ($order['order_status'] === 'on_the_way'): ?>
                                <form method="POST">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                                    <button type="submit" name="action" value="delivered" class="btn btn-success">Mark Delivered</button>
                                </form>
                            <?php else: ?>
                                <em>Waiting for next status update.</em>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
