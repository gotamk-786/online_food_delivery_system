<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Delivery System - Home</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 1200px;
        }

        .header {
            text-align: center;
            margin-bottom: 50px;
            animation: fadeInDown 0.8s ease;
        }

        .header h1 {
            color: white;
            font-size: 3em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .header p {
            color: rgba(255,255,255,0.9);
            font-size: 1.2em;
        }

        .login-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            padding: 20px;
        }

        .login-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
            cursor: pointer;
            animation: fadeInUp 0.8s ease;
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }

        .login-card:hover::before {
            left: 100%;
        }

        .login-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.4);
        }

        .login-card:nth-child(1) {
            animation-delay: 0.1s;
        }
        .login-card:nth-child(2) {
            animation-delay: 0.2s;
        }
        .login-card:nth-child(3) {
            animation-delay: 0.3s;
        }
        .login-card:nth-child(4) {
            animation-delay: 0.4s;
        }

        .icon-wrapper {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3em;
            transition: transform 0.3s ease;
        }

        .login-card:hover .icon-wrapper {
            transform: scale(1.1) rotate(5deg);
        }

        .customer-card .icon-wrapper {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .restaurant-card .icon-wrapper {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .rider-card .icon-wrapper {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .admin-card .icon-wrapper {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .login-card h2 {
            color: #333;
            font-size: 1.8em;
            margin-bottom: 10px;
        }

        .login-card p {
            color: #666;
            margin-bottom: 25px;
            font-size: 0.95em;
        }

        .login-btn {
            display: inline-block;
            padding: 12px 40px;
            border-radius: 50px;
            text-decoration: none;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1em;
        }

        .customer-card .login-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .restaurant-card .login-btn {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .rider-card .login-btn {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .admin-card .login-btn {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .login-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            color: rgba(255,255,255,0.8);
            animation: fadeIn 1s ease 0.5s both;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2em;
            }
            
            .login-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🍕 Food Delivery System</h1>
            <p>Choose your portal to get started</p>
        </div>

        <div class="login-grid">
            <!-- Customer Portal -->
            <div class="login-card customer-card" onclick="window.location.href='customer/login.php'">
                <div class="icon-wrapper">
                    👤
                </div>
                <h2>Customer</h2>
                <p>Order delicious food from your favorite restaurants</p>
                <a href="customer/login.php" class="login-btn">Enter Portal</a>
            </div>

            <!-- Restaurant Portal -->
            <div class="login-card restaurant-card" onclick="window.location.href='restaurant/login.php'">
                <div class="icon-wrapper">
                    🍽️
                </div>
                <h2>Restaurant</h2>
                <p>Manage your menu, orders and business operations</p>
                <a href="restaurant/login.php" class="login-btn">Enter Portal</a>
            </div>

            <!-- Rider Portal -->
            <div class="login-card rider-card" onclick="window.location.href='rider/login.php'">
                <div class="icon-wrapper">
                    🏍️
                </div>
                <h2>Rider</h2>
                <p>Deliver orders and earn money on the go</p>
                <a href="rider/login.php" class="login-btn">Enter Portal</a>
            </div>

            <!-- Admin Portal -->
            <div class="login-card admin-card" onclick="window.location.href='admin/login.php'">
                <div class="icon-wrapper">
                    👑
                </div>
                <h2>Admin</h2>
                <p>Manage the entire system and operations</p>
                <a href="admin/login.php" class="login-btn">Enter Portal</a>
            </div>
        </div>

        <div class="footer">
            <p>© 2024 Food Delivery System. All rights reserved.</p>
        </div>
    </div>

    <script>
        // Prevent back button after logout
        window.history.pushState(null, "", window.location.href);
        window.onpopstate = function() {
            window.history.pushState(null, "", window.location.href);
        };
    </script>
</body>
</html>