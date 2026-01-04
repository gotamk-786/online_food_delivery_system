<?php
//  ADMIN CITIES MANAGEMENT
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include '../config.php';

$message = '';
$message_type = '';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_city'])) {
        // Add new city
        $city_name = clean_input($_POST['city_name']);

        if (empty($city_name)) {
            $message = "City name cannot be empty!";
            $message_type = "error";
        } else {
            // Check if city already exists
            $check_query = "SELECT city_id FROM cities WHERE city_name = '$city_name'";
            $check_result = mysqli_query($conn, $check_query);

            if (mysqli_num_rows($check_result) > 0) {
                $message = "City already exists!";
                $message_type = "error";
            } else {
                $query = "INSERT INTO cities (city_name) VALUES ('$city_name')";
                if (mysqli_query($conn, $query)) {
                    $message = "City added successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error adding city: " . mysqli_error($conn);
                    $message_type = "error";
                }
            }
        }
    } elseif (isset($_POST['toggle_status'])) {
        // Toggle city status
        $city_id = clean_input($_POST['city_id']);
        $current_status = clean_input($_POST['current_status']);
        $new_status = $current_status == 1 ? 0 : 1;

        $query = "UPDATE cities SET is_active = $new_status WHERE city_id = '$city_id'";
        if (mysqli_query($conn, $query)) {
            $status_text = $new_status == 1 ? "activated" : "deactivated";
            $message = "City $status_text successfully!";
            $message_type = "success";
        } else {
            $message = "Error updating city status: " . mysqli_error($conn);
            $message_type = "error";
        }
    } elseif (isset($_POST['delete_city'])) {
        // Delete city (only if not in use)
        $city_id = clean_input($_POST['city_id']);

        if (is_city_in_use($city_id)) {
            $message = "Cannot delete city as it is currently in use by customers, restaurants, or riders!";
            $message_type = "error";
        } else {
            $query = "DELETE FROM cities WHERE city_id = '$city_id'";
            if (mysqli_query($conn, $query)) {
                $message = "City deleted successfully!";
                $message_type = "success";
            } else {
                $message = "Error deleting city: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    }
}

// Get all cities
$query = "SELECT * FROM cities ORDER BY city_name ASC";
$cities_result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Cities Management - Food Delivery System</title>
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

        /* Message */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Add City Form */
        .add-city-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .add-city-card h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.3em;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #43e97b;
            box-shadow: 0 0 0 3px rgba(67, 233, 123, 0.1);
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 233, 123, 0.3);
        }

        /* Cities Table */
        .cities-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .cities-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .cities-table th,
        .cities-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }

        .cities-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .cities-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            font-size: 0.85em;
            font-weight: 600;
            cursor: pointer;
            margin-right: 5px;
            transition: all 0.3s ease;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-warning {
            background: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background: #e0a800;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .cities-table {
                overflow-x: auto;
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
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt icon"></i> Dashboard</a></li>
            <li><a href="admins.php"><i class="fas fa-user-shield icon"></i> Admins</a></li>
            <li><a href="cities.php" class="active"><i class="fas fa-city icon"></i> Cities Management</a></li>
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
            <h1>Cities Management</h1>
            <p>Add, view, and manage cities in the system</p>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Add City Form -->
        <div class="add-city-card">
            <h2>Add New City</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="city_name">City Name</label>
                    <input type="text" id="city_name" name="city_name" placeholder="Enter city name" required>
                </div>
                <button type="submit" name="add_city" class="btn btn-primary">Add City</button>
            </form>
        </div>

        <!-- Cities Table -->
        <div class="cities-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>City Name</th>
                        <th>Status</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($cities_result) > 0): ?>
                        <?php while ($city = mysqli_fetch_assoc($cities_result)): ?>
                            <tr>
                                <td><?php echo $city['city_id']; ?></td>
                                <td><?php echo htmlspecialchars($city['city_name']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $city['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $city['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M, Y', strtotime($city['created_at'])); ?></td>
                                <td>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="city_id" value="<?php echo $city['city_id']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo $city['is_active']; ?>">
                                        <button type="submit" name="toggle_status" class="action-btn btn-<?php echo $city['is_active'] ? 'warning' : 'success'; ?>">
                                            <?php echo $city['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this city?')">
                                        <input type="hidden" name="city_id" value="<?php echo $city['city_id']; ?>">
                                        <button type="submit" name="delete_city" class="action-btn btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: #666;">
                                No cities found. Add your first city above!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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
