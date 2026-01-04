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
    $rider_name = clean_input($_POST['rider_name'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $password_raw = clean_input($_POST['password'] ?? '');
    $city_id = clean_input($_POST['city_id'] ?? '');
    $vehicle_type = clean_input($_POST['vehicle_type'] ?? 'bike');
    $vehicle_number = clean_input($_POST['vehicle_number'] ?? '');

    $errors = [];

    if (!$rider_name || !$phone || !$password_raw || !$city_id) {
        $errors[] = "Name, phone, password and city are required.";
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }

    if (strlen($password_raw) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if (!preg_match('/^[0-9+\-\s]+$/', $phone)) {
        $errors[] = "Phone number can include digits, +, - and spaces only.";
    }

    if (empty($errors)) {
        $phone_check = mysqli_query($conn, "SELECT rider_id FROM rider_users WHERE phone = '$phone' LIMIT 1");
        $pending_phone = mysqli_query($conn, "SELECT request_id FROM rider_pending_requests WHERE phone = '$phone' AND status = 'pending' LIMIT 1");
        if (($phone_check && mysqli_num_rows($phone_check) > 0) || ($pending_phone && mysqli_num_rows($pending_phone) > 0)) {
            $errors[] = "A rider with this phone already exists or is pending approval.";
        }

        if (!empty($email)) {
            $email_check = mysqli_query($conn, "SELECT rider_id FROM rider_users WHERE email = '$email' LIMIT 1");
            $pending_email = mysqli_query($conn, "SELECT request_id FROM rider_pending_requests WHERE email = '$email' AND status = 'pending' LIMIT 1");
            if (($email_check && mysqli_num_rows($email_check) > 0) || ($pending_email && mysqli_num_rows($pending_email) > 0)) {
                $errors[] = "This email is already associated with another rider.";
            }
        }
    }

    if (empty($errors)) {
        $password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);
        $insert = "INSERT INTO rider_pending_requests (rider_name, email, password, phone, city_id, vehicle_type, vehicle_number)
                   VALUES ('$rider_name', " . (!empty($email) ? "'$email'" : "NULL") . ", '$password_hashed', '$phone', '$city_id', '$vehicle_type', '$vehicle_number')";
        if (mysqli_query($conn, $insert)) {
            $message = "Thanks for applying! Our admin team will verify your details soon.";
            $message_type = "success";
        } else {
            $message = "Something went wrong: " . mysqli_error($conn);
            $message_type = "error";
        }
    } else {
        $message = implode(' ', $errors);
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rider Registration - Food Delivery System</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%); }
        .card { width:100%; max-width:520px; background:#fff; border-radius:20px; padding:30px; box-shadow:0 20px 45px rgba(0,0,0,0.2); }
        h1 { text-align:center; margin-bottom:5px; }
        p.subtitle { text-align:center; color:#555; margin-bottom:20px; }
        label { display:block; margin-bottom:6px; font-weight:600; color:#333; }
        input, select { width:100%; padding:12px; border-radius:10px; border:1px solid #d1d5db; margin-bottom:15px; }
        button { width:100%; padding:12px; border:none; border-radius:10px; background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%); color:#fff; font-size:1rem; font-weight:600; cursor:pointer; }
        .alert { padding:12px; border-radius:10px; margin-bottom:15px; font-weight:600; }
        .alert-success { background:rgba(34,197,94,0.15); color:#166534; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
        .links { text-align:center; margin-top:15px; }
        .links a { color:#0ea5e9; text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Join as Rider</h1>
        <p class="subtitle">Submit your details for admin verification.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>Name*</label>
            <input type="text" name="rider_name" value="<?php echo htmlspecialchars($_POST['rider_name'] ?? ''); ?>" required>

            <label>Email (optional)</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">

            <label>Phone*</label>
            <input type="text" name="phone" placeholder="+92-300-0000000" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>

            <label>Password*</label>
            <input type="password" name="password" required>

            <label>City*</label>
            <select name="city_id" required>
                <option value="">Select City</option>
                <?php foreach ($cities as $city): ?>
                    <option value="<?php echo $city['city_id']; ?>" <?php echo (($_POST['city_id'] ?? '') == $city['city_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($city['city_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Vehicle Type</label>
            <select name="vehicle_type">
                <?php
                $vehicle_types = ['bike' => 'Bike','bicycle' => 'Bicycle','scooter' => 'Scooter','car' => 'Car'];
                $selected_vehicle = $_POST['vehicle_type'] ?? 'bike';
                foreach ($vehicle_types as $key => $label): ?>
                    <option value="<?php echo $key; ?>" <?php echo $selected_vehicle === $key ? 'selected' : ''; ?>>
                        <?php echo $label; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Vehicle Number (optional)</label>
            <input type="text" name="vehicle_number" value="<?php echo htmlspecialchars($_POST['vehicle_number'] ?? ''); ?>">

            <button type="submit">Submit Application</button>
        </form>

        <div class="links">
            <a href="login.php">Back to login</a> · <a href="../index.php">Home</a>
        </div>
    </div>
</body>
</html>
