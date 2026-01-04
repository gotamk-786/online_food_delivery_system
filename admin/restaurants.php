<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include '../config.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_status'])) {
        $restaurant_id = (int) ($_POST['restaurant_id'] ?? 0);
        $new_status = isset($_POST['new_status']) ? (int) $_POST['new_status'] : 0;

        if ($restaurant_id > 0) {
            $query = "UPDATE restaurant_users SET is_active = $new_status WHERE restaurant_id = '$restaurant_id'";
            if (mysqli_query($conn, $query)) {
                $message = $new_status ? "Restaurant activated successfully." : "Restaurant deactivated successfully.";
                $message_type = "success";
            } else {
                $message = "Failed to update restaurant status: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['reset_password'])) {
        $restaurant_id = (int) ($_POST['restaurant_id'] ?? 0);
        $new_password = clean_input($_POST['new_password'] ?? '');

        if ($restaurant_id <= 0) {
            $message = "Invalid restaurant selected.";
            $message_type = "error";
        } elseif (strlen($new_password) < 6) {
            $message = "Password should be at least 6 characters.";
            $message_type = "error";
        } else {
            $query = "UPDATE restaurant_users SET password = '$new_password' WHERE restaurant_id = '$restaurant_id'";
            if (mysqli_query($conn, $query)) {
                $message = "Password reset successfully.";
                $message_type = "success";
            } else {
                $message = "Failed to reset password: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    }
}

$stats = [
    'total' => 0,
    'active' => 0,
    'open' => 0
];

$stat_queries = [
    'total' => "SELECT COUNT(*) AS count FROM restaurant_users",
    'active' => "SELECT COUNT(*) AS count FROM restaurant_users WHERE is_active = 1",
    'open' => "SELECT COUNT(*) AS count FROM restaurant_users WHERE is_active = 1 AND is_open = 1"
];

foreach ($stat_queries as $key => $sql) {
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $stats[$key] = (int) mysqli_fetch_assoc($result)['count'];
    }
}

$restaurants = [];
$restaurants_query = "SELECT r.*, c.city_name,
    (SELECT COUNT(*) FROM customer_orders o WHERE o.restaurant_id = r.restaurant_id) AS total_orders
    FROM restaurant_users r
    LEFT JOIN cities c ON r.city_id = c.city_id
    ORDER BY r.created_at DESC";
$restaurants_result = mysqli_query($conn, $restaurants_query);
if ($restaurants_result) {
    while ($row = mysqli_fetch_assoc($restaurants_result)) {
        $restaurants[] = $row;
    }
}

$profile_data = [];
foreach ($restaurants as $restaurant) {
    $profile_data[] = [
        'restaurant_id' => (int) $restaurant['restaurant_id'],
        'restaurant_name' => $restaurant['restaurant_name'],
        'owner_name' => $restaurant['owner_name'],
        'email' => $restaurant['email'],
        'phone' => $restaurant['phone'],
        'city_name' => $restaurant['city_name'],
        'address' => $restaurant['address'],
        'description' => $restaurant['description'],
        'cuisine_type' => $restaurant['cuisine_type'],
        'rating' => $restaurant['rating'],
        'is_open' => (int) $restaurant['is_open'],
        'is_active' => (int) $restaurant['is_active'],
        'created_at' => $restaurant['created_at']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Management - Admin Panel</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .status-active { background: rgba(34, 197, 94, 0.15); color: #15803d; }
        .status-inactive { background: rgba(248, 113, 113, 0.15); color: #b91c1c; }
        .status-open { background: rgba(59, 130, 246, 0.15); color: #1e40af; }
        .status-closed { background: rgba(107, 114, 128, 0.15); color: #374151; }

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

        .btn-warning {
            background: #f97316;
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

        .modal.show { display: flex; }

        .modal-content {
            background: #fff;
            border-radius: 15px;
            width: 100%;
            max-width: 520px;
            padding: 25px;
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
        .modal-body textarea {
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
            <li><a href="restaurants.php" class="active"><i class="fas fa-store"></i> Manage Restaurants</a></li>
            <li><a href="riders.php"><i class="fas fa-motorcycle"></i> Manage Riders</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders Management</a></li>
            <li><a href="weather.php"><i class="fas fa-cloud"></i> Weather Management</a></li>
            <li><a href="open_close_requests.php"><i class="fas fa-business-time"></i> Open/Close Requests</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
<main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Restaurants Directory</h1>
                    <p>Activate, review and maintain all restaurant accounts.</p>
                </div>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <p class="stat-title">Total Restaurants</p>
                    <p class="stat-value"><?php echo number_format($stats['total']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Active Restaurants</p>
                    <p class="stat-value"><?php echo number_format($stats['active']); ?></p>
                </div>
                <div class="stat-card">
                    <p class="stat-title">Currently Open</p>
                    <p class="stat-value"><?php echo number_format($stats['open']); ?></p>
                </div>
            </div>

            <div class="data-card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Restaurant</th>
                                <th>Owner & Contact</th>
                                <th>City</th>
                                <th>Status</th>
                                <th>Orders</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($restaurants)): ?>
                                <tr>
                                    <td colspan="7">No restaurants found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($restaurants as $restaurant): ?>
                                    <tr>
                                        <td><?php echo (int) $restaurant['restaurant_id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($restaurant['restaurant_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($restaurant['email']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($restaurant['owner_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($restaurant['phone']); ?></small>
                                        </td>
                                        <td><?php echo $restaurant['city_name'] ? htmlspecialchars($restaurant['city_name']) : 'Not Assigned'; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $restaurant['is_active'] ? 'active' : 'inactive'; ?>">
                                                <?php echo $restaurant['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span><br>
                                            <span class="status-badge status-<?php echo $restaurant['is_open'] ? 'open' : 'closed'; ?>">
                                                <?php echo $restaurant['is_open'] ? 'Open' : 'Closed'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo number_format((int) $restaurant['total_orders']); ?></td>
                                        <td>
                                            <div class="actions">
                                                <form method="POST">
                                                    <input type="hidden" name="restaurant_id" value="<?php echo (int) $restaurant['restaurant_id']; ?>">
                                                    <input type="hidden" name="new_status" value="<?php echo $restaurant['is_active'] ? 0 : 1; ?>">
                                                    <button type="submit" name="toggle_status" class="action-btn <?php echo $restaurant['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                                        <?php echo $restaurant['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                    </button>
                                                </form>
                                                <button type="button" class="action-btn btn-outline" onclick="openProfileModal(<?php echo (int) $restaurant['restaurant_id']; ?>)">
                                                    View Profile
                                                </button>
                                                <button type="button" class="action-btn btn-warning" onclick="openPasswordModal(<?php echo (int) $restaurant['restaurant_id']; ?>)">
                                                    Reset Password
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
    <div class="modal" id="profileModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Restaurant Profile</h2>
                <button class="secondary-btn" onclick="closeModal('profileModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p><strong>Name:</strong> <span id="profile_name"></span></p>
                <p><strong>Owner:</strong> <span id="profile_owner"></span></p>
                <p><strong>Email:</strong> <span id="profile_email"></span></p>
                <p><strong>Phone:</strong> <span id="profile_phone"></span></p>
                <p><strong>City:</strong> <span id="profile_city"></span></p>
                <p><strong>Address:</strong> <span id="profile_address"></span></p>
                <p><strong>Cuisine:</strong> <span id="profile_cuisine"></span></p>
                <p><strong>Description:</strong></p>
                <p id="profile_description" style="background:#f3f4f6;padding:12px;border-radius:10px;"></p>
                <p><strong>Created:</strong> <span id="profile_created"></span></p>
            </div>
        </div>
    </div>

    <div class="modal" id="passwordModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Reset Password</h2>
                <button class="secondary-btn" onclick="closeModal('passwordModal')">&times;</button>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="restaurant_id" id="password_restaurant_id">
                <label>Restaurant</label>
                <input type="text" id="password_restaurant_name" disabled>
                <label>New Password</label>
                <input type="text" name="new_password" placeholder="Enter new temporary password" required>
                <div class="modal-actions">
                    <button type="button" class="secondary-btn" onclick="closeModal('passwordModal')">Cancel</button>
                    <button type="submit" name="reset_password" class="action-btn btn-success">Reset Password</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const restaurantsData = <?php echo json_encode($profile_data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

        function openModal(id) {
            document.getElementById(id).classList.add('show');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('show');
        }

        function openProfileModal(restaurantId) {
            const data = restaurantsData.find(r => r.restaurant_id === restaurantId);
            if (!data) return;

            document.getElementById('profile_name').textContent = data.restaurant_name || '-';
            document.getElementById('profile_owner').textContent = data.owner_name || '-';
            document.getElementById('profile_email').textContent = data.email || '-';
            document.getElementById('profile_phone').textContent = data.phone || '-';
            document.getElementById('profile_city').textContent = data.city_name || 'Not set';
            document.getElementById('profile_address').textContent = data.address || 'No address';
            document.getElementById('profile_cuisine').textContent = data.cuisine_type || 'Not specified';
            document.getElementById('profile_description').textContent = data.description || 'No description provided.';
            document.getElementById('profile_created').textContent = data.created_at ? new Date(data.created_at).toLocaleString() : '-';

            openModal('profileModal');
        }

        function openPasswordModal(restaurantId) {
            const data = restaurantsData.find(r => r.restaurant_id === restaurantId);
            if (!data) return;
            document.getElementById('password_restaurant_id').value = restaurantId;
            document.getElementById('password_restaurant_name').value = data.restaurant_name;
            openModal('passwordModal');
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
