<?php
// ADMIN DASHBOARD
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include '../config.php';

// Get Statistics
$stats = [];

// Total Customers
$query = "SELECT COUNT(*) as count FROM customer_users WHERE is_active = 1";
$result = mysqli_query($conn, $query);
$stats['customers'] = mysqli_fetch_assoc($result)['count'];

// Total Restaurants (Active)
$query = "SELECT COUNT(*) as count FROM restaurant_users WHERE is_active = 1";
$result = mysqli_query($conn, $query);
$stats['restaurants'] = mysqli_fetch_assoc($result)['count'];

// Pending Restaurant Requests
$query = "SELECT COUNT(*) as count FROM restaurant_pending_requests WHERE status = 'pending'";
$result = mysqli_query($conn, $query);
$stats['pending_restaurants'] = mysqli_fetch_assoc($result)['count'];

// Total Riders
$query = "SELECT COUNT(*) as count FROM rider_users WHERE is_active = 1";
$result = mysqli_query($conn, $query);
$stats['riders'] = mysqli_fetch_assoc($result)['count'];

// Today's Orders
$query = "SELECT COUNT(*) as count FROM customer_orders WHERE DATE(order_date) = CURDATE()";
$result = mysqli_query($conn, $query);
$stats['today_orders'] = mysqli_fetch_assoc($result)['count'];

// Total Orders
$query = "SELECT COUNT(*) as count FROM customer_orders";
$result = mysqli_query($conn, $query);
$stats['total_orders'] = mysqli_fetch_assoc($result)['count'];

// Pending Open/Close Requests
$query = "SELECT COUNT(*) as count FROM restaurant_open_close_requests WHERE status = 'pending'";
$result = mysqli_query($conn, $query);
$stats['pending_requests'] = mysqli_fetch_assoc($result)['count'];

// Active Weather Alerts
$query = "SELECT COUNT(*) as count FROM weather_records WHERE is_active = 1 AND impact_level IN ('moderate', 'severe')";
$result = mysqli_query($conn, $query);
$stats['weather_alerts'] = mysqli_fetch_assoc($result)['count'];

// Recent Orders (Last 5)
$query = "SELECT o.order_id, o.order_status, o.total_amount, o.order_date,
          c.customer_name, r.restaurant_name
          FROM customer_orders o
          JOIN customer_users c ON o.customer_id = c.customer_id
          JOIN restaurant_users r ON o.restaurant_id = r.restaurant_id
          ORDER BY o.order_date DESC LIMIT 5";
$recent_orders = mysqli_query($conn, $query);

// Pending Restaurants (Last 5)
$query = "SELECT * FROM restaurant_pending_requests 
          WHERE status = 'pending' 
          ORDER BY requested_at DESC LIMIT 5";
$pending_restaurants = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Food Delivery System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar-brand {
            color: white;
            font-size: 1.5em;
            font-weight: bold;
        }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .navbar-user span {
            color: white;
            font-weight: 600;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.3);
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        /* Sidebar */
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

        .badge {
            position: absolute;
            right: 15px;
            background: #ff4444;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.75em;
            font-weight: bold;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            color: #333;
            font-size: 2em;
            margin-bottom: 5px;
        }

        .page-header p {
            color: #666;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #43e97b 0%, #38f9d7 100%);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stat-card .icon {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 2.5em;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-card .label {
            color: #666;
            font-size: 0.95em;
        }

        .stat-card.warning::before {
            background: linear-gradient(180deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-card.alert::before {
            background: linear-gradient(180deg, #ff6b6b 0%, #ee5a6f 100%);
        }

        /* Recent Activity Section */
        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 25px;
        }

        .activity-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .activity-card h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.3em;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: background 0.2s ease;
        }

        .activity-item:hover {
            background: #f9f9f9;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-info h4 {
            color: #333;
            margin-bottom: 5px;
        }

        .activity-info p {
            color: #666;
            font-size: 0.9em;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-accepted {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-delivered {
            background: #d4edda;
            color: #155724;
        }

        .view-all-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .view-all-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 233, 123, 0.3);
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .activity-grid {
                grid-template-columns: 1fr;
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
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-brand">👑 Admin Panel</div>
        <div class="navbar-user">
            <span>Welcome, <?php echo $_SESSION['admin_name']; ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

                    <!-- Sidebar -->
    <div class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt icon"></i> Dashboard</a></li>
            <li><a href="admins.php"><i class="fas fa-user-shield icon"></i> Admins</a></li>
            <li><a href="cities.php"><i class="fas fa-city icon"></i> Cities Management</a></li>
            <li><a href="restaurant_requests.php"><i class="fas fa-utensils icon"></i> Restaurant Requests</a></li>
            <li><a href="restaurants.php"><i class="fas fa-store icon"></i> Manage Restaurants</a></li>
            <li><a href="riders.php"><i class="fas fa-motorcycle icon"></i> Manage Riders</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart icon"></i> Orders Management</a></li>
            <li><a href="weather.php"><i class="fas fa-cloud icon"></i> Weather Management</a></li>
            <li><a href="open_close_requests.php"><i class="fas fa-business-time icon"></i> Open/Close Requests</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt icon"></i> Logout</a></li>
        </ul>
    </div>
<div class="main-content">
        <div class="page-header">
            <h1>Dashboard Overview</h1>
            <p>Welcome back! Here's what's happening with your system today.</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">👥</div>
                <div class="number"><?php echo $stats['customers']; ?></div>
                <div class="label">Total Customers</div>
            </div>

            <div class="stat-card">
                <div class="icon">🍽️</div>
                <div class="number"><?php echo $stats['restaurants']; ?></div>
                <div class="label">Active Restaurants</div>
            </div>

            <div class="stat-card warning">
                <div class="icon">⏳</div>
                <div class="number"><?php echo $stats['pending_restaurants']; ?></div>
                <div class="label">Pending Approvals</div>
            </div>

            <div class="stat-card">
                <div class="icon">🏍️</div>
                <div class="number"><?php echo $stats['riders']; ?></div>
                <div class="label">Active Riders</div>
            </div>

            <div class="stat-card">
                <div class="icon">📦</div>
                <div class="number"><?php echo $stats['today_orders']; ?></div>
                <div class="label">Today's Orders</div>
            </div>

            <div class="stat-card">
                <div class="icon">📊</div>
                <div class="number"><?php echo $stats['total_orders']; ?></div>
                <div class="label">Total Orders</div>
            </div>

            <div class="stat-card alert">
                <div class="icon">🌤️</div>
                <div class="number"><?php echo $stats['weather_alerts']; ?></div>
                <div class="label">Weather Alerts</div>
            </div>

            <div class="stat-card warning">
                <div class="icon">🔄</div>
                <div class="number"><?php echo $stats['pending_requests']; ?></div>
                <div class="label">Pending Requests</div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="activity-grid">
            <!-- Recent Orders -->
            <div class="activity-card">
                <h2>📦 Recent Orders</h2>
                <ul class="activity-list">
                    <?php if (mysqli_num_rows($recent_orders) > 0): ?>
                        <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                            <li class="activity-item">
                                <div class="activity-info">
                                    <h4>Order #<?php echo $order['order_id']; ?></h4>
                                    <p><?php echo $order['customer_name']; ?> → <?php echo $order['restaurant_name']; ?></p>
                                    <p>Rs. <?php echo number_format($order['total_amount'], 2); ?> • <?php echo date('d M, h:i A', strtotime($order['order_date'])); ?></p>
                                </div>
                                <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $order['order_status'])); ?>
                                </span>
                            </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li class="activity-item">
                            <p>No recent orders found.</p>
                        </li>
                    <?php endif; ?>
                </ul>
                <a href="orders.php" class="view-all-btn">View All Orders →</a>
            </div>

            <!-- Pending Restaurant Requests -->
            <div class="activity-card">
                <h2>🍽️ Pending Restaurant Requests</h2>
                <ul class="activity-list">
                    <?php if (mysqli_num_rows($pending_restaurants) > 0): ?>
                        <?php while ($rest = mysqli_fetch_assoc($pending_restaurants)): ?>
                            <li class="activity-item">
                                <div class="activity-info">
                                    <h4><?php echo $rest['restaurant_name']; ?></h4>
                                    <p>Owner: <?php echo $rest['owner_name']; ?></p>
                                    <p>📧 <?php echo $rest['email']; ?> • <?php echo date('d M, Y', strtotime($rest['requested_at'])); ?></p>
                                </div>
                                <span class="status-badge status-pending">Pending</span>
                            </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li class="activity-item">
                            <p>No pending requests. All caught up! ✅</p>
                        </li>
                    <?php endif; ?>
                </ul>
                <a href="restaurant_requests.php" class="view-all-btn">Review Requests →</a>
            </div>
        </div>
    </div>

    <script>
        // Prevent back button
        window.history.pushState(null, "", window.location.href);
        window.onpopstate = function() {
            window.history.pushState(null, "", window.location.href);
        };
    </script>
</body>
</html>
