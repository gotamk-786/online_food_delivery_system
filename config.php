<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'food_delivery_system');

// Create Connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check Connection
if (!$conn) {
    die("❌ Connection failed: " . mysqli_connect_error());
}

// Set Character Set to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// Timezone Setting
date_default_timezone_set('Asia/Karachi');

// Session Start (if not already started)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Helper Function: Sanitize Input
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = mysqli_real_escape_string($conn, $data);
    return $data;
}

// Helper Function: Redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Helper Function: Show Alert and Redirect
function alert_redirect($message, $url) {
    echo "<script>alert('$message'); window.location.href='$url';</script>";
    exit();
}

// Helper Function: Calculate Distance (Haversine Formula)
function calculate_distance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // in kilometers
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earth_radius * $c;
    
    return round($distance, 2);
}

// Helper Function: Get Weather Delay by City
function get_weather_delay($city_id) {
    global $conn;
    $query = "SELECT delay_minutes FROM weather_records 
              WHERE city_id = '$city_id' AND is_active = 1 
              LIMIT 1";
    $result = mysqli_query($conn, $query);
    if ($row = mysqli_fetch_assoc($result)) {
        return $row['delay_minutes'];
    }
    return 0;
}

// Helper Function: Check if City is in Use
function is_city_in_use($city_id) {
    global $conn;
    
    // Check in customers
    $query = "SELECT COUNT(*) as count FROM customer_users WHERE city_id = '$city_id'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] > 0) return true;
    
    // Check in restaurants
    $query = "SELECT COUNT(*) as count FROM restaurant_users WHERE city_id = '$city_id'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] > 0) return true;
    
    // Check in riders
    $query = "SELECT COUNT(*) as count FROM rider_users WHERE city_id = '$city_id'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] > 0) return true;
    
    // Check in weather
    $query = "SELECT COUNT(*) as count FROM weather_records WHERE city_id = '$city_id'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] > 0) return true;
    
    return false;
}

// ✅ CONFIG FILE READY!
?>