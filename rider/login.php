<?php
include '../config.php';

if (isset($_SESSION['rider_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = clean_input($_POST['phone'] ?? '');
    $password = clean_input($_POST['password'] ?? '');

    if (empty($phone) || empty($password)) {
        $error = "Phone and password are required.";
    } else {
        $query = "SELECT * FROM rider_users WHERE phone = '$phone' AND is_active = 1 LIMIT 1";
        $result = mysqli_query($conn, $query);

        if ($result && mysqli_num_rows($result) === 1) {
            $rider = mysqli_fetch_assoc($result);

            if (password_verify($password, $rider['password'])) {
                $_SESSION['rider_id'] = $rider['rider_id'];
                $_SESSION['rider_name'] = $rider['rider_name'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "Rider account not found or inactive.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rider Login - Food Delivery System</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%); }
        .card { width:100%; max-width:420px; background:#fff; border-radius:20px; padding:30px; box-shadow:0 20px 45px rgba(0,0,0,0.2); }
        h1 { text-align:center; margin-bottom:5px; }
        p.subtitle { text-align:center; color:#555; margin-bottom:20px; }
        label { display:block; margin-bottom:6px; font-weight:600; color:#333; }
        input { width:100%; padding:12px; border-radius:10px; border:1px solid #d1d5db; margin-bottom:15px; }
        button { width:100%; padding:12px; border:none; border-radius:10px; background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%); color:#fff; font-size:1rem; font-weight:600; cursor:pointer; }
        .error { background:rgba(239,68,68,0.15); color:#b91c1c; padding:12px; border-radius:10px; margin-bottom:15px; font-weight:600; }
        .links { text-align:center; margin-top:15px; }
        .links a { color:#0ea5e9; text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Rider Login</h1>
        <p class="subtitle">Access your delivery assignments.</p>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <label>Phone</label>
            <input type="text" name="phone" placeholder="+92-300-0000000" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit">Login</button>
        </form>

        <div class="links">
            <a href="register.php">Apply for Rider Account</a> · <a href="../index.php">Home</a>
        </div>
    </div>
</body>
</html>
