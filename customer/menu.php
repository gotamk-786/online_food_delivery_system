<?php
include '../config.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$restaurant_id = isset($_GET['restaurant_id']) ? (int) $_GET['restaurant_id'] : 0;
$customer_city = (int) ($_SESSION['customer_city_id'] ?? 0);

$restaurant_query = "SELECT restaurant_id, restaurant_name, cuisine_type, description, rating, is_open, city_id
                     FROM restaurant_users
                     WHERE restaurant_id = '$restaurant_id' AND is_active = 1 LIMIT 1";
$restaurant_result = mysqli_query($conn, $restaurant_query);
$restaurant = mysqli_fetch_assoc($restaurant_result);

if (!$restaurant || $restaurant['city_id'] != $customer_city) {
    header("Location: restaurants.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $item_id = (int) ($_POST['item_id'] ?? 0);
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

    $item_query = "SELECT i.item_id, i.item_name, i.price, i.description, i.image_url, i.is_available, c.category_name
                   FROM menu_items i
                   JOIN menu_categories c ON i.category_id = c.category_id
                   WHERE i.item_id = '$item_id' AND i.restaurant_id = '$restaurant_id' LIMIT 1";
    $item_result = mysqli_query($conn, $item_query);
    $item = mysqli_fetch_assoc($item_result);

    if ($item && $item['is_available']) {
        if (!isset($_SESSION['cart']) || $_SESSION['cart']['restaurant_id'] != $restaurant_id) {
            $_SESSION['cart'] = [
                'restaurant_id' => $restaurant_id,
                'restaurant_name' => $restaurant['restaurant_name'],
                'city_id' => $restaurant['city_id'],
                'items' => [],
                'delivery_charges' => 150
            ];
        }

        if (!isset($_SESSION['cart']['items'][$item_id])) {
            $_SESSION['cart']['items'][$item_id] = [
                'name' => $item['item_name'],
                'price' => $item['price'],
                'quantity' => $quantity,
                'image' => $item['image_url'],
                'category' => $item['category_name']
            ];
        } else {
            $_SESSION['cart']['items'][$item_id]['quantity'] += $quantity;
        }
    }

    header("Location: menu.php?restaurant_id=" . $restaurant_id);
    exit();
}

$categories = [];
$menu_query = "SELECT c.category_id, c.category_name, c.display_order,
                      i.item_id, i.item_name, i.price, i.description, i.image_url, i.is_available
               FROM menu_categories c
               LEFT JOIN menu_items i ON c.category_id = i.category_id
               WHERE c.restaurant_id = '$restaurant_id'
               ORDER BY c.display_order, c.category_name, i.item_name";
$menu_result = mysqli_query($conn, $menu_query);
if ($menu_result) {
    while ($row = mysqli_fetch_assoc($menu_result)) {
        $cat_id = $row['category_id'];
        if (!isset($categories[$cat_id])) {
            $categories[$cat_id] = [
                'name' => $row['category_name'],
                'items' => []
            ];
        }
        if (!empty($row['item_id'])) {
            $categories[$cat_id]['items'][] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($restaurant['restaurant_name']); ?> - Menu</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        .header { margin-bottom:20px; }
        .category { margin-top:25px; }
        .item-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:20px; }
        .item-card { background:#fff; border-radius:15px; padding:15px; box-shadow:0 10px 30px rgba(15,23,42,0.08); }
        .item-card img { width:100%; height:160px; object-fit:cover; border-radius:12px; }
        .status { display:inline-block; padding:4px 10px; border-radius:999px; font-size:0.8rem; font-weight:600; }
        .available { background:rgba(34,197,94,0.15); color:#166534; }
        .unavailable { background:rgba(248,113,113,0.15); color:#b91c1c; }
        form.add-cart { margin-top:10px; display:flex; gap:10px; align-items:center; }
        form.add-cart input { width:70px; padding:8px; border-radius:10px; border:1px solid #d1d5db; }
        form.add-cart button { padding:8px 12px; border:none; border-radius:10px; background:#667eea; color:#fff; font-weight:600; cursor:pointer; }
    </style>
</head>
<body>
    <div class="navbar">
        <div><strong><?php echo htmlspecialchars($restaurant['restaurant_name']); ?></strong></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="orders.php">Orders</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="header">
            <h1><?php echo htmlspecialchars($restaurant['restaurant_name']); ?></h1>
            <p><?php echo htmlspecialchars($restaurant['cuisine_type']); ?> · Rating: <?php echo number_format($restaurant['rating'], 1); ?>/5</p>
            <p><?php echo htmlspecialchars($restaurant['description'] ?? ''); ?></p>
            <p>Status:
                <span class="status <?php echo $restaurant['is_open'] ? 'available' : 'unavailable'; ?>">
                    <?php echo $restaurant['is_open'] ? 'Open' : 'Closed'; ?>
                </span>
            </p>
        </div>

        <?php if (empty($categories)): ?>
            <p>No menu items have been added for this restaurant yet.</p>
        <?php else: ?>
            <?php foreach ($categories as $category): ?>
                <div class="category">
                    <h2><?php echo htmlspecialchars($category['name']); ?></h2>
                    <div class="item-grid">
                        <?php if (empty($category['items'])): ?>
                            <p>No items available in this category.</p>
                        <?php else: ?>
                            <?php foreach ($category['items'] as $item): ?>
                                <div class="item-card">
                                    <?php if (!empty($item['image_url'])): ?>
                                        <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" alt="Menu item">
                                    <?php endif; ?>
                                    <h3><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                    <p><?php echo htmlspecialchars($item['description'] ?? ''); ?></p>
                                    <p>PKR <?php echo number_format($item['price'], 2); ?></p>
                                    <span class="status <?php echo $item['is_available'] ? 'available' : 'unavailable'; ?>">
                                        <?php echo $item['is_available'] ? 'Available' : 'Unavailable'; ?>
                                    </span>
                                    <?php if ($item['is_available']): ?>
                                        <form method="POST" class="add-cart">
                                            <input type="hidden" name="item_id" value="<?php echo (int) $item['item_id']; ?>">
                                            <input type="number" name="quantity" value="1" min="1">
                                            <button type="submit" name="add_to_cart">Add</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
