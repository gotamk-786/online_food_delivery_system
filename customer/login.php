<?php
include '../config.php';

if (isset($_SESSION['customer_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email'] ?? '');
    $password = clean_input($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = "Please enter both email and password.";
    } else {
        $email = strtolower($email);
        $query = "SELECT * FROM customer_users WHERE email = '$email' AND is_active = 1 LIMIT 1";
        $result = mysqli_query($conn, $query);

        if ($result && mysqli_num_rows($result) === 1) {
            $customer = mysqli_fetch_assoc($result);

            if ($customer['password'] === $password) {
                $_SESSION['customer_id'] = $customer['customer_id'];
                $_SESSION['customer_city_id'] = $customer['city_id'];
                $_SESSION['customer_name'] = $customer['customer_name'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "Account not found or inactive.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Food Delivery System</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        .card { width:100%; max-width:420px; background:#fff; border-radius:20px; padding:30px; box-shadow:0 20px 45px rgba(0,0,0,0.2); }
        h1 { text-align:center; margin-bottom:10px; }
        p.subtitle { text-align:center; color:#666; margin-bottom:20px; }
        .form-group { margin-bottom:15px; }
        label { display:block; margin-bottom:6px; font-weight:600; color:#333; }
        input { width:100%; padding:12px; border-radius:10px; border:1px solid #d1d5db; }
        button { width:100%; padding:12px; border:none; border-radius:10px; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); color:#fff; font-size:1rem; font-weight:600; cursor:pointer; }
        .error { background:rgba(239,68,68,0.15); color:#b91c1c; padding:12px; border-radius:10px; margin-bottom:15px; font-weight:600; }
        .links { text-align:center; margin-top:15px; }
        .links a { color:#5a67d8; text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Customer Login</h1>
        <p class="subtitle">Access your personalized dashboard and orders.</p>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit">Login</button>
        </form>

        <div class="links">
            <p>New to the platform? <a href="register.php">Create customer account</a></p>
            <p><a href="../index.php">Back to Home</a></p>
        </div>
    </div>
</body>
</html>
