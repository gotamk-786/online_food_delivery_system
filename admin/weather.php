<?php
//  ADMIN WEATHER MANAGEMENT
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
    if (isset($_POST['add_weather'])) {
        // Add new weather record
        $city_id = clean_input($_POST['city_id']);
        $condition_type = clean_input($_POST['condition_type']);
        $impact_level = clean_input($_POST['impact_level']);
        $delay_minutes = (int)clean_input($_POST['delay_minutes']);
        $temperature = !empty($_POST['temperature']) ? (float)clean_input($_POST['temperature']) : null;
        $description = clean_input($_POST['description']);

        // Validation
        if (empty($city_id) || empty($condition_type) || empty($impact_level)) {
            $message = "City, condition type, and impact level are required!";
            $message_type = "error";
        } elseif ($delay_minutes < 0) {
            $message = "Delay minutes cannot be negative!";
            $message_type = "error";
        } else {
            $query = "INSERT INTO weather_records (city_id, condition_type, impact_level, delay_minutes, temperature, description)
                      VALUES ('$city_id', '$condition_type', '$impact_level', '$delay_minutes', " .
                      ($temperature !== null ? "'$temperature'" : "NULL") . ", '$description')";

            if (mysqli_query($conn, $query)) {
                $message = "Weather record added successfully!";
                $message_type = "success";
            } else {
                $message = "Error adding weather record: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['update_weather'])) {
        // Update weather record
        $weather_id = clean_input($_POST['weather_id']);
        $condition_type = clean_input($_POST['condition_type']);
        $impact_level = clean_input($_POST['impact_level']);
        $delay_minutes = (int)clean_input($_POST['delay_minutes']);
        $temperature = !empty($_POST['temperature']) ? (float)clean_input($_POST['temperature']) : null;
        $description = clean_input($_POST['description']);

        if ($delay_minutes < 0) {
            $message = "Delay minutes cannot be negative!";
            $message_type = "error";
        } else {
            $query = "UPDATE weather_records SET
                      condition_type = '$condition_type',
                      impact_level = '$impact_level',
                      delay_minutes = '$delay_minutes',
                      temperature = " . ($temperature !== null ? "'$temperature'" : "NULL") . ",
                      description = '$description'
                      WHERE weather_id = '$weather_id'";

            if (mysqli_query($conn, $query)) {
                $message = "Weather record updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating weather record: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['toggle_status'])) {
        // Toggle weather record status
        $weather_id = clean_input($_POST['weather_id']);
        $current_status = clean_input($_POST['current_status']);
        $new_status = $current_status == 1 ? 0 : 1;

        $query = "UPDATE weather_records SET is_active = $new_status WHERE weather_id = '$weather_id'";
        if (mysqli_query($conn, $query)) {
            $status_text = $new_status == 1 ? "activated" : "deactivated";
            $message = "Weather record $status_text successfully!";
            $message_type = "success";
        } else {
            $message = "Error updating weather record status: " . mysqli_error($conn);
            $message_type = "error";
        }
    } elseif (isset($_POST['delete_weather'])) {
        // Delete weather record
        $weather_id = clean_input($_POST['weather_id']);

        $query = "DELETE FROM weather_records WHERE weather_id = '$weather_id'";
        if (mysqli_query($conn, $query)) {
            $message = "Weather record deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting weather record: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Get all weather records with city names
$query = "SELECT w.*, c.city_name
          FROM weather_records w
          JOIN cities c ON w.city_id = c.city_id
          ORDER BY c.city_name ASC, w.updated_at DESC";
$weather_result = mysqli_query($conn, $query);

// Get cities for dropdown
$cities_query = "SELECT city_id, city_name FROM cities WHERE is_active = 1 ORDER BY city_name ASC";
$cities_result = mysqli_query($conn, $cities_query);

// Weather conditions and impact levels for dropdowns
$conditions = ['clear', 'sunny', 'rainy', 'heavy_rain', 'storm', 'fog', 'snow'];
$impacts = ['low', 'moderate', 'severe'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Weather Management - Food Delivery System</title>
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

        /* Add Weather Form */
        .add-weather-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .add-weather-card h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.3em;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            flex: 1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #43e97b;
            box-shadow: 0 0 0 3px rgba(67, 233, 123, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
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

        /* Weather Table */
        .weather-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .weather-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .weather-table th,
        .weather-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }

        .weather-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .weather-table tr:hover {
            background: #f8f9fa;
        }

        .condition-badge,
        .impact-badge,
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .condition-clear { background: #d1ecf1; color: #0c5460; }
        .condition-sunny { background: #fff3cd; color: #856404; }
        .condition-rainy { background: #d4edda; color: #155724; }
        .condition-heavy_rain { background: #cce5ff; color: #004085; }
        .condition-storm { background: #f8d7da; color: #721c24; }
        .condition-fog { background: #e2e3e5; color: #383d41; }
        .condition-snow { background: #f8f9fa; color: #6c757d; }

        .impact-low { background: #d4edda; color: #155724; }
        .impact-moderate { background: #fff3cd; color: #856404; }
        .impact-severe { background: #f8d7da; color: #721c24; }

        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }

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

        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }

        .btn-warning { background: #ffc107; color: #212529; }
        .btn-warning:hover { background: #e0a800; }

        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }

        .btn-info { background: #17a2b8; color: white; }
        .btn-info:hover { background: #138496; }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            animation: modalFadeIn 0.3s ease;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
            padding: 20px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.3em;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: opacity 0.3s ease;
        }

        .close:hover {
            opacity: 0.7;
        }

        .modal-body {
            padding: 25px;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .form-row {
                flex-direction: column;
                gap: 0;
            }

            .weather-table {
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
            <li><a href="cities.php"><i class="fas fa-city icon"></i> Cities Management</a></li>
            <li><a href="restaurant_requests.php"><i class="fas fa-utensils icon"></i> Restaurant Requests</a></li>
            <li><a href="restaurants.php"><i class="fas fa-store icon"></i> Manage Restaurants</a></li>
            <li><a href="riders.php"><i class="fas fa-motorcycle icon"></i> Manage Riders</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart icon"></i> Orders Management</a></li>
            <li><a href="weather.php" class="active"><i class="fas fa-cloud icon"></i> Weather Management</a></li>
            <li><a href="open_close_requests.php"><i class="fas fa-business-time icon"></i> Open/Close Requests</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt icon"></i> Logout</a></li>
        </ul>
    </div>
<div class="main-content">
        <div class="page-header">
            <h1>Weather Management</h1>
            <p>Manage weather conditions and delivery delays for cities</p>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Add Weather Form -->
        <div class="add-weather-card">
            <h2>Add New Weather Record</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="city_id">City</label>
                        <select id="city_id" name="city_id" required>
                            <option value="">Select City</option>
                            <?php while ($city = mysqli_fetch_assoc($cities_result)): ?>
                                <option value="<?php echo $city['city_id']; ?>"><?php echo htmlspecialchars($city['city_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="condition_type">Weather Condition</label>
                        <select id="condition_type" name="condition_type" required>
                            <option value="">Select Condition</option>
                            <?php foreach ($conditions as $condition): ?>
                                <option value="<?php echo $condition; ?>"><?php echo ucwords(str_replace('_', ' ', $condition)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="impact_level">Impact Level</label>
                        <select id="impact_level" name="impact_level" required>
                            <option value="">Select Impact</option>
                            <?php foreach ($impacts as $impact): ?>
                                <option value="<?php echo $impact; ?>"><?php echo ucfirst($impact); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="delay_minutes">Delay Minutes</label>
                        <input type="number" id="delay_minutes" name="delay_minutes" placeholder="0" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="temperature">Temperature (°C)</label>
                        <input type="number" id="temperature" name="temperature" placeholder="25.0" step="0.1">
                    </div>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Optional weather description"></textarea>
                </div>
                <button type="submit" name="add_weather" class="btn btn-primary">Add Weather Record</button>
            </form>
        </div>

        <!-- Weather Table -->
        <div class="weather-table">
            <table>
                <thead>
                    <tr>
                        <th>City</th>
                        <th>Condition</th>
                        <th>Impact</th>
                        <th>Delay (min)</th>
                        <th>Temperature</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($weather_result) > 0): ?>
                        <?php while ($weather = mysqli_fetch_assoc($weather_result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($weather['city_name']); ?></td>
                                <td>
                                    <span class="condition-badge condition-<?php echo $weather['condition_type']; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $weather['condition_type'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="impact-badge impact-<?php echo $weather['impact_level']; ?>">
                                        <?php echo ucfirst($weather['impact_level']); ?>
                                    </span>
                                </td>
                                <td><?php echo $weather['delay_minutes']; ?> min</td>
                                <td><?php echo $weather['temperature'] ? $weather['temperature'] . '°C' : 'N/A'; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $weather['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $weather['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="action-btn btn-info" onclick="editWeather(<?php echo $weather['weather_id']; ?>)">
                                        Edit
                                    </button>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="weather_id" value="<?php echo $weather['weather_id']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo $weather['is_active']; ?>">
                                        <button type="submit" name="toggle_status" class="action-btn btn-<?php echo $weather['is_active'] ? 'warning' : 'success'; ?>">
                                            <?php echo $weather['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this weather record?')">
                                        <input type="hidden" name="weather_id" value="<?php echo $weather['weather_id']; ?>">
                                        <button type="submit" name="delete_weather" class="action-btn btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: #666;">
                                No weather records found. Add your first weather record above!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Weather Record</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="editForm" method="POST" action="">
                    <input type="hidden" name="weather_id" id="edit_weather_id">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_condition_type">Weather Condition</label>
                            <select id="edit_condition_type" name="condition_type" required>
                                <?php foreach ($conditions as $condition): ?>
                                    <option value="<?php echo $condition; ?>"><?php echo ucwords(str_replace('_', ' ', $condition)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_impact_level">Impact Level</label>
                            <select id="edit_impact_level" name="impact_level" required>
                                <?php foreach ($impacts as $impact): ?>
                                    <option value="<?php echo $impact; ?>"><?php echo ucfirst($impact); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_delay_minutes">Delay Minutes</label>
                            <input type="number" id="edit_delay_minutes" name="delay_minutes" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_temperature">Temperature (°C)</label>
                            <input type="number" id="edit_temperature" name="temperature" step="0.1">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="edit_description">Description</label>
                        <textarea id="edit_description" name="description"></textarea>
                    </div>
                    <button type="submit" name="update_weather" class="btn btn-primary">Update Weather Record</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Store weather data for modal (from PHP)
        const weatherData = [
            <?php
            mysqli_data_seek($weather_result, 0); // Reset result pointer
            $first = true;
            while ($weather = mysqli_fetch_assoc($weather_result)) {
                if (!$first) echo ",";
                echo json_encode($weather);
                $first = false;
            }
            ?>
        ];

        // Modal functions
        function editWeather(weatherId) {
            const modal = document.getElementById('editModal');
            const weather = weatherData.find(w => w.weather_id == weatherId);

            if (weather) {
                document.getElementById('edit_weather_id').value = weather.weather_id;
                document.getElementById('edit_condition_type').value = weather.condition_type;
                document.getElementById('edit_impact_level').value = weather.impact_level;
                document.getElementById('edit_delay_minutes').value = weather.delay_minutes;
                document.getElementById('edit_temperature').value = weather.temperature || '';
                document.getElementById('edit_description').value = weather.description || '';

                modal.style.display = "block";
            }
        }

        function closeModal() {
            document.getElementById('editModal').style.display = "none";
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }

        // Prevent back button
        window.history.pushState(null, "", window.location.href);
        window.onpopstate = function() {
            window.history.pushState(null, "", window.location.href);
        };
    </script>
</body>
</html>
