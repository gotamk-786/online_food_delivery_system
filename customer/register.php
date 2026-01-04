<?php
include '../config.php';

$message = '';
$message_type = '';

$cities = [];
$city_result = mysqli_query($conn, "SELECT city_id, city_name FROM cities WHERE is_active = 1 ORDER BY city_name");
if ($city_result) {
    while ($row = mysqli_fetch_assoc($city_result)) {
        $cities[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = clean_input($_POST['customer_name'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $password = clean_input($_POST['password'] ?? '');
    $city_id = clean_input($_POST['city_id'] ?? '');
    $address = clean_input($_POST['address'] ?? '');

    if (!$customer_name || !$email || !$phone || !$password || !$city_id) {
        $message = "All required fields must be filled.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
        $message_type = "error";
    } else {
        $email = strtolower($email);
        $email_check = mysqli_query($conn, "SELECT customer_id FROM customer_users WHERE email = '$email' LIMIT 1");
        if ($email_check && mysqli_num_rows($email_check) > 0) {
            $message = "An account with this email already exists.";
            $message_type = "error";
        } else {
            $query = "INSERT INTO customer_users (customer_name, email, password, phone, city_id, address)
                      VALUES ('$customer_name', '$email', '$password', '$phone', '$city_id', '$address')";
            if (mysqli_query($conn, $query)) {
                $message = "Account created! Please login to continue.";
                $message_type = "success";
            } else {
                $message = "Registration failed: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - Food Delivery System</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { min-height:100vh; display:flex; justify-content:center; align-items:center; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); padding:20px; }
        .card { width:100%; max-width:520px; background:#fff; border-radius:20px; padding:30px; box-shadow:0 20px 45px rgba(0,0,0,0.2); }
        h1 { text-align:center; margin-bottom:5px; }
        p.subtitle { text-align:center; color:#555; margin-bottom:20px; }
        label { display:block; margin-bottom:6px; font-weight:600; color:#333; }
        input, select, textarea { width:100%; padding:12px; border-radius:10px; border:1px solid #d1d5db; margin-bottom:15px; font-size:0.95rem; }
        textarea { min-height:80px; }
        button { width:100%; padding:12px; border:none; border-radius:10px; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); color:#fff; font-size:1rem; font-weight:600; cursor:pointer; }
        .alert { padding:12px; border-radius:10px; margin-bottom:15px; font-weight:600; }
        .alert-success { background:rgba(34,197,94,0.15); color:#166534; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
        .links { text-align:center; margin-top:15px; }
        .links a { color:#5a67d8; text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Create Customer Account</h1>
        <p class="subtitle">Order from your favorite restaurants in your city.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label for="customer_name">Full Name*</label>
            <input type="text" id="customer_name" name="customer_name" required>

            <label for="email">Email*</label>
            <input type="email" id="email" name="email" required>

            <label for="phone">Phone*</label>
            <input type="text" id="phone" name="phone" placeholder="+92-300-0000000" required>

            <label for="city_id">City*</label>
            <select id="city_id" name="city_id" required>
                <option value="">Select City</option>
                <?php foreach ($cities as $city): ?>
                    <option value="<?php echo $city['city_id']; ?>"><?php echo htmlspecialchars($city['city_name']); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="address">Address</label>
            <textarea id="address" name="address" placeholder="House #, Street, Area"></textarea>

            <label for="password">Password*</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Register</button>
        </form>

        <div class="links">
            <p>Already have an account? <a href="login.php">Login here</a></p>
            <p><a href="../index.php">Back to Home</a></p>
        </div>
    </div>
</body>
</html>
