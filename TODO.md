# Online Food Delivery System 🍕🚚

## Project Introduction
**Online Food Delivery System** is a PHP and MySQL based web application that supports multiple user roles:  
**Customer**, **Restaurant**, **Rider**, and **Admin**.

The system allows customers to order food online, restaurants to manage menus and orders, riders to handle deliveries, and admins to control and monitor the entire platform.  
This project is designed for **local development using XAMPP or WAMP**.

---

## Table of Contents
1. Overview  
2. Features  
3. Tech Stack & Requirements  
4. Installation & Setup  
5. Configuration  
6. Default Accounts  
7. Folder Structure  
8. Development Notes  
9. Security Notes  
10. License  

---

## 1. Overview
The basic workflow of the system is:

- Customers browse restaurants, add items to cart, and place orders  
- Restaurants manage menus and process incoming orders  
- Riders accept orders and complete deliveries  
- Admin manages users, restaurants, riders, and orders  

---

## 2. Features ✅
- Multi-role system (Customer, Restaurant, Rider, Admin)  
- Restaurant menu management  
- Session-based cart and checkout system  
- Order tracking and order history  
- Rider assignment and delivery management  
- Admin approval system for restaurants and riders  

---

## 3. Tech Stack & Requirements 🔧
- PHP (7.4 or above recommended)  
- MySQL / MariaDB  
- HTML, CSS, JavaScript  
- XAMPP / WAMP (Windows)  
- Writable directory: `uploads/`  

---

## 4. Installation & Setup (XAMPP) 💡
1. Copy the project folder to: C:\xampp\htdocs\online_food_delivery
2. Start **Apache** and **MySQL** from the XAMPP Control Panel  
3. Open **phpMyAdmin** and import the `database.sql` file  
4. Check database credentials in `config.php`  
5. Open the project in your browser:http://localhost/online_food_delivery


---

## 5. Configuration ⚙️
- Main configuration file: `config.php`  
- This file handles:
- Database connection  
- Session management  
- Helper functions (input validation, redirects, etc.)

---

## 6. Default Accounts 🔑
**Admin Account (for testing):**
- Email: `admin@fooddelivery.com`  
- Password: `admin123`  

⚠️ It is strongly recommended to change the default password after login.

---

## 7. Folder Structure 📁
online_food_delivery/
│── index.php
│── config.php
│── database.sql
│── README.md
│── uploads/
│
├── admin/
├── customer/
├── restaurant/
└── rider/


---

## 8. Development Notes 🛠️
- Password hashing can be improved using `password_hash()`  
- Role-based access control can be made more secure  
- Email or notification features can be added in the future  

---

## 9. Security Notes ⚠️
- Avoid using plain-text passwords in production  
- Validate all user inputs on the server side  
- Use HTTPS and secure sessions in a live environment  

---

## 10. License
This project is created for **educational purposes**.  
You may add an MIT License or any other open-source license if required.

---

## Author
Developed as a university / practice project to understand web development with databse  concepts using PHP and MySQL.

