<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include '../config.php';

$order_statuses = [
    'pending', 'accepted', 'preparing', 'ready',
    'picked_up', 'on_the_way', 'delivered', 'cancelled', 'rejected'
];
$admin_allowed_statuses = ['accepted', 'cancelled', 'rejected']; // admin can only accept/cancel/reject
$admin_allowed_transitions = [
    'pending'   => ['accepted', 'cancelled', 'rejected'],
    'accepted'  => ['cancelled'],
    'preparing' => ['cancelled'],
    'ready'     => ['cancelled']
];

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['assign_rider'])) {
        $order_id = (int) ($_POST['order_id'] ?? 0);
        $rider_id = (int) ($_POST['rider_id'] ?? 0);

        if ($order_id > 0 && $rider_id > 0) {
            $assign_query = "UPDATE customer_orders SET rider_id = '$rider_id' WHERE order_id = '$order_id'";
            if (mysqli_query($conn, $assign_query)) {
                $message = "Rider assigned to order #{$order_id}.";
                $message_type = "success";
            } else {
                $message = "Unable to assign rider: " . mysqli_error($conn);
                $message_type = "error";
            }
        } else {
            $message = "Please select a rider to assign.";
            $message_type = "error";
        }
    } elseif (isset($_POST['change_status'])) {
        $order_id = (int) ($_POST['order_id'] ?? 0);
        $status = clean_input($_POST['status'] ?? '');

        if ($order_id > 0 && in_array($status, $admin_allowed_statuses, true)) {
            $current_result = mysqli_query($conn, "SELECT order_status FROM customer_orders WHERE order_id = '$order_id' LIMIT 1");
            if ($current_result && mysqli_num_rows($current_result) === 1) {
                $current_status = mysqli_fetch_assoc($current_result)['order_status'];

                // Admin can only move early statuses: accept or cancel/reject
                if (isset($admin_allowed_transitions[$current_status]) && in_array($status, $admin_allowed_transitions[$current_status], true)) {
                    $update_fields = "order_status = '$status'";
                    $timestamp_field = '';

                    if ($status === 'accepted') {
                        $timestamp_field = 'accepted_at = NOW()';
                    }

                    if (!empty($timestamp_field)) {
                        $update_fields .= ", $timestamp_field";
                    }

                    $status_query = "UPDATE customer_orders SET $update_fields WHERE order_id = '$order_id'";
                    if (mysqli_query($conn, $status_query)) {
                        $message = "Order #{$order_id} marked as " . ucwords(str_replace('_', ' ', $status)) . ".";
                        $message_type = "success";
                    } else {
                        $message = "Unable to update order status: " . mysqli_error($conn);
                        $message_type = "error";
                    }
                } else {
                    $message = "Invalid status change for admin on the current order state.";
                    $message_type = "error";
                }
            } else {
                $message = "Order not found.";
                $message_type = "error";
            }
        } else {
            $message = "Invalid status selected.";
            $message_type = "error";
        }
    }
}

$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : 'all';
$date_filter = isset($_GET['date']) ? clean_input($_GET['date']) : '';
$conditions = [];

if ($status_filter !== 'all' && in_array($status_filter, $order_statuses, true)) {
    $conditions[] = "o.order_status = '$status_filter'";
} else {
    $status_filter = 'all';
}

if (!empty($date_filter)) {
    if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date_filter)) {
        $conditions[] = "DATE(o.order_date) = '$date_filter'";
    } else {
        $date_filter = '';
    }
}

$where_clause = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

$orders = [];
$order_ids = [];
$orders_query = "SELECT 
        o.*, 
        c.customer_name, 
        c.email AS customer_email,
        r.restaurant_name,
        r.phone AS restaurant_phone,
        rd.rider_name,
        rd.phone AS rider_phone,
        city.city_name AS restaurant_city,
        city.city_id AS restaurant_city_id
    FROM customer_orders o
    LEFT JOIN customer_users c ON o.customer_id = c.customer_id
    LEFT JOIN restaurant_users r ON o.restaurant_id = r.restaurant_id
    LEFT JOIN rider_users rd ON o.rider_id = rd.rider_id
    LEFT JOIN cities city ON r.city_id = city.city_id
    $where_clause
    ORDER BY o.order_date DESC";

$orders_result = mysqli_query($conn, $orders_query);
if ($orders_result) {
    while ($row = mysqli_fetch_assoc($orders_result)) {
        $orders[] = $row;
        $order_ids[] = (int) $row['order_id'];
    }
}

$order_items_map = [];
if (!empty($order_ids)) {
    $id_list = implode(',', array_map('intval', $order_ids));
    $items_query = "SELECT oi.*, mi.image_url 
                    FROM order_items oi
                    LEFT JOIN menu_items mi ON oi.item_id = mi.item_id
                    WHERE oi.order_id IN ($id_list)
                    ORDER BY oi.order_id, oi.order_item_id";
    $items_result = mysqli_query($conn, $items_query);
    if ($items_result) {
        while ($item = mysqli_fetch_assoc($items_result)) {
            $order_items_map[$item['order_id']][] = $item;
        }
    }
}

$riders_list = [];
$riders_query = "SELECT r.rider_id, r.rider_name, r.city_id, c.city_name
                 FROM rider_users r
                 LEFT JOIN cities c ON r.city_id = c.city_id
                 WHERE r.is_active = 1
                 ORDER BY c.city_name, r.rider_name";
$riders_result = mysqli_query($conn, $riders_query);
if ($riders_result) {
    while ($row = mysqli_fetch_assoc($riders_result)) {
        $riders_list[] = $row;
    }
}

$summary = [
    'total' => count($orders),
    'assigned' => 0,
    'pending' => 0,
    'delivered' => 0
];

foreach ($orders as $order) {
    if (!empty($order['rider_id'])) {
        $summary['assigned']++;
    }
    if ($order['order_status'] === 'pending') {
        $summary['pending']++;
    }
    if ($order['order_status'] === 'delivered') {
        $summary['delivered']++;
    }
}

$order_details_map = [];
foreach ($orders as $order) {
    $order_id = (int) $order['order_id'];
    $order_details_map[$order_id] = [
        'order_id' => $order_id,
        'customer_name' => $order['customer_name'],
        'customer_phone' => $order['customer_phone'],
        'delivery_address' => $order['delivery_address'],
        'order_status' => $order['order_status'],
        'total_amount' => $order['total_amount'],
        'payment_method' => $order['payment_method'],
        'payment_status' => $order['payment_status'],
        'restaurant_name' => $order['restaurant_name'],
        'rider_name' => $order['rider_name'],
        'rider_phone' => $order['rider_phone'],
        'order_date' => $order['order_date'],
        'special_instructions' => $order['special_instructions'],
        'items' => []
    ];

    if (!empty($order_items_map[$order_id])) {
        foreach ($order_items_map[$order_id] as $item) {
            $order_details_map[$order_id]['items'][] = [
                'item_name' => $item['item_name'],
                'quantity' => (int) $item['quantity'],
                'item_price' => $item['item_price'],
                'subtotal' => $item['subtotal']
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-size: 1.4rem;
            font-weight: 600;
        }

        .navbar-user span {
            margin-right: 20px;
            font-weight: 600;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            padding: 8px 20px;
            border-radius: 30px;
            text-decoration: none;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.35);
        }

        .page-wrapper {
            display: flex;
        }

        /* Sidebar - match dashboard */
        .sidebar {
            position: fixed;
            left: 0;
            top: 60px;
            width: 260px;
            height: calc(100vh - 60px);
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
            z-index: 50;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }

        .sidebar-menu li {
            margin: 5px 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            font-weight: 600;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: linear-gradient(90deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }

        .sidebar-menu a .icon {
            margin-right: 12px;
            font-size: 1.3em;
        }

        .main-content {
            margin-left: 260px;
            padding: 30px;
        }

        .page-header h1 {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }

        .filters-card, .data-card {
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 15px 35px rgba(15, 23, 42, 0.08);
            margin-bottom: 20px;
        }

        .filters-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        .filters-form select,
        .filters-form input {
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            min-width: 200px;
        }

        .primary-btn, .secondary-btn {
            border: none;
            border-radius: 10px;
            padding: 12px 20px;
            font-weight: 600;
            cursor: pointer;
        }

        .primary-btn {
            background: #2563eb;
            color: #fff;
        }

        .secondary-btn {
            background: transparent;
            border: 1px solid #cdd5ea;
            color: #374151;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .stat-card {
            background: #fff;
            padding: 18px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(15,23,42,0.08);
        }

        .stat-title {
            font-size: 0.9rem;
            color: #6b7280;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-top: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            border-bottom: 1px solid #eef2f7;
            text-align: left;
            font-size: 0.95rem;
        }

        thead {
            background: #f1f5f9;
        }

        tbody tr:hover {
            background: #f9fafb;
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
        .status-ready { background: rgba(16, 185, 129, 0.2); color: #065f46; }
        .status-picked_up, .status-on_the_way { background: rgba(14, 165, 233, 0.2); color: #0c4a6e; }
        .status-delivered { background: rgba(34, 197, 94, 0.2); color: #166534; }
        .status-cancelled, .status-rejected { background: rgba(248, 113, 113, 0.2); color: #b91c1c; }

        .actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .action-btn {
            border: none;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 0.85rem;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-outline {
            border: 1px solid #cbd5f5;
            background: transparent;
            color: #1d4ed8;
        }

        .btn-success {
            background: #16a34a;
            color: #fff;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #166534;
            border: 1px solid rgba(34, 197, 94, 0.25);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            color: #b91c1c;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        .modal {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 500;
            padding: 20px;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: #fff;
            border-radius: 15px;
            width: 100%;
            max-width: 600px;
            padding: 25px;
            position: relative;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .modal-body {
            max-height: 70vh;
            overflow-y: auto;
        }

        .modal-body label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .modal-body select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
        }

        .details-list {
            list-style: none;
            margin-top: 10px;
        }

        .details-list li {
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
        }

        @media (max-width: 1024px) {
            .page-wrapper {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
                display: flex;
                overflow-x: auto;
            }

            .sidebar ul {
                display: flex;
                width: 100%;
            }

            .sidebar li {
                flex: 1;
            }
        }

        @media (max-width: 768px) {
            .filters-form {
                flex-direction: column;
            }

            .actions {
                flex-direction: column;
            }
        }
    
        

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content, main.main-content { margin-left: 0; }
        }

    
        /* Sidebar (standardized) */
        .sidebar {
            position: fixed;
            left: 0;
            top: 60px;
            width: 260px;
            height: calc(100vh - 60px);
            background: #fff;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
            z-index: 50;
        }
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }
        .sidebar-menu li { margin: 5px 0; }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            font-weight: 600;
        }
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: linear-gradient(90deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        .sidebar-menu a .icon { margin-right: 12px; font-size: 1.3em; }
        .main-content, main.main-content { margin-left: 260px; }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content, main.main-content { margin-left: 0; }
        }

    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">Food Delivery Admin</div>
        <div class="navbar-user">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="page-wrapper">
                <div class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="admins.php"><i class="fas fa-user-shield"></i> Admins</a></li>
            <li><a href="cities.php"><i class="fas fa-city"></i> Cities</a></li>
            <li><a href="restaurant_requests.php"><i class="fas fa-utensils"></i> Restaurant Requests</a></li>
            <li><a href="restaurants.php"><i class="fas fa-store"></i> Manage Restaurants</a></li>
            <li><a href="riders.php"><i class="fas fa-motorcycle"></i> Manage Riders</a></li>
            <li><a href="orders.php" class="active"><i class="fas fa-shopping-cart"></i> Orders Management</a></li>
            <li><a href="weather.php"><i class="fas fa-cloud"></i> Weather Management</a></li>
            <li><a href="open_close_requests.php"><i class="fas fa-business-time"></i> Open/Close Requests</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
<main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Orders Management</h1>
                    <p>Monitor orders, assign riders, and keep deliveries on time.</p>
                </div>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="filters-card">
                <form method="GET" class="filters-form">
                    <div>
                        <label>Status</label><br>
                        <select name="status">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                            <?php foreach ($order_statuses as $status): ?>
                                <option value="<?php echo $status; ?>" <?php echo $status_filter === $status ? 'selected' : ''; ?>>
                                    <?php echo ucwords(str_replace('_', ' ', $status)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Order Date</label><br>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    <div style="align-self: flex-end;">
                        <button type="submit" class="primary-btn">Apply Filters</button>
                        <a href="orders.php" class="secondary-btn" style="margin-left: 10px;">Reset</a>
                    </div>
                </form>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <p class="stat-title">Orders Listed</p>
                    <p class="stat-value"><?php echo number_format($summary['total']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Rider Assigned</p>
                    <p class="stat-value"><?php echo number_format($summary['assigned']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Pending Orders</p>
                    <p class="stat-value"><?php echo number_format($summary['pending']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Delivered</p>
                    <p class="stat-value"><?php echo number_format($summary['delivered']); ?></p>
                </div>
            </div>

            <div class="data-card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Restaurant</th>
                                <th>Rider</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="7">No orders found for the selected filters.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?php echo (int) $order['order_id']; ?></strong><br>
                                            <small><?php echo date('M d, Y h:i A', strtotime($order['order_date'])); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($order['customer_phone']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($order['restaurant_name']); ?></strong><br>
                                            <small><?php echo $order['restaurant_city'] ? htmlspecialchars($order['restaurant_city']) : 'No City'; ?></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($order['rider_id'])): ?>
                                                <strong><?php echo htmlspecialchars($order['rider_name']); ?></strong><br>
                                                <small><?php echo htmlspecialchars($order['rider_phone']); ?></small>
                                            <?php else: ?>
                                                <span class="status-badge status-pending">Unassigned</span>
                                            <?php endif; ?>
                                            <button type="button"
                                                class="action-btn btn-outline"
                                                onclick="openAssignModal(<?php echo (int) $order['order_id']; ?>, <?php echo $order['restaurant_city_id'] ? (int) $order['restaurant_city_id'] : 'null'; ?>, <?php echo $order['rider_id'] ? (int) $order['rider_id'] : 'null'; ?>)">
                                                Assign Rider
                                            </button>
                                        </td>
                                        <td>
                                            PKR <?php echo number_format((float) $order['total_amount'], 2); ?><br>
                                            <small><?php echo ucfirst($order['payment_method']); ?>  <?php echo ucfirst($order['payment_status']); ?></small>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                                <?php echo ucwords(str_replace('_', ' ', $order['order_status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <?php $admin_targets = $admin_allowed_transitions[$order['order_status']] ?? []; ?>
                                                <?php if (!empty($admin_targets)): ?>
                                                    <form method="POST">
                                                        <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                                                        <select name="status">
                                                            <?php foreach ($admin_targets as $status): ?>
                                                                <option value="<?php echo $status; ?>" <?php echo $status === $order['order_status'] ? 'selected' : ''; ?>>
                                                                    <?php echo ucwords(str_replace('_', ' ', $status)); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button type="submit" name="change_status" class="action-btn btn-success">Update</button>
                                                    </form>
                                                <?php else: ?>
                                                    <em>Admin cannot change this status now.</em>
                                                <?php endif; ?>
                                                <button type="button" class="action-btn btn-outline" onclick="openOrderDetails(<?php echo (int) $order['order_id']; ?>)">
                                                    View Details
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div class="modal" id="assignModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Assign Rider</h2>
                <button class="secondary-btn" onclick="closeModal('assignModal')">&times;</button>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="order_id" id="assign_order_id">
                <input type="hidden" name="assign_rider" value="1">
                <label>Select Rider</label>
                <select name="rider_id" id="assign_rider_select" required></select>
                <div class="modal-actions" style="margin-top: 20px;">
                    <button type="button" class="secondary-btn" onclick="closeModal('assignModal')">Cancel</button>
                    <button type="submit" class="primary-btn">Assign</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="detailsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="details_title">Order Details</h2>
                <button class="secondary-btn" onclick="closeModal('detailsModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p><strong>Customer:</strong> <span id="details_customer"></span></p>
                <p><strong>Phone:</strong> <span id="details_phone"></span></p>
                <p><strong>Address:</strong> <span id="details_address"></span></p>
                <p><strong>Restaurant:</strong> <span id="details_restaurant"></span></p>
                <p><strong>Rider:</strong> <span id="details_rider"></span></p>
                <p><strong>Placed On:</strong> <span id="details_date"></span></p>
                <p><strong>Status:</strong> <span id="details_status"></span></p>
                <p><strong>Instructions:</strong> <span id="details_instructions"></span></p>
                <h3 style="margin-top: 20px;">Items</h3>
                <ul class="details-list" id="details_items"></ul>
                <p style="margin-top: 10px;"><strong>Total:</strong> PKR <span id="details_total"></span></p>
            </div>
        </div>
    </div>
    <script>
        const assignableRiders = <?php echo json_encode($riders_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const orderDetailsData = <?php echo json_encode($order_details_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

        function openModal(id) {
            document.getElementById(id).classList.add('show');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }

        function openAssignModal(orderId, cityId, riderId) {
            const select = document.getElementById('assign_rider_select');
            select.innerHTML = '';

            if (!assignableRiders.length) {
                const option = document.createElement('option');
                option.textContent = 'No active riders available';
                option.disabled = true;
                option.selected = true;
                select.appendChild(option);
                select.disabled = true;
            } else {
                select.disabled = false;
                const preferred = cityId ? assignableRiders.filter(r => parseInt(r.city_id, 10) === cityId) : [];
                const others = cityId ? assignableRiders.filter(r => parseInt(r.city_id, 10) !== cityId) : assignableRiders;

                const buildGroup = (title, list) => {
                    if (!list.length) return;
                    const group = document.createElement('optgroup');
                    group.label = title;
                    list.forEach(rider => {
                        const option = document.createElement('option');
                        option.value = rider.rider_id;
                        option.textContent = `${rider.rider_name} (${rider.city_name || 'No City'})`;
                        if (riderId && parseInt(riderId, 10) === parseInt(rider.rider_id, 10)) {
                            option.selected = true;
                        }
                        group.appendChild(option);
                    });
                    select.appendChild(group);
                };

                if (preferred.length) {
                    buildGroup('Same City Riders', preferred);
                }
                buildGroup(preferred.length ? 'Other Riders' : 'Available Riders', others);
            }

            document.getElementById('assign_order_id').value = orderId;
            openModal('assignModal');
        }

        function openOrderDetails(orderId) {
            const details = orderDetailsData[orderId];
            if (!details) return;

            document.getElementById('details_title').textContent = `Order #${orderId}`;
            document.getElementById('details_customer').textContent = details.customer_name || '-';
            document.getElementById('details_phone').textContent = details.customer_phone || '-';
            document.getElementById('details_address').textContent = details.delivery_address || '-';
            document.getElementById('details_restaurant').textContent = details.restaurant_name || '-';
            document.getElementById('details_rider').textContent = details.rider_name ? `${details.rider_name} (${details.rider_phone || 'No phone'})` : 'Not assigned';
            document.getElementById('details_date').textContent = new Date(details.order_date).toLocaleString();
            document.getElementById('details_status').textContent = details.order_status.replace(/_/g, ' ');
            document.getElementById('details_instructions').textContent = details.special_instructions || 'None';
            document.getElementById('details_total').textContent = Number(details.total_amount).toFixed(2);

            const list = document.getElementById('details_items');
            list.innerHTML = '';

            if (details.items && details.items.length) {
                details.items.forEach(item => {
                    const li = document.createElement('li');
                    li.innerHTML = `<span>${item.item_name}  ${item.quantity}</span><strong>PKR ${Number(item.subtotal).toFixed(2)}</strong>`;
                    list.appendChild(li);
                });
            } else {
                const li = document.createElement('li');
                li.textContent = 'No items recorded for this order.';
                list.appendChild(li);
            }

            openModal('detailsModal');
        }

        window.addEventListener('click', (event) => {
            document.querySelectorAll('.modal.show').forEach(modal => {
                if (event.target === modal) {
                    modal.classList.remove('show');
                }
            });
        });
    </script>
</body>
</html>

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }
        }
