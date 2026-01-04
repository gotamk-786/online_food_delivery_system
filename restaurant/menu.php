<?php
include '../config.php';

if (!isset($_SESSION['restaurant_id'])) {
    header("Location: login.php");
    exit();
}

$restaurant_id = (int) $_SESSION['restaurant_id'];
$message = '';
$message_type = '';

function ensure_category_ownership($category_id, $restaurant_id, $conn) {
    $check = mysqli_query($conn, "SELECT category_id FROM menu_categories WHERE category_id = '$category_id' AND restaurant_id = '$restaurant_id' LIMIT 1");
    return $check && mysqli_num_rows($check) === 1;
}

function ensure_item_ownership($item_id, $restaurant_id, $conn) {
    $check = mysqli_query($conn, "SELECT item_id FROM menu_items WHERE item_id = '$item_id' AND restaurant_id = '$restaurant_id' LIMIT 1");
    return $check && mysqli_num_rows($check) === 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $category_name = clean_input($_POST['category_name'] ?? '');
        $display_order = (int) ($_POST['display_order'] ?? 0);

        if (empty($category_name)) {
            $message = "Category name cannot be empty.";
            $message_type = "error";
        } else {
            $query = "INSERT INTO menu_categories (restaurant_id, category_name, display_order)
                      VALUES ('$restaurant_id', '$category_name', '$display_order')";
            if (mysqli_query($conn, $query)) {
                $message = "Category added successfully.";
                $message_type = "success";
            } else {
                $message = "Failed to add category: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['delete_category'])) {
        $category_id = (int) ($_POST['category_id'] ?? 0);

        if ($category_id > 0 && ensure_category_ownership($category_id, $restaurant_id, $conn)) {
            $item_count = mysqli_query($conn, "SELECT COUNT(*) AS total FROM menu_items WHERE category_id = '$category_id'");
            $count = (int) mysqli_fetch_assoc($item_count)['total'];
            if ($count > 0) {
                $message = "Remove items under this category before deleting.";
                $message_type = "error";
            } else {
                mysqli_query($conn, "DELETE FROM menu_categories WHERE category_id = '$category_id'");
                $message = "Category removed.";
                $message_type = "success";
            }
        }
    } elseif (isset($_POST['add_item'])) {
        $category_id = (int) ($_POST['category_id'] ?? 0);
        $item_name = clean_input($_POST['item_name'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $description = clean_input($_POST['description'] ?? '');
        $is_vegetarian = isset($_POST['is_vegetarian']) ? 1 : 0;
        $preparation_time = (int) ($_POST['preparation_time'] ?? 15);

        if (!$category_id || empty($item_name) || $price <= 0) {
            $message = "Category, item name, and valid price are required.";
            $message_type = "error";
        } elseif (!ensure_category_ownership($category_id, $restaurant_id, $conn)) {
            $message = "Invalid category selected.";
            $message_type = "error";
        } else {
            $image_path = null;
            if (!empty($_FILES['item_image']['name'])) {
                $upload_dir = realpath(__DIR__ . '/../uploads/menu');
                if ($upload_dir === false) {
                    $target_dir = __DIR__ . '/../uploads/menu';
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    $upload_dir = realpath($target_dir);
                }
                if ($upload_dir) {
                    $extension = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
                    $filename = uniqid('menu_', true) . '.' . strtolower($extension);
                    $target_file = $upload_dir . DIRECTORY_SEPARATOR . $filename;
                    if (move_uploaded_file($_FILES['item_image']['tmp_name'], $target_file)) {
                        $image_path = 'uploads/menu/' . $filename;
                    }
                }
            }

            $query = "INSERT INTO menu_items (category_id, restaurant_id, item_name, description, price, image_url, is_available, is_vegetarian, preparation_time)
                      VALUES ('$category_id', '$restaurant_id', '$item_name', '$description', '$price', " . ($image_path ? "'$image_path'" : "NULL") . ", 1, '$is_vegetarian', '$preparation_time')";
            if (mysqli_query($conn, $query)) {
                $message = "Menu item added.";
                $message_type = "success";
            } else {
                $message = "Failed to add item: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['update_item'])) {
        $item_id = (int) ($_POST['item_id'] ?? 0);
        $item_name = clean_input($_POST['item_name'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $description = clean_input($_POST['description'] ?? '');
        $is_vegetarian = isset($_POST['is_vegetarian']) ? 1 : 0;
        $preparation_time = (int) ($_POST['preparation_time'] ?? 15);

        if ($item_id > 0 && ensure_item_ownership($item_id, $restaurant_id, $conn)) {
            $image_sql = '';
            if (!empty($_FILES['item_image']['name'])) {
                $upload_dir = realpath(__DIR__ . '/../uploads/menu');
                if ($upload_dir === false) {
                    $target_dir = __DIR__ . '/../uploads/menu';
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    $upload_dir = realpath($target_dir);
                }
                if ($upload_dir) {
                    $extension = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
                    $filename = uniqid('menu_', true) . '.' . strtolower($extension);
                    $target_file = $upload_dir . DIRECTORY_SEPARATOR . $filename;
                    if (move_uploaded_file($_FILES['item_image']['tmp_name'], $target_file)) {
                        $image_path = 'uploads/menu/' . $filename;
                        $image_sql = ", image_url = '$image_path'";
                    }
                }
            }

            $query = "UPDATE menu_items SET
                        item_name = '$item_name',
                        price = '$price',
                        description = '$description',
                        is_vegetarian = '$is_vegetarian',
                        preparation_time = '$preparation_time'
                        $image_sql
                      WHERE item_id = '$item_id' AND restaurant_id = '$restaurant_id'";

            if (mysqli_query($conn, $query)) {
                $message = "Item updated.";
                $message_type = "success";
            } else {
                $message = "Failed to update item: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } elseif (isset($_POST['delete_item'])) {
        $item_id = (int) ($_POST['item_id'] ?? 0);
        if ($item_id > 0 && ensure_item_ownership($item_id, $restaurant_id, $conn)) {
            mysqli_query($conn, "DELETE FROM menu_items WHERE item_id = '$item_id'");
            $message = "Menu item removed.";
            $message_type = "success";
        }
    } elseif (isset($_POST['toggle_item'])) {
        $item_id = (int) ($_POST['item_id'] ?? 0);
        if ($item_id > 0 && ensure_item_ownership($item_id, $restaurant_id, $conn)) {
            mysqli_query($conn, "UPDATE menu_items SET is_available = 1 - is_available WHERE item_id = '$item_id'");
        }
    }
}

$categories = [];
$categories_result = mysqli_query($conn, "SELECT * FROM menu_categories WHERE restaurant_id = '$restaurant_id' ORDER BY display_order, category_name");
if ($categories_result) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row;
    }
}

$items = [];
$items_query = "SELECT i.*, c.category_name
                FROM menu_items i
                JOIN menu_categories c ON i.category_id = c.category_id
                WHERE i.restaurant_id = '$restaurant_id'
                ORDER BY c.display_order, c.category_name, i.item_name";
$items_result = mysqli_query($conn, $items_query);
if ($items_result) {
    while ($row = mysqli_fetch_assoc($items_result)) {
        $items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Management</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background:#f5f7fa; color:#1f2933; }
        .navbar { background:linear-gradient(135deg,#f093fb 0%,#f5576c 100%); padding:15px 30px; display:flex; justify-content:space-between; align-items:center; color:#fff; }
        .navbar a { color:#fff; text-decoration:none; margin-left:15px; font-weight:600; }
        .container { padding:30px; }
        .page-header h1 { font-size:2rem; margin-bottom:10px; }
        .alert { padding:15px; border-radius:12px; margin-bottom:20px; font-weight:600; }
        .alert-success { background:rgba(34,197,94,0.15); color:#166534; }
        .alert-error { background:rgba(239,68,68,0.15); color:#b91c1c; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:20px; }
        .card { background:#fff; padding:20px; border-radius:15px; box-shadow:0 15px 35px rgba(15,23,42,0.08); }
        label { display:block; margin-bottom:6px; font-weight:600; color:#374151; }
        input, select, textarea { width:100%; padding:12px; border-radius:10px; border:1px solid #d1d5db; font-size:0.95rem; margin-bottom:12px; }
        textarea { min-height:80px; }
        button { padding:10px 16px; border:none; border-radius:10px; background:#f5576c; color:#fff; font-weight:600; cursor:pointer; }
        table { width:100%; border-collapse:collapse; margin-top:25px; background:#fff; border-radius:15px; overflow:hidden; box-shadow:0 15px 35px rgba(15,23,42,0.08); }
        th, td { padding:14px; border-bottom:1px solid #eef2f7; text-align:left; font-size:0.95rem; vertical-align:top; }
        thead { background:#f1f5f9; }
        .status-badge { padding:6px 12px; border-radius:999px; font-size:0.85rem; font-weight:600; display:inline-block; }
        .status-available { background:rgba(34,197,94,0.15); color:#166534; }
        .status-unavailable { background:rgba(248,113,113,0.15); color:#b91c1c; }
        .actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:8px; }
        .actions form { display:inline; }
        .actions button { background:#d1d5db; color:#111827; }
        .actions .danger { background:#dc2626; color:#fff; }
        .actions .secondary { background:#1f2933; color:#fff; }
        img.menu-thumb { width:70px; height:70px; object-fit:cover; border-radius:10px; }
    </style>
</head>
<body>
    <div class="navbar">
        <div>Menu Management</div>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="orders.php">Orders</a>
            <a href="menu.php">Menu</a>
            <a href="open_close.php">Open/Close</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1>Customize Your Menu</h1>
            <p>Manage categories, items, and availability in one place.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="grid">
            <div class="card">
                <h3>Add Category</h3>
                <form method="POST">
                    <label>Category Name</label>
                    <input type="text" name="category_name" required>
                    <label>Display Order</label>
                    <input type="number" name="display_order" value="0">
                    <button type="submit" name="add_category">Add Category</button>
                </form>
            </div>

            <div class="card">
                <h3>Add Menu Item</h3>
                <form method="POST" enctype="multipart/form-data">
                    <label>Category</label>
                    <select name="category_id" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label>Item Name</label>
                    <input type="text" name="item_name" required>
                    <label>Price (PKR)</label>
                    <input type="number" step="0.01" name="price" required>
                    <label>Preparation Time (minutes)</label>
                    <input type="number" name="preparation_time" value="15">
                    <label>Description</label>
                    <textarea name="description" placeholder="Short description of the dish"></textarea>
                    <label>Upload Image</label>
                    <input type="file" name="item_image" accept="image/*">
                    <label><input type="checkbox" name="is_vegetarian"> Vegetarian</label>
                    <button type="submit" name="add_item">Add Item</button>
                </form>
            </div>
        </div>

        <div class="card" style="margin-top:30px;">
            <h3>Existing Categories</h3>
            <?php if (empty($categories)): ?>
                <p>No categories added yet.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($categories as $category): ?>
                        <li style="margin-bottom:10px;">
                            <strong><?php echo htmlspecialchars($category['category_name']); ?></strong> (Order: <?php echo (int) $category['display_order']; ?>)
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="category_id" value="<?php echo (int) $category['category_id']; ?>">
                                <button type="submit" name="delete_category" class="danger" onclick="return confirm('Delete this category?')">Delete</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Category</th>
                    <th>Details</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="4">No menu items added yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item['item_name']); ?></strong><br>
                                PKR <?php echo number_format($item['price'], 2); ?><br>
                                <?php if (!empty($item['image_url'])): ?>
                                    <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" class="menu-thumb" alt="Item image">
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                            <td>
                                <p><?php echo nl2br(htmlspecialchars($item['description'] ?? '')); ?></p>
                                <p>Prep Time: <?php echo (int) $item['preparation_time']; ?> min</p>
                                <p><?php echo $item['is_vegetarian'] ? 'Vegetarian' : 'Non-Vegetarian'; ?></p>
                                <span class="status-badge status-<?php echo $item['is_available'] ? 'available' : 'unavailable'; ?>">
                                    <?php echo $item['is_available'] ? 'Available' : 'Unavailable'; ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="actions" enctype="multipart/form-data">
                                    <input type="hidden" name="item_id" value="<?php echo (int) $item['item_id']; ?>">
                                    <label>Name</label>
                                    <input type="text" name="item_name" value="<?php echo htmlspecialchars($item['item_name']); ?>">
                                    <label>Price</label>
                                    <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($item['price']); ?>">
                                    <label>Description</label>
                                    <textarea name="description"><?php echo htmlspecialchars($item['description']); ?></textarea>
                                    <label>Prep Time</label>
                                    <input type="number" name="preparation_time" value="<?php echo (int) $item['preparation_time']; ?>">
                                    <label>Update Image</label>
                                    <input type="file" name="item_image" accept="image/*">
                                    <label><input type="checkbox" name="is_vegetarian" <?php echo $item['is_vegetarian'] ? 'checked' : ''; ?>> Vegetarian</label>
                                    <div class="actions">
                                        <button type="submit" name="update_item" class="secondary">Save</button>
                                        <button type="submit" name="toggle_item"><?php echo $item['is_available'] ? 'Mark Unavailable' : 'Mark Available'; ?></button>
                                        <button type="submit" name="delete_item" class="danger" onclick="return confirm('Delete this item?')">Delete</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
