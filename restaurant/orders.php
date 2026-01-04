<?php
include '../config.php';

if (!isset($_SESSION['restaurant_id'])) {
    header("Location: login.php");
    exit();
}

$restaurant_id = (int) $_SESSION['restaurant_id'];
$message = '';
$message_type = '';

$allowed_actions = [
    'accept' => 'accepted',
    'reject' => 'rejected',
    'prepare' => 'preparing',
    'ready' => 'ready'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_action'])) {
    $order_id = (int) ($_POST['order_id'] ?? 0);
    $action = $_POST['order_action'];

    if ($order_id > 0 && isset($allowed_actions[$action])) {
        $current_query = mysqli_query($conn, "SELECT order_status FROM customer_orders WHERE order_id = '$order_id' AND restaurant_id = '$restaurant_id' LIMIT 1");
        if ($current_query && mysqli_num_rows($current_query) === 1) {
            $current_status = mysqli_fetch_assoc($current_query)['order_status'];
            $target_status = $allowed_actions[$action];

            $allowed_transitions = [
                'pending' => ['accepted', 'rejected'],
                'accepted' => ['preparing'],
                'preparing' => ['ready']
            ];

            if (isset($allowed_transitions[$current_status]) && in_array($target_status, $allowed_transitions[$current_status], true)) {
                mysqli_begin_transaction($conn);
                try {
                    $timestamp_field = '';
                    if ($target_status === 'accepted') {
                        $timestamp_field = ", accepted_at = NOW()";
                    } elseif ($target_status === 'ready') {
                        $timestamp_field = ", ready_at = NOW()";
                    }

                    $update = "UPDATE customer_orders SET order_status = '$target_status' $timestamp_field WHERE order_id = '$order_id'";
                    if (!mysqli_query($conn, $update)) {
                        throw new Exception('Order update failed: ' . mysqli_error($conn));
                    }

                    $audit = "INSERT INTO order_status_audit (order_id, old_status, new_status, changed_by)
                              VALUES ('$order_id', '$current_status', '$target_status', 'restaurant_portal')";
                    if (!mysqli_query($conn, $audit)) {
                        throw new Exception('Audit insert failed: ' . mysqli_error($conn));
                    }

                    mysqli_commit($conn);
                    $message = "Order #$order_id moved to " . ucfirst($target_status) . ".";
                    $message_type = "success";
                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $message = "Failed to update order: " . $e->getMessage();
                    $message_type = "error";
                }
            } else {
                $message = "Invalid action for current order status.";
                $message_type = "error";
            }
        }
    }
}

$status_filter = $_GET['status'] ?? 'all';
$valid_statuses = ['all','pending','accepted','preparing','ready','picked_up','on_the_way','delivered','rejected','cancelled'];
if (!in_array($status_filter, $valid_statuses, true)) {
    $status_filter = 'all';
}

$where = "WHERE o.restaurant_id = '$restaurant_id'";
if ($status_filter !== 'all') {
    $where .= " AND o.order_status = '$status_filter'";
}

$orders = [];
$orders_query = "SELECT o.*, c.customer_name, c.phone as customer_phone
                 FROM customer_orders o
                 JOIN customer_users c ON o.customer_id = c.customer_id
                 $where
                 ORDER BY o.order_date DESC";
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
    <title>Manage Orders - Restaurant Portal</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#f093fb 0%,#f5576c 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; margin-bottom:10px; }
        .alert { padding:15px; border-radius:12px; margin-bottom:20px; font-weight:600; }
        .alert-success { background:rgba(34,197,94,0.15); color:#166534; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
        .filters { margin:15px 0; }
        select { padding:10px; border-radius:10px; border:1px solid #d1d5db; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:15px; overflow:hidden; box-shadow:0 15px 35px rgba(15,23,42,0.08); }
        th, td { padding:14px; border-bottom:1px solid #eef2f7; text-align:left; font-size:0.95rem; }
        thead { background:#f1f5f9; }
        .status-badge { padding:6px 12px; border-radius:999px; font-size:0.85rem; font-weight:600; display:inline-block; }
        .status-pending { background:rgba(234,179,8,0.2); color:#92400e; }
        .status-accepted, .status-preparing { background:rgba(59,130,246,0.2); color:#1e3a8a; }
        .status-ready { background:rgba(16,185,129,0.2); color:#065f46; }
        .status-picked_up { background:rgba(14,165,233,0.2); color:#0c4a6e; }
        .status-on_the_way { background:rgba(14,165,233,0.2); color:#0c4a6e; }
        .status-delivered { background:rgba(34,197,94,0.2); color:#166534; }
        .status-rejected, .status-cancelled { background:rgba(248,113,113,0.2); color:#b91c1c; }
        .actions form { display:flex; gap:6px; flex-wrap:wrap; margin-top:8px; }
        .actions button { border:none; border-radius:8px; padding:8px 12px; font-weight:600; cursor:pointer; }
        .btn-accept { background:#059669; color:#fff; }
        .btn-reject { background:#dc2626; color:#fff; }
        .btn-secondary { background:#1f2933; color:#fff; }
    </style>
</head>
<body>
    <div class="navbar">
        <div>Restaurant Orders</div>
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
        <h1>Incoming Orders</h1>
        <p>Control your order lifecycle: accept, prepare, and mark ready.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="filters">
            <form method="GET">
                <label>Filter by Status</label>
                <select name="status" onchange="this.form.submit()">
                    <?php foreach ($valid_statuses as $status): ?>
                        <option value="<?php echo $status; ?>" <?php echo $status_filter === $status ? 'selected' : ''; ?>>
                            <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Summary</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="5">No orders found for selected filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <strong>#<?php echo $order['order_id']; ?></strong><br>
                                <small><?php echo date('M d, Y h:i A', strtotime($order['order_date'])); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong><br>
                                <small><?php echo htmlspecialchars($order['customer_phone']); ?></small>
                            </td>
                            <td>
                                PKR <?php echo number_format($order['total_amount'], 2); ?><br>
                                Payment: <?php echo ucfirst($order['payment_method']); ?> (<?php echo ucfirst($order['payment_status']); ?>)
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo str_replace(' ', '_', strtolower($order['order_status'])); ?>">
                                    <?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                    $status = $order['order_status'];
                                    $buttons = [];
                                    if ($status === 'pending') {
                                        $buttons = [
                                            ['action' => 'accept', 'label' => 'Accept', 'class' => 'btn-accept'],
                                            ['action' => 'reject', 'label' => 'Reject', 'class' => 'btn-reject']
                                        ];
                                    } elseif ($status === 'accepted') {
                                        $buttons = [
                                            ['action' => 'prepare', 'label' => 'Mark Preparing', 'class' => 'btn-secondary']
                                        ];
                                    } elseif ($status === 'preparing') {
                                        $buttons = [
                                            ['action' => 'ready', 'label' => 'Mark Ready', 'class' => 'btn-accept']
                                        ];
                                    }
                                ?>
                                <?php if (empty($buttons)): ?>
                                    <em>Waiting for rider/admin updates</em>
                                <?php else: ?>
                                    <form method="POST" class="actions">
                                        <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                                        <?php foreach ($buttons as $btn): ?>
                                            <button type="submit" name="order_action" value="<?php echo $btn['action']; ?>" class="<?php echo $btn['class']; ?>">
                                                <?php echo $btn['label']; ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
