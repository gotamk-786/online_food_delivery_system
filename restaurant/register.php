<?php
include '../config.php';

$message = '';
$message_type = '';

$cities = [];
$city_query = "SELECT city_id, city_name FROM cities WHERE is_active = 1 ORDER BY city_name";
$city_result = mysqli_query($conn, $city_query);
if ($city_result) {
    while ($row = mysqli_fetch_assoc($city_result)) {
        $cities[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $restaurant_name = clean_input($_POST['restaurant_name'] ?? '');
    $owner_name = clean_input($_POST['owner_name'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $city_id = clean_input($_POST['city_id'] ?? '');
    $address = clean_input($_POST['address'] ?? '');
    $password = clean_input($_POST['password'] ?? '');
    $description = clean_input($_POST['description'] ?? '');
    $cuisine_type = clean_input($_POST['cuisine_type'] ?? '');

    if (empty($restaurant_name) || empty($owner_name) || empty($phone) || empty($email) || empty($city_id) || empty($address) || empty($password)) {
        $message = "All required fields must be filled.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please provide a valid email address.";
        $message_type = "error";
    } else {
        $email = strtolower($email);
        $existing = mysqli_query($conn, "SELECT restaurant_id FROM restaurant_users WHERE email = '$email' LIMIT 1");
        $pending = mysqli_query($conn, "SELECT request_id FROM restaurant_pending_requests WHERE email = '$email' LIMIT 1");

        if ((mysqli_num_rows($existing ?? []) > 0) || (mysqli_num_rows($pending ?? []) > 0)) {
            $message = "An account with this email already exists or is pending approval.";
            $message_type = "error";
        } else {
            $insert_query = "INSERT INTO restaurant_pending_requests 
                (restaurant_name, owner_name, email, password, phone, city_id, address, description, cuisine_type)
                VALUES 
                ('$restaurant_name', '$owner_name', '$email', '$password', '$phone', '$city_id', '$address', '$description', '$cuisine_type')";

            if (mysqli_query($conn, $insert_query)) {
                $message = "Registration submitted! Our admin team will review and approve shortly.";
                $message_type = "success";
            } else {
                $message = "Something went wrong: " . mysqli_error($conn);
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
    <title>Restaurant Registration - Food Delivery System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
        }

        .container {
            width: 100%;
            max-width: 850px;
            background: #fff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }

        h1 {
            text-align: center;
            margin-bottom: 10px;
            color: #111;
        }

        p.subtitle {
            text-align: center;
            color: #555;
            margin-bottom: 25px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #333;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            font-size: 0.95rem;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .alert {
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #166534;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            color: #b91c1c;
        }

        .submit-row {
            margin-top: 20px;
            text-align: right;
        }

        button {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: #fff;
            font-size: 1rem;
            cursor: pointer;
            font-weight: 600;
        }

        .links {
            margin-top: 10px;
            text-align: center;
        }

        .links a {
            color: #f5576c;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Partner With Us</h1>
        <p class="subtitle">Submit your restaurant details for admin approval.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="grid">
                <div>
                    <label for="restaurant_name">Restaurant Name*</label>
                    <input type="text" id="restaurant_name" name="restaurant_name" required>
                </div>
                <div>
                    <label for="owner_name">Owner Name*</label>
                    <input type="text" id="owner_name" name="owner_name" required>
                </div>
                <div>
                    <label for="phone">Phone*</label>
                    <input type="text" id="phone" name="phone" required>
                </div>
                <div>
                    <label for="email">Email*</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div>
                    <label for="city_id">City*</label>
                    <select id="city_id" name="city_id" required>
                        <option value="">Select City</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?php echo $city['city_id']; ?>"><?php echo htmlspecialchars($city['city_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="password">Password*</label>
                    <input type="password" id="password" name="password" required>
                </div>
            </div>

            <div style="margin-top:20px;">
                <label for="address">Address*</label>
                <input type="text" id="address" name="address" required>
            </div>

            <div style="margin-top:20px;">
                <label for="cuisine_type">Cuisine Type (optional)</label>
                <input type="text" id="cuisine_type" name="cuisine_type" placeholder="e.g. Fast Food, Continental">
            </div>

            <div style="margin-top:20px;">
                <label for="description">Restaurant Description</label>
                <textarea id="description" name="description" placeholder="Tell us about your restaurant."></textarea>
            </div>

            <div class="submit-row">
                <button type="submit">Submit for Approval</button>
            </div>
        </form>

        <div class="links">
            <p>Already approved? <a href="login.php">Login here</a></p>
            <p><a href="../index.php">Back to Home</a></p>
        </div>
    </div>
</body>
</html>
