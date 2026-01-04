<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include '../config.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_action'])) {
    $request_id = (int) ($_POST['request_id'] ?? 0);
    $action = $_POST['request_action'];
    $admin_response = clean_input($_POST['admin_response'] ?? '');

    if ($request_id > 0 && in_array($action, ['approve', 'reject'])) {
        $req_query = "SELECT * FROM restaurant_open_close_requests WHERE request_id = '$request_id'";
        $req_result = mysqli_query($conn, $req_query);

        if ($req_result && mysqli_num_rows($req_result) === 1) {
            $request = mysqli_fetch_assoc($req_result);

            if ($request['status'] !== 'pending') {
                $message = "Request already processed.";
                $message_type = "error";
            } else {
                $restaurant_id = (int) $request['restaurant_id'];
                $new_status = $action === 'approve' ? 'approved' : 'rejected';
                $update_request = "UPDATE restaurant_open_close_requests SET status = '$new_status', admin_response = '$admin_response', responded_at = NOW() WHERE request_id = '$request_id'";

                if (mysqli_query($conn, $update_request)) {
                    if ($action === 'approve') {
                        $open_flag = $request['request_type'] === 'open' ? 1 : 0;
                        $hours_flag = $open_flag ? 0 : 1;
                        mysqli_query($conn, "UPDATE restaurant_users SET is_open = $open_flag WHERE restaurant_id = '$restaurant_id'");
                        mysqli_query($conn, "UPDATE restaurant_hours SET is_closed = $hours_flag WHERE restaurant_id = '$restaurant_id'");
                        $message = "Request approved and restaurant status updated.";
                    } else {
                        $message = "Request rejected successfully.";
                    }
                    $message_type = "success";
                } else {
                    $message = "Failed to update request: " . mysqli_error($conn);
                    $message_type = "error";
                }
            }
        } else {
            $message = "Request not found.";
            $message_type = "error";
        }
    }
}

$stats = [
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0
];

$status_result = mysqli_query($conn, "SELECT status, COUNT(*) AS total FROM restaurant_open_close_requests GROUP BY status");
if ($status_result) {
    while ($row = mysqli_fetch_assoc($status_result)) {
        $key = $row['status'];
        if (isset($stats[$key])) {
            $stats[$key] = (int) $row['total'];
        }
    }
}

$requests = [];
$requests_query = "SELECT r.*, ru.restaurant_name, ru.owner_name, ru.phone, c.city_name
                   FROM restaurant_open_close_requests r
                   JOIN restaurant_users ru ON r.restaurant_id = ru.restaurant_id
                   LEFT JOIN cities c ON ru.city_id = c.city_id
                   ORDER BY r.requested_at DESC";
$requests_result = mysqli_query($conn, $requests_query);
if ($requests_result) {
    while ($row = mysqli_fetch_assoc($requests_result)) {
        $requests[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open/Close Requests - Admin Panel</title>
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

        .page-header {
            margin-bottom: 25px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: #fff;
            padding: 18px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        .stat-title {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-top: 10px;
        }

        .data-card {
            background: #fff;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 15px 35px rgba(15, 23, 42, 0.08);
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
        .status-approved { background: rgba(34, 197, 94, 0.2); color: #166534; }
        .status-rejected { background: rgba(248, 113, 113, 0.2); color: #b91c1c; }

        .form-inline {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-inline textarea {
            width: 100%;
            min-height: 60px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            padding: 8px;
        }

        .form-inline button {
            padding: 8px 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            color: #fff;
        }

        .btn-approve { background: #059669; }
        .btn-reject { background: #dc2626; }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-success { background: rgba(34, 197, 94, 0.15); color: #166534; }
        .alert-error { background: rgba(239, 68, 68, 0.15); color: #b91c1c; }
    
        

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
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders Management</a></li>
            <li><a href="weather.php"><i class="fas fa-cloud"></i> Weather Management</a></li>
            <li><a href="open_close_requests.php" class="active"><i class="fas fa-business-time"></i> Open/Close Requests</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
<main class="main-content">
            <div class="page-header">
                <h1>Restaurant Open/Close Requests</h1>
                <p>Approve or reject restaurant availability requests.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <p class="stat-title">Pending Requests</p>
                    <p class="stat-value"><?php echo number_format($stats['pending']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Approved</p>
                    <p class="stat-value"><?php echo number_format($stats['approved']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Rejected</p>
                    <p class="stat-value"><?php echo number_format($stats['rejected']); ?></p>
                </div>
            </div>

            <div class="data-card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Restaurant</th>
                                <th>Request</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Requested At</th>
                                <th>Admin Response</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="7">No open/close requests found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($request['restaurant_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($request['city_name'] ?? ''); ?></small><br>
                                            <small><?php echo htmlspecialchars($request['phone']); ?></small>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $request['request_type'] === 'open' ? 'approved' : 'rejected'; ?>">
                                                <?php echo ucfirst($request['request_type']); ?> Request
                                            </span>
                                        </td>
                                        <td><?php echo nl2br(htmlspecialchars($request['reason'] ?? 'N/A')); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $request['status']; ?>">
                                                <?php echo ucfirst($request['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($request['requested_at'])); ?></td>
                                        <td><?php echo $request['admin_response'] ? nl2br(htmlspecialchars($request['admin_response'])) : 'No response yet'; ?></td>
                                        <td>
                                            <?php if ($request['status'] === 'pending'): ?>
                                                <form method="POST" class="form-inline">
                                                    <textarea name="admin_response" placeholder="Optional response"></textarea>
                                                    <input type="hidden" name="request_id" value="<?php echo (int) $request['request_id']; ?>">
                                                    <div style="display:flex; gap:8px;">
                                                        <button type="submit" name="request_action" value="approve" class="btn-approve">Approve</button>
                                                        <button type="submit" name="request_action" value="reject" class="btn-reject">Reject</button>
                                                    </div>
                                                </form>
                                            <?php else: ?>
                                                <em>No action required</em>
                                            <?php endif; ?>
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
