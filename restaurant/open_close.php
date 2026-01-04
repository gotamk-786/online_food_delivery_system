<?php
include '../config.php';

if (!isset($_SESSION['restaurant_id'])) {
    header("Location: login.php");
    exit();
}

$restaurant_id = (int) $_SESSION['restaurant_id'];
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_type'])) {
    $request_type = $_POST['request_type'] === 'open' ? 'open' : 'close';
    $reason = clean_input($_POST['reason'] ?? '');

    $pending_check = mysqli_query($conn, "SELECT request_id FROM restaurant_open_close_requests
                                          WHERE restaurant_id = '$restaurant_id' AND status = 'pending' LIMIT 1");
    if ($pending_check && mysqli_num_rows($pending_check) > 0) {
        $message = "You already have a pending request awaiting admin review.";
        $message_type = "error";
    } else {
        $query = "INSERT INTO restaurant_open_close_requests (restaurant_id, request_type, reason)
                  VALUES ('$restaurant_id', '$request_type', '$reason')";
        if (mysqli_query($conn, $query)) {
            $message = ucfirst($request_type) . " request submitted for approval.";
            $message_type = "success";
        } else {
            $message = "Failed to submit request: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

$requests = [];
$request_query = "SELECT * FROM restaurant_open_close_requests
                  WHERE restaurant_id = '$restaurant_id'
                  ORDER BY requested_at DESC LIMIT 10";
$request_result = mysqli_query($conn, $request_query);
if ($request_result) {
    while ($row = mysqli_fetch_assoc($request_result)) {
        $requests[] = $row;
    }
}

$status_query = mysqli_query($conn, "SELECT is_open FROM restaurant_users WHERE restaurant_id = '$restaurant_id' LIMIT 1");
$is_open = 0;
if ($status_query) {
    $is_open = (int) mysqli_fetch_assoc($status_query)['is_open'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open/Close Requests - Restaurant Portal</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#f093fb 0%,#f5576c 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; margin-bottom:10px; }
        .status-chip { display:inline-block; padding:6px 14px; border-radius:999px; font-weight:600; }
        .open { background:rgba(34,197,94,0.15); color:#166534; }
        .closed { background:rgba(248,113,113,0.15); color:#b91c1c; }
        .alert { padding:15px; border-radius:12px; margin-bottom:20px; font-weight:600; }
        .alert-success { background:rgba(34,197,94,0.15); color:#166534; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
        .card { background:#fff; padding:20px; border-radius:15px; box-shadow:0 15px 35px rgba(15,23,42,0.08); margin-top:20px; }
        label { display:block; margin-bottom:6px; font-weight:600; }
        textarea { width:100%; min-height:100px; padding:12px; border:1px solid #d1d5db; border-radius:10px; }
        button { padding:12px 20px; border:none; border-radius:10px; background:#f5576c; color:#fff; font-weight:600; cursor:pointer; margin-top:10px; }
        table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { padding:12px; border-bottom:1px solid #eef2f7; text-align:left; }
        thead { background:#f1f5f9; }
    </style>
</head>
<body>
    <div class="navbar">
        <div>Open/Close Requests</div>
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
        <h1>Current Status: 
            <span class="status-chip <?php echo $is_open ? 'open' : 'closed'; ?>">
                <?php echo $is_open ? 'Open' : 'Closed'; ?>
            </span>
        </h1>
        <p>Submit a request to change your availability. Admin will review and update the system.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h3>Submit Request</h3>
            <form method="POST">
                <label>Reason (Optional)</label>
                <textarea name="reason" placeholder="Let admin know why you need to switch your status."></textarea>
                <button type="submit" name="request_type" value="open">Request to Open</button>
                <button type="submit" name="request_type" value="close" style="background:#1f2933;">Request to Close</button>
            </form>
        </div>

        <div class="card">
            <h3>Recent Requests</h3>
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Reason</th>
                        <th>Admin Response</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="5">No requests submitted yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td><?php echo ucfirst($req['request_type']); ?></td>
                                <td><?php echo ucfirst($req['status']); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($req['reason'] ?? 'N/A')); ?></td>
                                <td><?php echo $req['admin_response'] ? nl2br(htmlspecialchars($req['admin_response'])) : 'Pending'; ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($req['requested_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
