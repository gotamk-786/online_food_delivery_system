<?php
include '../config.php';

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = (int) $_SESSION['customer_id'];
$customer_city = (int) ($_SESSION['customer_city_id'] ?? 0);
// Recover city from DB if session city is missing
if ($customer_city === 0) {
    $city_row = mysqli_query($conn, "SELECT city_id FROM customer_users WHERE customer_id = '$customer_id' LIMIT 1");
    if ($city_row && mysqli_num_rows($city_row) === 1) {
        $customer_city = (int) mysqli_fetch_assoc($city_row)['city_id'];
        $_SESSION['customer_city_id'] = $customer_city;
    }
}

$search = clean_input($_GET['search'] ?? '');
$cuisine = clean_input($_GET['cuisine'] ?? '');
$open_only = isset($_GET['open_only']) ? 1 : 0;

$base_query = "SELECT restaurant_id, restaurant_name, cuisine_type, rating, is_open, description
               FROM restaurant_users
               WHERE is_active = 1 AND city_id = '$customer_city'";
$filters = '';
if ($open_only) {
    $filters .= " AND is_open = 1";
}
if (!empty($search)) {
    $filters .= " AND restaurant_name LIKE '%$search%'";
}
if (!empty($cuisine)) {
    $filters .= " AND cuisine_type LIKE '%$cuisine%'";
}
$order_clause = 'rating DESC, restaurant_name ASC'; // fixed order for simplicity

$restaurants = [];
$query = $base_query . $filters . " ORDER BY $order_clause";
$result = mysqli_query($conn, $query);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        // delivery_time column may not exist; default to 30 if missing
        $row['delivery_time'] = isset($row['delivery_time']) ? $row['delivery_time'] : 30;
        $restaurants[] = $row;
    }
}

// Fallback: if none found for customer's city, show all active restaurants so the page is never empty.
$fallback_all_cities = false;
if (empty($restaurants)) {
    $fallback_all_cities = true;
    $query_all = "SELECT restaurant_id, restaurant_name, cuisine_type, rating, is_open, description
                  FROM restaurant_users
                  WHERE is_active = 1" . ($open_only ? " AND is_open = 1" : "") . "
                  ORDER BY $order_clause";
    $result_all = mysqli_query($conn, $query_all);
    if ($result_all) {
        while ($row = mysqli_fetch_assoc($result_all)) {
            $row['delivery_time'] = isset($row['delivery_time']) ? $row['delivery_time'] : 30;
            $restaurants[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurants Near You</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#0f172a; }
        .navbar { background:linear-gradient(135deg,#0ea5e9 0%,#6366f1 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .hero { background:#0f172a; color:#e2e8f0; padding:28px 30px; border-radius:18px; margin:20px 0 10px; display:flex; flex-wrap:wrap; gap:14px; align-items:center; justify-content:space-between; }
        .hero h1 { font-size:1.8rem; }
        .hero p { color:#cbd5e1; }
        .container { padding:30px; }
        form.filters { margin-top:20px; display:flex; flex-wrap:wrap; gap:12px; background:#fff; padding:15px; border-radius:15px; box-shadow:0 10px 25px rgba(15,23,42,0.08); align-items:flex-end; }
        input, select { padding:12px; border:1px solid #d1d5db; border-radius:12px; background:#f8fafc; }
        label.checkbox { display:flex; align-items:center; gap:6px; font-weight:600; color:#475569; }
        .btn-primary { padding:12px 18px; border:none; border-radius:12px; background:#0ea5e9; color:#fff; font-weight:700; cursor:pointer; }
        .restaurants-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:20px; margin-top:25px; }
        .restaurant-card { background:#fff; padding:18px; border-radius:15px; box-shadow:0 15px 35px rgba(15,23,42,0.08); border:1px solid #e2e8f0; display:flex; flex-direction:column; gap:8px; }
        .status { display:inline-block; padding:5px 12px; border-radius:999px; font-weight:700; font-size:0.85rem; }
        .open { background:rgba(34,197,94,0.12); color:#15803d; }
        .closed { background:rgba(248,113,113,0.12); color:#b91c1c; }
        .pill { display:inline-block; padding:6px 12px; border-radius:999px; background:#eef2ff; color:#312e81; font-weight:700; font-size:0.85rem; }
        .btn { display:inline-block; margin-top:8px; padding:10px 14px; border-radius:12px; background:#0ea5e9; color:#fff; text-decoration:none; font-weight:700; text-align:center; }
        .meta { color:#475569; font-size:0.95rem; }
        .empty { background:#fff; padding:18px; border-radius:12px; box-shadow:0 10px 25px rgba(15,23,42,0.06); border:1px dashed #cbd5e1; }
    </style>
</head>
<body>
    <div class="navbar">
        <div><strong>Restaurants</strong></div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="orders.php">Orders</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="hero">
            <div>
                <h1>Discover great food around you</h1>
                <p>Open kitchens, honest ratings, clear delivery times.</p>
            </div>
            <div class="pill">City ID: <?php echo $customer_city ?: 'Not set'; ?></div>
        </div>

        <form class="filters" method="GET">
            <input type="text" name="search" placeholder="Search restaurant" value="<?php echo htmlspecialchars($search); ?>">
            <input type="text" name="cuisine" placeholder="Cuisine type" value="<?php echo htmlspecialchars($cuisine); ?>">
            <label class="checkbox"><input type="checkbox" name="open_only" value="1" <?php echo $open_only ? 'checked' : ''; ?>> Open now only</label>
            <button type="submit" class="btn-primary">Filter</button>
        </form>

        <div class="restaurants-grid">
            <?php if (empty($restaurants)): ?>
                <div class="empty">
                    <strong>No restaurants found</strong>
                    <p class="meta">Try another city, clear filters, or uncheck “Open now only”.</p>
                </div>
            <?php else: ?>
                <?php foreach ($restaurants as $restaurant): ?>
                    <div class="restaurant-card">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                            <h3><?php echo htmlspecialchars($restaurant['restaurant_name']); ?></h3>
                            <span class="status <?php echo $restaurant['is_open'] ? 'open' : 'closed'; ?>">
                                <?php echo $restaurant['is_open'] ? 'Open' : 'Closed'; ?>
                            </span>
                        </div>
                        <div class="meta"><?php echo htmlspecialchars($restaurant['cuisine_type'] ?? 'Various cuisines'); ?></div>
                        <div class="meta">Rating: <?php echo number_format($restaurant['rating'], 1); ?>/5</div>
                        <div class="meta">Delivery Time: <?php echo $restaurant['delivery_time'] ?? 30; ?> min</div>
                        <p class="meta"><?php echo htmlspecialchars($restaurant['description'] ?? ''); ?></p>
                        <a href="menu.php?restaurant_id=<?php echo (int) $restaurant['restaurant_id']; ?>" class="btn">View Menu</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (!empty($restaurants) && $fallback_all_cities): ?>
            <p class="meta" style="margin-top:12px;">No restaurants in your city; showing all active restaurants instead.</p>
        <?php endif; ?>
    </div>
</body>
</html>
