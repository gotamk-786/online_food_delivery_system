<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include '../config.php';

$vehicle_types = [
    'bike' => 'Bike',
    'bicycle' => 'Bicycle',
    'scooter' => 'Scooter',
    'car' => 'Car'
];

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_rider'])) {
        $message = "Manual rider creation is disabled. Please approve rider applications instead.";
        $message_type = "error";
    } elseif (isset($_POST['toggle_status'])) {
        $rider_id = (int) ($_POST['rider_id'] ?? 0);
        $new_status = (int) ($_POST['new_status'] ?? 0);

        if ($rider_id > 0) {
            $query = "UPDATE rider_users SET is_active = $new_status WHERE rider_id = '$rider_id'";
            if (mysqli_query($conn, $query)) {
                $message = $new_status ? "Rider activated." : "Rider deactivated.";
                $message_type = "success";
            } else {
                $message = "Unable to update rider status: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['change_city'])) {
        $rider_id = (int) ($_POST['rider_id'] ?? 0);
        $city_id = clean_input($_POST['city_id'] ?? '');

        if ($rider_id > 0 && !empty($city_id)) {
            $query = "UPDATE rider_users SET city_id = '$city_id' WHERE rider_id = '$rider_id'";
            if (mysqli_query($conn, $query)) {
                $message = "Rider city updated successfully.";
                $message_type = "success";
            } else {
                $message = "Unable to change rider city: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['approve_request'])) {
        $request_id = (int) ($_POST['request_id'] ?? 0);
        $request_query = mysqli_query($conn, "SELECT * FROM rider_pending_requests WHERE request_id = '$request_id' AND status = 'pending'");
        if ($request_query && mysqli_num_rows($request_query) === 1) {
            $request = mysqli_fetch_assoc($request_query);

            $phone = $request['phone'];
            $email = $request['email'];

            $phone_check = mysqli_query($conn, "SELECT rider_id FROM rider_users WHERE phone = '$phone' LIMIT 1");
            $errors = [];
            if ($phone_check && mysqli_num_rows($phone_check) > 0) {
                $errors[] = "Cannot approve: phone already exists.";
            } elseif (!empty($email)) {
                $email_check = mysqli_query($conn, "SELECT rider_id FROM rider_users WHERE email = '$email' LIMIT 1");
                if ($email_check && mysqli_num_rows($email_check) > 0) {
                    $errors[] = "Cannot approve: email already exists.";
                }
            }

            if (empty($errors)) {
                $insert = "INSERT INTO rider_users (rider_name, email, password, phone, city_id, vehicle_type, vehicle_number, is_available, is_active)
                           VALUES (
                               '{$request['rider_name']}',
                               " . (!empty($email) ? "'$email'" : "NULL") . ",
                               '{$request['password']}',
                               '$phone',
                               '{$request['city_id']}',
                               '{$request['vehicle_type']}',
                               '{$request['vehicle_number']}',
                               1,
                               1
                           )";
                if (mysqli_query($conn, $insert)) {
                    mysqli_query($conn, "UPDATE rider_pending_requests SET status = 'approved' WHERE request_id = '$request_id'");
                    $message = "Rider request approved.";
                    $message_type = "success";
                } else {
                    $message = "Failed to approve request: " . mysqli_error($conn);
                    $message_type = "error";
                }
            } else {
                $message = implode(' ', $errors);
                $message_type = "error";
            }
        } else {
            $message = "Pending request not found.";
            $message_type = "error";
        }
    } elseif (isset($_POST['reject_request'])) {
        $request_id = (int) ($_POST['request_id'] ?? 0);
        $update = mysqli_query($conn, "UPDATE rider_pending_requests SET status = 'rejected' WHERE request_id = '$request_id'");
        if ($update) {
            $message = "Rider request rejected.";
            $message_type = "success";
        } else {
            $message = "Failed to reject request: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

$stats = [
    'total' => 0,
    'active' => 0,
    'available' => 0
];

$count_queries = [
    'total' => "SELECT COUNT(*) AS count FROM rider_users",
    'active' => "SELECT COUNT(*) AS count FROM rider_users WHERE is_active = 1",
    'available' => "SELECT COUNT(*) AS count FROM rider_users WHERE is_active = 1 AND is_available = 1"
];

foreach ($count_queries as $key => $sql) {
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $stats[$key] = (int) mysqli_fetch_assoc($result)['count'];
    }
}

$pending_requests = [];
$pending_query = "SELECT p.*, c.city_name
                  FROM rider_pending_requests p
                  LEFT JOIN cities c ON p.city_id = c.city_id
                  WHERE p.status = 'pending'
                  ORDER BY p.requested_at DESC";
$pending_result = mysqli_query($conn, $pending_query);
if ($pending_result) {
    while ($row = mysqli_fetch_assoc($pending_result)) {
        $pending_requests[] = $row;
    }
}

$riders = [];
$riders_query = "SELECT r.*, c.city_name 
                 FROM rider_users r 
                 LEFT JOIN cities c ON r.city_id = c.city_id 
                 ORDER BY r.created_at DESC";
$riders_result = mysqli_query($conn, $riders_query);
if ($riders_result) {
    while ($row = mysqli_fetch_assoc($riders_result)) {
        $riders[] = $row;
    }
}

$cities = [];
$cities_query = "SELECT city_id, city_name FROM cities WHERE is_active = 1 ORDER BY city_name ASC";
$cities_result = mysqli_query($conn, $cities_query);
if ($cities_result) {
    while ($row = mysqli_fetch_assoc($cities_result)) {
        $cities[] = $row;
    }
}

$riders_for_js = [];
foreach ($riders as $rider) {
    $riders_for_js[] = [
        'rider_id' => (int) $rider['rider_id'],
        'rider_name' => $rider['rider_name'],
        'city_id' => isset($rider['city_id']) ? (int) $rider['city_id'] : null,
        'city_name' => $rider['city_name']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riders Management - Admin Panel</title>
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
            min-height: 100vh;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 1.8rem;
        }

        .primary-btn {
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 12px 20px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .primary-btn:hover {
            background: #1d4ed8;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #fff;
            padding: 20px;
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
            box-shadow: 0 15px 35px rgba(15, 23, 42, 0.08);
            padding: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table thead {
            background: #f1f5f9;
        }

        th, td {
            padding: 14px;
            text-align: left;
            font-size: 0.95rem;
            border-bottom: 1px solid #eef2f7;
        }

        tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.85rem;
            display: inline-block;
            font-weight: 600;
        }

        .status-active {
            background: rgba(34, 197, 94, 0.15);
            color: #15803d;
        }

        .status-inactive {
            background: rgba(248, 113, 113, 0.15);
            color: #b91c1c;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-btn {
            border: none;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 0.85rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid #cbd5f5;
            color: #1d4ed8;
        }

        .btn-outline:hover {
            background: #e0e7ff;
        }

        .btn-warning {
            background: #f59e0b;
            color: #fff;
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
            max-width: 520px;
            padding: 25px;
            position: relative;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-body label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .modal-body input,
        .modal-body select {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            margin-bottom: 15px;
            font-size: 0.95rem;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .secondary-btn {
            padding: 10px 18px;
            border-radius: 10px;
            border: 1px solid #cdd5ea;
            background: transparent;
            cursor: pointer;
            font-weight: 600;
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
            .page-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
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
            <li><a href="riders.php" class="active"><i class="fas fa-motorcycle"></i> Manage Riders</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders Management</a></li>
            <li><a href="weather.php"><i class="fas fa-cloud"></i> Weather Management</a></li>
            <li><a href="open_close_requests.php"><i class="fas fa-business-time"></i> Open/Close Requests</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
<main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Riders Management</h1>
                    <p>Track, assign and manage all delivery partners.</p>
                </div>
                <div style="font-weight:600; color:#374151;">Riders apply from their portal. Approve requests below.</div>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <p class="stat-title">Total Riders</p>
                    <p class="stat-value"><?php echo number_format($stats['total']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Active Riders</p>
                    <p class="stat-value"><?php echo number_format($stats['active']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Available Riders</p>
                    <p class="stat-value"><?php echo number_format($stats['available']); ?></p>
                </div>
            </div>

            <?php if (!empty($pending_requests)): ?>
                <div class="data-card" style="margin: 25px 0;">
                    <h3>Pending Rider Applications</h3>
                    <p>Review applications submitted from the rider portal.</p>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Contact</th>
                                    <th>City</th>
                                    <th>Vehicle</th>
                                    <th>Requested At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_requests as $request): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($request['rider_name']); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($request['phone']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($request['email'] ?? 'No email'); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($request['city_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php echo ucfirst($request['vehicle_type']); ?>
                                            <?php if (!empty($request['vehicle_number'])): ?>
                                                <br><small><?php echo htmlspecialchars($request['vehicle_number']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($request['requested_at'])); ?></td>
                                        <td>
                                            <form method="POST" style="display:flex; gap:8px; flex-wrap:wrap;">
                                                <input type="hidden" name="request_id" value="<?php echo (int) $request['request_id']; ?>">
                                                <button type="submit" name="approve_request" class="action-btn btn-success">Approve</button>
                                                <button type="submit" name="reject_request" class="action-btn btn-warning">Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <div class="data-card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Rider</th>
                                <th>Contact</th>
                                <th>City</th>
                                <th>Vehicle</th>
                                <th>Deliveries</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($riders)): ?>
                                <tr>
                                    <td colspan="8">No riders found. Add your first rider to get started.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($riders as $rider): ?>
                                    <tr>
                                        <td><?php echo (int) $rider['rider_id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($rider['rider_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($rider['email']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($rider['phone']); ?><br>
                                            <small>Joined: <?php echo date('M d, Y', strtotime($rider['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <?php echo $rider['city_name'] ? htmlspecialchars($rider['city_name']) : 'Not Assigned'; ?><br>
                                            <button class="btn-outline action-btn" onclick="openCityModal(<?php echo (int) $rider['rider_id']; ?>)">Update City</button>
                                        </td>
                                        <td>
                                            <?php echo ucfirst($rider['vehicle_type']); ?>
                                            <?php if (!empty($rider['vehicle_number'])): ?>
                                                <br><small><?php echo htmlspecialchars($rider['vehicle_number']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo number_format((int) $rider['total_deliveries']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $rider['is_active'] ? 'active' : 'inactive'; ?>">
                                                <?php echo $rider['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <form method="POST">
                                                    <input type="hidden" name="rider_id" value="<?php echo (int) $rider['rider_id']; ?>">
                                                    <input type="hidden" name="new_status" value="<?php echo $rider['is_active'] ? 0 : 1; ?>">
                                                    <button type="submit" name="toggle_status" class="action-btn <?php echo $rider['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                                        <?php echo $rider['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                    </button>
                                                </form>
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

    <div class="modal" id="cityModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Assign City</h2>
                <button class="secondary-btn" onclick="closeModal('cityModal')">&times;</button>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="rider_id" id="city_modal_rider_id">
                <input type="hidden" name="change_city" value="1">
                <p>Update city for <strong id="city_modal_rider_name"></strong></p>
                <select name="city_id" id="city_modal_select" required></select>
                <div class="modal-actions">
                    <button type="button" class="secondary-btn" onclick="closeModal('cityModal')">Cancel</button>
                    <button type="submit" class="primary-btn">Save City</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const ridersData = <?php echo json_encode($riders_for_js, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const citiesData = <?php echo json_encode($cities, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

        function openModal(id) {
            document.getElementById(id).classList.add('show');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }

        function openCityModal(riderId) {
            const modal = document.getElementById('cityModal');
            const rider = ridersData.find(r => r.rider_id === riderId);
            if (!rider) return;

            document.getElementById('city_modal_rider_id').value = riderId;
            document.getElementById('city_modal_rider_name').textContent = rider.rider_name;

            const select = document.getElementById('city_modal_select');
            select.innerHTML = '';

            citiesData.forEach(city => {
                const option = document.createElement('option');
                option.value = city.city_id;
                option.textContent = city.city_name;
                if (rider.city_id && parseInt(rider.city_id, 10) === parseInt(city.city_id, 10)) {
                    option.selected = true;
                }
                select.appendChild(option);
            });

            openModal('cityModal');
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
