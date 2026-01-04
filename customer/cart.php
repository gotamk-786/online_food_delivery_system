<?php
include '../config.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$cart = $_SESSION['cart'] ?? null;
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove_item'])) {
        $item_id = (int) ($_POST['item_id'] ?? 0);
        if ($cart && isset($cart['items'][$item_id])) {
            unset($_SESSION['cart']['items'][$item_id]);
            if (empty($_SESSION['cart']['items'])) {
                unset($_SESSION['cart']);
            }
        }
        header("Location: cart.php");
        exit();
    } elseif (isset($_POST['update_quantity'])) {
        $item_id = (int) ($_POST['item_id'] ?? 0);
        $quantity = max(1, (int) ($_POST['quantity'] ?? 1));
        if ($cart && isset($cart['items'][$item_id])) {
            $_SESSION['cart']['items'][$item_id]['quantity'] = $quantity;
        }
        header("Location: cart.php");
        exit();
    } elseif (isset($_POST['clear_cart'])) {
        unset($_SESSION['cart']);
        header("Location: cart.php");
        exit();
    }
}

$cart = $_SESSION['cart'] ?? null;
$subtotal = 0;
$delivery_charges = $cart['delivery_charges'] ?? 0;

if ($cart && !empty($cart['items'])) {
    foreach ($cart['items'] as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
}

$weather_delay = 0;
if ($cart && !empty($cart['city_id'])) {
    $weather_delay = get_weather_delay($cart['city_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        h1 { font-size:2rem; }
        table { width:100%; border-collapse:collapse; background:#fff; margin-top:20px; border-radius:15px; overflow:hidden; box-shadow:0 10px 25px rgba(15,23,42,0.08); }
        th, td { padding:14px; border-bottom:1px solid #eef2f7; text-align:left; font-size:0.95rem; vertical-align:middle; }
        thead { background:#f1f5f9; }
        .actions form { display:inline; }
        input.quantity { width:70px; padding:8px; border-radius:10px; border:1px solid #d1d5db; }
        button { padding:8px 12px; border:none; border-radius:10px; font-weight:600; cursor:pointer; }
        .btn-update { background:#667eea; color:#fff; }
        .btn-remove { background:#dc2626; color:#fff; }
        .summary { margin-top:25px; background:#fff; padding:20px; border-radius:15px; box-shadow:0 10px 25px rgba(15,23,42,0.08); }
        .summary p { margin-bottom:10px; }
        .summary .label { color:#6b7280; }
        .weather-note { background:#fff4e6; border-left:6px solid #fbbf24; padding:12px; border-radius:12px; margin-top:15px; }
        .cta { margin-top:20px; display:flex; gap:15px; }
        .cta a, .cta form button { padding:12px 18px; border-radius:12px; text-decoration:none; font-weight:600; }
        .cta-primary { background:#667eea; color:#fff; }
        .cta-secondary { background:#1f2933; color:#fff; }
    </style>
</head>
<body>
    <div class="navbar">
        <div><strong>Your Cart</strong></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="orders.php">Orders</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>Items Selected</h1>
        <?php if (!$cart || empty($cart['items'])): ?>
            <p>Your cart is empty. <a href="restaurants.php">Browse restaurants</a> to start ordering.</p>
        <?php else: ?>
            <p>Restaurant: <strong><?php echo htmlspecialchars($cart['restaurant_name']); ?></strong></p>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart['items'] as $item_id => $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($item['category']); ?></td>
                            <td>PKR <?php echo number_format($item['price'], 2); ?></td>
                            <td>
                                <form method="POST" style="display:flex; gap:10px; align-items:center;">
                                    <input type="hidden" name="item_id" value="<?php echo (int) $item_id; ?>">
                                    <input type="number" name="quantity" class="quantity" value="<?php echo (int) $item['quantity']; ?>" min="1">
                                    <button type="submit" name="update_quantity" class="btn-update">Update</button>
                                </form>
                            </td>
                            <td>PKR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            <td>
                                <form method="POST">
                                    <input type="hidden" name="item_id" value="<?php echo (int) $item_id; ?>">
                                    <button type="submit" name="remove_item" class="btn-remove">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="summary">
                <p><span class="label">Subtotal:</span> PKR <?php echo number_format($subtotal, 2); ?></p>
                <p><span class="label">Delivery Charges:</span> PKR <?php echo number_format($delivery_charges, 2); ?></p>
                <p><strong>Total:</strong> PKR <?php echo number_format($subtotal + $delivery_charges, 2); ?></p>
                <?php if ($weather_delay > 0): ?>
                    <div class="weather-note">
                        Expect delays of approximately <?php echo $weather_delay; ?> minutes due to current weather.
                    </div>
                <?php endif; ?>
            </div>

            <div class="cta">
                <a href="restaurants.php" class="cta-secondary">Add more items</a>
                <form method="POST">
                    <button type="submit" name="clear_cart" class="cta-secondary">Clear Cart</button>
                </form>
                <a href="checkout.php" class="cta-primary">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
