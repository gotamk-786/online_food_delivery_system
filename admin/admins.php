<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit(); }
include '../config.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_admin'])) {
        $name = clean_input($_POST['admin_name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $password = clean_input($_POST['password'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        $errors = [];
        if (!$name || !$email || !$password) { $errors[] = 'Name, email, password are required.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Invalid email.'; }
        if (strlen($password) < 6) { $errors[] = 'Password must be at least 6 characters.'; }
        if (empty($errors)) {
            $exists = mysqli_query($conn, "SELECT admin_id FROM admin_users WHERE email='$email' LIMIT 1");
            if ($exists && mysqli_num_rows($exists) > 0) {
                $errors[] = 'Email already in use.';
            }
        }
        if (empty($errors)) {
            $q = "INSERT INTO admin_users (admin_name,email,password,phone,is_active) VALUES ('$name','$email','$password','$phone',1)";
            if (mysqli_query($conn, $q)) {
                $message = 'Admin created successfully.'; $message_type = 'success';
            } else { $message = 'Failed to create admin: ' . mysqli_error($conn); $message_type = 'error'; }
        } else { $message = implode(' ', $errors); $message_type = 'error'; }
    } elseif (isset($_POST['toggle_status'])) {
        $admin_id = (int)($_POST['admin_id'] ?? 0);
        $new_status = (int)($_POST['new_status'] ?? 0);
        if ($admin_id === (int)$_SESSION['admin_id']) { $message = 'Cannot deactivate yourself.'; $message_type = 'error'; }
        elseif ($admin_id > 0) {
            if (mysqli_query($conn, "UPDATE admin_users SET is_active=$new_status WHERE admin_id='$admin_id'")) {
                $message = $new_status ? 'Admin activated.' : 'Admin deactivated.'; $message_type = 'success';
            } else { $message = 'Update failed: ' . mysqli_error($conn); $message_type = 'error'; }
        }
    }
}

$admins = [];
$res = mysqli_query($conn, "SELECT admin_id, admin_name, email, phone, is_active, created_at FROM admin_users ORDER BY created_at DESC");
if ($res) { while ($row = mysqli_fetch_assoc($res)) { $admins[] = $row; } }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admins - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; box-shadow:0 2px 10px rgba(0,0,0,0.1); }
        .navbar-brand { font-size:1.4rem; font-weight:600; }
        .navbar-user span { margin-right:20px; font-weight:600; }
        .logout-btn { background: rgba(255,255,255,0.2); color:#fff; padding:8px 20px; border-radius:30px; text-decoration:none; border:1px solid rgba(255,255,255,0.3); }
        .page-wrapper { display:flex; }
        /* Sidebar */
        .sidebar { position: fixed; left:0; top:60px; width:260px; height:calc(100vh - 60px); background:white; box-shadow:2px 0 10px rgba(0,0,0,0.1); overflow-y:auto; z-index:50; }
        .sidebar-menu { list-style:none; padding:20px 0; }
        .sidebar-menu li { margin:5px 0; }
        .sidebar-menu a { display:flex; align-items:center; padding:15px 25px; color:#333; text-decoration:none; transition:all 0.3s ease; position:relative; font-weight:600; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: linear-gradient(90deg, #43e97b 0%, #38f9d7 100%); color:white; }
        .sidebar-menu a .icon { margin-right:12px; font-size:1.3em; }
        .main-content { margin-left:260px; padding:30px; flex:1; }
        .page-header h1 { font-size:1.8rem; margin-bottom:5px; }
        .alert { padding:12px 15px; border-radius:10px; margin-bottom:15px; font-weight:600; }
        .alert-success { background:rgba(34,197,94,0.15); color:#166534; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
        .card { background:#fff; border-radius:15px; box-shadow:0 15px 35px rgba(15,23,42,0.08); padding:20px; margin-bottom:20px; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:12px; border-bottom:1px solid #eef2f7; text-align:left; }
        thead { background:#f1f5f9; }
        .status-badge { padding:6px 12px; border-radius:999px; font-weight:700; font-size:0.85rem; }
        .status-active { background:rgba(34,197,94,0.15); color:#15803d; }
        .status-inactive { background:rgba(248,113,113,0.15); color:#b91c1c; }
        .form-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:12px; }
        input { padding:12px; border:1px solid #d1d5db; border-radius:10px; }
        button.primary-btn { padding:12px 18px; border:none; border-radius:10px; background:#2563eb; color:#fff; font-weight:700; cursor:pointer; }
        .action-btn { border:none; border-radius:8px; padding:8px 12px; font-weight:700; cursor:pointer; }
        .btn-warning { background:#f59e0b; color:#fff; }
        .btn-success { background:#16a34a; color:#fff; }
        @media (max-width:768px){ .main-content{ margin-left:0; } .sidebar{ transform:translateX(-100%);} }
    
        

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
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt icon"></i> Dashboard</a></li>
                <li><a href="admins.php" class="active"><i class="fas fa-user-shield icon"></i> Admins</a></li>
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
                <h1>Admins</h1>
                <p>Manage admin accounts (create, activate/deactivate).</p>
            </div>
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <div class="card">
                <h3>Add Admin</h3>
                <form method="POST" class="form-grid" style="margin-top:12px;">
                    <input type="hidden" name="add_admin" value="1">
                    <input type="text" name="admin_name" placeholder="Full name" required>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password (min 6 chars)" required>
                    <input type="text" name="phone" placeholder="Phone (optional)">
                    <button type="submit" class="primary-btn">Create Admin</button>
                </form>
            </div>
            <div class="card">
                <h3>Admin Users</h3>
                <div class="table-wrapper" style="overflow-x:auto; margin-top:12px;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($admins)): ?>
                                <tr><td colspan="6">No admins found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($admins as $admin): ?>
                                    <tr>
                                        <td><?php echo (int)$admin['admin_id']; ?></td>
                                        <td><?php echo htmlspecialchars($admin['admin_name']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['phone']); ?></td>
                                        <td><span class="status-badge <?php echo $admin['is_active'] ? 'status-active' : 'status-inactive'; ?>"><?php echo $admin['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                                        <td>
                                            <?php if ((int)$admin['admin_id'] === (int)$_SESSION['admin_id']): ?>
                                                <em>Current</em>
                                            <?php else: ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="admin_id" value="<?php echo (int)$admin['admin_id']; ?>">
                                                    <input type="hidden" name="new_status" value="<?php echo $admin['is_active'] ? 0 : 1; ?>">
                                                    <button type="submit" name="toggle_status" class="action-btn <?php echo $admin['is_active'] ? 'btn-warning' : 'btn-success'; ?>"><?php echo $admin['is_active'] ? 'Deactivate' : 'Activate'; ?></button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
