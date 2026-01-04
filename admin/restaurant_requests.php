<?php
//  ADMIN RESTAURANT REQUESTS MANAGEMENT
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
    if (isset($_POST['approve_request'])) {
        // Approve request - move to restaurant_users table
        $request_id = clean_input($_POST['request_id']);

        // Get request details
        $query = "SELECT * FROM restaurant_pending_requests WHERE request_id = '$request_id'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) == 1) {
            $request = mysqli_fetch_assoc($result);

            // Check if email already exists in restaurant_users
            $email_check = "SELECT restaurant_id FROM restaurant_users WHERE email = '{$request['email']}'";
            $email_result = mysqli_query($conn, $email_check);

            if (mysqli_num_rows($email_result) > 0) {
                $message = "Cannot approve: Restaurant email already exists!";
                $message_type = "error";
            } else {
                // Insert into restaurant_users
                $insert_query = "INSERT INTO restaurant_users (
                    restaurant_name, owner_name, email, password, phone, city_id,
                    address, description, cuisine_type
                ) VALUES (
                    '{$request['restaurant_name']}', '{$request['owner_name']}',
                    '{$request['email']}', '{$request['password']}', '{$request['phone']}',
                    '{$request['city_id']}', '{$request['address']}', '{$request['description']}',
                    '{$request['cuisine_type']}'
                )";

                if (mysqli_query($conn, $insert_query)) {
                    // Delete from pending requests
                    $delete_query = "DELETE FROM restaurant_pending_requests WHERE request_id = '$request_id'";
                    if (mysqli_query($conn, $delete_query)) {
                        $message = "Restaurant request approved successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Request approved but failed to remove from pending: " . mysqli_error($conn);
                        $message_type = "error";
                    }
                } else {
                    $message = "Error approving request: " . mysqli_error($conn);
                    $message_type = "error";
                }
            }
        } else {
            $message = "Request not found!";
            $message_type = "error";
        }
    } elseif (isset($_POST['reject_request'])) {
        // Reject request - delete from pending
        $request_id = clean_input($_POST['request_id']);

        $query = "DELETE FROM restaurant_pending_requests WHERE request_id = '$request_id'";
        if (mysqli_query($conn, $query)) {
            $message = "Restaurant request rejected successfully!";
            $message_type = "success";
        } else {
            $message = "Error rejecting request: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Get all pending requests with city names
$query = "SELECT r.*, c.city_name
          FROM restaurant_pending_requests r
          JOIN cities c ON r.city_id = c.city_id
          ORDER BY r.requested_at DESC";
$requests_result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Requests - Food Delivery System</title>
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

        /* Requests Table */
        .requests-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .requests-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .requests-table th,
        .requests-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }

        .requests-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .requests-table tr:hover {
            background: #f8f9fa;
        }

        .action-btn {
            padding: 8px 15px;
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

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-info:hover {
            background: #138496;
        }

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
            max-height: 60vh;
            overflow-y: auto;
        }

        .detail-row {
            display: flex;
            margin-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
            padding-bottom: 10px;
        }

        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .detail-label {
            font-weight: 600;
            color: #333;
            min-width: 140px;
            flex-shrink: 0;
        }

        .detail-value {
            color: #666;
            flex: 1;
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
            .sidebar-menu {
                display: flex;
                width: 100%;
            }
            .sidebar-menu li { flex: 1; }
            .main-content { margin-left: 0; }
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .requests-table { overflow-x: auto; }
            .detail-row { flex-direction: column; }
            .detail-label { margin-bottom: 5px; }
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
            <li><a href="restaurant_requests.php" class="active"><i class="fas fa-utensils icon"></i> Restaurant Requests</a></li>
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
            <h1>Restaurant Requests</h1>
            <p>Review and manage pending restaurant registration requests</p>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Requests Table -->
        <div class="requests-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Restaurant Name</th>
                        <th>Owner</th>
                        <th>Email</th>
                        <th>City</th>
                        <th>Requested Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($requests_result) > 0): ?>
                        <?php while ($request = mysqli_fetch_assoc($requests_result)): ?>
                            <tr>
                                <td><?php echo $request['request_id']; ?></td>
                                <td><?php echo htmlspecialchars($request['restaurant_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['owner_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['email']); ?></td>
                                <td><?php echo htmlspecialchars($request['city_name']); ?></td>
                                <td><?php echo date('d M, Y', strtotime($request['requested_at'])); ?></td>
                                <td>
                                    <button type="button" class="action-btn btn-info" onclick="viewDetails(<?php echo $request['request_id']; ?>)">
                                        View Details
                                    </button>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to approve this restaurant request?')">
                                        <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                        <button type="submit" name="approve_request" class="action-btn btn-success">Approve</button>
                                    </form>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to reject this restaurant request?')">
                                        <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                        <button type="submit" name="reject_request" class="action-btn btn-danger">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: #666;">
                                No pending restaurant requests found! 🎉
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Restaurant Request Details</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Details will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Store request data for modal (from PHP)
        const requestData = [
            <?php
            mysqli_data_seek($requests_result, 0); // Reset result pointer
            $first = true;
            while ($request = mysqli_fetch_assoc($requests_result)) {
                if (!$first) echo ",";
                echo json_encode($request);
                $first = false;
            }
            ?>
        ];

        // Modal functions
        function viewDetails(requestId) {
            const modal = document.getElementById('detailsModal');
            const modalBody = document.getElementById('modalBody');

            // Find the request data
            const request = requestData.find(r => r.request_id == requestId);

            if (request) {
                modalBody.innerHTML = `
                    <div class="detail-row">
                        <div class="detail-label">Restaurant Name:</div>
                        <div class="detail-value">${request.restaurant_name}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Owner Name:</div>
                        <div class="detail-value">${request.owner_name}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Email:</div>
                        <div class="detail-value">${request.email}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Phone:</div>
                        <div class="detail-value">${request.phone}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">City:</div>
                        <div class="detail-value">${request.city_name}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Address:</div>
                        <div class="detail-value">${request.address}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Cuisine Type:</div>
                        <div class="detail-value">${request.cuisine_type || 'Not specified'}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Description:</div>
                        <div class="detail-value">${request.description || 'No description provided'}</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Requested Date:</div>
                        <div class="detail-value">${new Date(request.requested_at).toLocaleDateString()}</div>
                    </div>
                `;
            } else {
                modalBody.innerHTML = `
                    <div style="text-align: center; padding: 40px; color: #dc3545;">
                        <p>❌ Request details not found</p>
                    </div>
                `;
            }

            modal.style.display = "block";
        }

        function closeModal() {
            document.getElementById('detailsModal').style.display = "none";
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('detailsModal');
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

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }
        }
