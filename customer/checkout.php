<?php
include '../config.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$cart = $_SESSION['cart'] ?? null;
if (!$cart || empty($cart['items'])) {
    header("Location: cart.php");
    exit();
}

$customer_id = (int) $_SESSION['customer_id'];
$customer_query = mysqli_query($conn, "SELECT customer_name, phone, address FROM customer_users WHERE customer_id = '$customer_id' LIMIT 1");
$customer = mysqli_fetch_assoc($customer_query);

$subtotal = 0;
foreach ($cart['items'] as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$delivery_charges = $cart['delivery_charges'];
$total = $subtotal + $delivery_charges;
$weather_delay = get_weather_delay($cart['city_id']);
$estimated_delivery_time = 30 + $weather_delay;

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_address = clean_input($_POST['delivery_address'] ?? $customer['address']);
    $contact_phone = clean_input($_POST['contact_phone'] ?? $customer['phone']);
    $payment_method = $_POST['payment_method'] === 'online' ? 'online' : 'cash';
    $special_instructions = clean_input($_POST['special_instructions'] ?? '');

    if (!$delivery_address || !$contact_phone) {
        $message = "Delivery address and phone are required.";
        $message_type = "error";
    } else {
        $payment_status = $payment_method === 'online' ? 'paid' : 'pending';
        $restaurant_id = $cart['restaurant_id'];

        mysqli_begin_transaction($conn);
        try {
            $order_query = "INSERT INTO customer_orders (
                customer_id, restaurant_id, order_status, delivery_address, customer_phone,
                subtotal, delivery_charges, total_amount, payment_method, payment_status,
                special_instructions, estimated_delivery_time, weather_delay
            ) VALUES (
                '$customer_id', '$restaurant_id', 'pending', '$delivery_address', '$contact_phone',
                '$subtotal', '$delivery_charges', '$total', '$payment_method', '$payment_status',
                '$special_instructions', '$estimated_delivery_time', '$weather_delay'
            )";

            if (!mysqli_query($conn, $order_query)) {
                throw new Exception('Order insert failed: ' . mysqli_error($conn));
            }

            $order_id = mysqli_insert_id($conn);

            foreach ($cart['items'] as $item_id => $item) {
                $item_name = $item['name'];
                $item_price = $item['price'];
                $quantity = $item['quantity'];
                $line_total = $item_price * $quantity;

                $item_insert = "INSERT INTO order_items (order_id, item_id, item_name, item_price, quantity, subtotal)
                                VALUES ('$order_id', '$item_id', '$item_name', '$item_price', '$quantity', '$line_total')";
                if (!mysqli_query($conn, $item_insert)) {
                    throw new Exception('Order item insert failed: ' . mysqli_error($conn));
                }
            }

            mysqli_commit($conn);
            unset($_SESSION['cart']);
            header("Location: orders.php?placed=1");
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $message = "Failed to place order: " . $e->getMessage();
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; display:grid; grid-template-columns:2fr 1fr; gap:25px; }
        .card { background:#fff; padding:20px; border-radius:15px; box-shadow:0 10px 30px rgba(15,23,42,0.08); }
        label { display:block; margin-bottom:6px; font-weight:600; }
        input, textarea, select { width:100%; padding:12px; border-radius:10px; border:1px solid #d1d5db; margin-bottom:15px; }
        textarea { min-height:80px; }
        button { padding:12px 18px; border:none; border-radius:12px; background:#667eea; color:#fff; font-weight:600; cursor:pointer; width:100%; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:8px; text-align:left; border-bottom:1px solid #eef2f7; }
        .weather-note { background:#fff4e6; border-left:6px solid #fbbf24; padding:12px; border-radius:12px; margin-top:10px; }
        .alert { padding:12px; border-radius:10px; margin-bottom:15px; font-weight:600; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
    </style>
</head>
<body>
    <div class="navbar">
        <div><strong>Checkout</strong></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="orders.php">Orders</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h2>Delivery Details</h2>
            <?php if (!empty($message) && $message_type === 'error'): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <form method="POST">
                <label>Delivery Address*</label>
                <textarea name="delivery_address" required><?php echo htmlspecialchars($_POST['delivery_address'] ?? $customer['address']); ?></textarea>

                <label>Contact Phone*</label>
                <input type="text" name="contact_phone" value="<?php echo htmlspecialchars($_POST['contact_phone'] ?? $customer['phone']); ?>" required>

                <label>Payment Method</label>
                <select name="payment_method">
                    <option value="cash" <?php echo (($_POST['payment_method'] ?? '') === 'cash') ? 'selected' : ''; ?>>Cash on Delivery</option>
                    <option value="online" <?php echo (($_POST['payment_method'] ?? '') === 'online') ? 'selected' : ''; ?>>Dummy Online (Paid)</option>
                </select>

                <label>Special Instructions</label>
                <textarea name="special_instructions" placeholder="Entrance directions, note for rider..."><?php echo htmlspecialchars($_POST['special_instructions'] ?? ''); ?></textarea>

                <button type="submit">Place Order</button>
            </form>
        </div>

        <div class="card">
            <h3>Order Summary</h3>
            <p>Restaurant: <strong><?php echo htmlspecialchars($cart['restaurant_name']); ?></strong></p>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart['items'] as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo (int) $item['quantity']; ?></td>
                            <td>PKR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p>Subtotal: PKR <?php echo number_format($subtotal, 2); ?></p>
            <p>Delivery Charges: PKR <?php echo number_format($delivery_charges, 2); ?></p>
            <p><strong>Total: PKR <?php echo number_format($total, 2); ?></strong></p>
            <p>Estimated Delivery: <?php echo $estimated_delivery_time; ?> minutes</p>
            <?php if ($weather_delay > 0): ?>
                <div class="weather-note">
                    Weather delay of <?php echo $weather_delay; ?> minutes already factored into the estimate.
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
