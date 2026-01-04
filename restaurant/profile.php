<?php
include '../config.php';

if (!isset($_SESSION['restaurant_id'])) {
    header("Location: login.php");
    exit();
}

$restaurant_id = (int) $_SESSION['restaurant_id'];
$message = '';
$message_type = '';
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

function ensure_hours($restaurant_id, $days, $conn) {
    foreach ($days as $day) {
        $exists = mysqli_query($conn, "SELECT hours_id FROM restaurant_hours WHERE restaurant_id = '$restaurant_id' AND day_of_week = '$day' LIMIT 1");
        if (!$exists || mysqli_num_rows($exists) === 0) {
            mysqli_query($conn, "INSERT INTO restaurant_hours (restaurant_id, day_of_week, opening_time, closing_time, is_closed)
                                 VALUES ('$restaurant_id', '$day', '09:00:00', '21:00:00', 0)");
        }
    }
}

ensure_hours($restaurant_id, $days, $conn);

$restaurant_query = mysqli_query($conn, "SELECT * FROM restaurant_users WHERE restaurant_id = '$restaurant_id' LIMIT 1");
$restaurant = mysqli_fetch_assoc($restaurant_query);

if (!$restaurant) {
    session_destroy();
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $owner_name = clean_input($_POST['owner_name'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        $address = clean_input($_POST['address'] ?? '');
        $description = clean_input($_POST['description'] ?? '');
        $cuisine_type = clean_input($_POST['cuisine_type'] ?? '');

        $query = "UPDATE restaurant_users SET
                    owner_name = '$owner_name',
                    phone = '$phone',
                    address = '$address',
                    description = '$description',
                    cuisine_type = '$cuisine_type'
                  WHERE restaurant_id = '$restaurant_id'";
        if (mysqli_query($conn, $query)) {
            $message = "Profile updated successfully.";
            $message_type = "success";
            $restaurant = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM restaurant_users WHERE restaurant_id = '$restaurant_id' LIMIT 1"));
        } else {
            $message = "Failed to update profile.";
            $message_type = "error";
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = clean_input($_POST['current_password'] ?? '');
        $new_password = clean_input($_POST['new_password'] ?? '');
        $confirm_password = clean_input($_POST['confirm_password'] ?? '');

        if ($current_password !== $restaurant['password']) {
            $message = "Current password is incorrect.";
            $message_type = "error";
        } elseif ($new_password !== $confirm_password) {
            $message = "New passwords do not match.";
            $message_type = "error";
        } elseif (strlen($new_password) < 6) {
            $message = "Password must be at least 6 characters.";
            $message_type = "error";
        } else {
            $update = "UPDATE restaurant_users SET password = '$new_password' WHERE restaurant_id = '$restaurant_id'";
            if (mysqli_query($conn, $update)) {
                $message = "Password updated.";
                $message_type = "success";
            } else {
                $message = "Failed to update password.";
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['update_hours'])) {
        foreach ($days as $day) {
            $open = clean_input($_POST['opening_time'][$day] ?? '09:00');
            $close = clean_input($_POST['closing_time'][$day] ?? '21:00');
            $is_closed = isset($_POST['is_closed'][$day]) ? 1 : 0;
            $open = $open . ':00';
            $close = $close . ':00';
            mysqli_query($conn, "UPDATE restaurant_hours SET opening_time = '$open', closing_time = '$close', is_closed = '$is_closed'
                                 WHERE restaurant_id = '$restaurant_id' AND day_of_week = '$day'");
        }
        $message = "Operating hours updated.";
        $message_type = "success";
    }
}

$hours = [];
$hours_result = mysqli_query($conn, "SELECT * FROM restaurant_hours WHERE restaurant_id = '$restaurant_id'");
if ($hours_result) {
    while ($row = mysqli_fetch_assoc($hours_result)) {
        $hours[$row['day_of_week']] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - Restaurant Portal</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#f093fb 0%,#f5576c 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; margin-bottom:10px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:20px; margin-top:20px; }
        .card { background:#fff; padding:20px; border-radius:15px; box-shadow:0 15px 35px rgba(15,23,42,0.08); }
        label { display:block; margin-bottom:6px; font-weight:600; }
        input, textarea { width:100%; padding:12px; border-radius:10px; border:1px solid #d1d5db; margin-bottom:12px; }
        textarea { min-height:100px; }
        button { padding:12px 20px; border:none; border-radius:10px; background:#f5576c; color:#fff; font-weight:600; cursor:pointer; }
        .alert { padding:15px; border-radius:12px; margin-bottom:20px; font-weight:600; }
        .alert-success { background:rgba(34,197,94,0.15); color:#166534; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
        table { width:100%; border-collapse:collapse; margin-top:15px; }
        th, td { padding:10px; border-bottom:1px solid #eef2f7; text-align:left; }
    </style>
</head>
<body>
    <div class="navbar">
        <div>Profile Settings</div>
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
        <h1>Manage Your Restaurant Profile</h1>
        <p>Keep your contact information and schedule up-to-date for better customer experience.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="grid">
            <div class="card">
                <h3>Business Details</h3>
                <form method="POST">
                    <label>Restaurant Name</label>
                    <input type="text" value="<?php echo htmlspecialchars($restaurant['restaurant_name']); ?>" disabled>
                    <label>Owner Name</label>
                    <input type="text" name="owner_name" value="<?php echo htmlspecialchars($restaurant['owner_name']); ?>" required>
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($restaurant['phone']); ?>" required>
                    <label>Address</label>
                    <input type="text" name="address" value="<?php echo htmlspecialchars($restaurant['address']); ?>" required>
                    <label>Cuisine Type</label>
                    <input type="text" name="cuisine_type" value="<?php echo htmlspecialchars($restaurant['cuisine_type']); ?>">
                    <label>Description</label>
                    <textarea name="description"><?php echo htmlspecialchars($restaurant['description']); ?></textarea>
                    <button type="submit" name="update_profile">Save Changes</button>
                </form>
            </div>

            <div class="card">
                <h3>Change Password</h3>
                <form method="POST">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                    <label>New Password</label>
                    <input type="password" name="new_password" required>
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                    <button type="submit" name="change_password">Update Password</button>
                </form>
            </div>
        </div>

        <div class="card" style="margin-top:20px;">
            <h3>Operating Hours</h3>
            <form method="POST">
                <table>
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Opening Time</th>
                            <th>Closing Time</th>
                            <th>Closed?</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($days as $day): 
                            $data = $hours[$day] ?? ['opening_time' => '09:00:00', 'closing_time' => '21:00:00', 'is_closed' => 0];
                        ?>
                            <tr>
                                <td><?php echo $day; ?></td>
                                <td>
                                    <input type="time" name="opening_time[<?php echo $day; ?>]" value="<?php echo substr($data['opening_time'], 0, 5); ?>">
                                </td>
                                <td>
                                    <input type="time" name="closing_time[<?php echo $day; ?>]" value="<?php echo substr($data['closing_time'], 0, 5); ?>">
                                </td>
                                <td>
                                    <input type="checkbox" name="is_closed[<?php echo $day; ?>]" <?php echo $data['is_closed'] ? 'checked' : ''; ?>>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <button type="submit" name="update_hours" style="margin-top:15px;">Update Hours</button>
            </form>
        </div>
    </div>
</body>
</html>
