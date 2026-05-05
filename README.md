# 📋 Digital Notice Board

A lightweight, web-based **Digital Notice Board** system designed for schools, 
offices, and organizations to display announcements in real time on any screen or monitor.

## ✨ Features
- 🖥️ Fullscreen display mode for monitors & TVs
- 🔐 Secure admin panel with login authentication
- 📢 Create, edit, and delete notices instantly
- 🔄 Auto-refreshing display — no manual reload needed
- 🛡️ CSRF protection & bcrypt password hashing
- 📱 Responsive design — works on any device
- ⚡ RESTful API backend (api.php)

## 🛠️ Tech Stack
| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.x |
| Database | MySQL |
| Server | Apache (Ubuntu) |
| Security | PDO, CSRF Tokens, Bcrypt |

## 🚀 Installation

### Requirements
- Ubuntu Server
- Apache2
- PHP 8.x
- MySQL

### Steps
1. Clone the repository
   git clone https://github.com/yourusername/digital-noticeboard.git

2. Move to web directory
   sudo mv digital-noticeboard /var/www/html/app/noticeboard

3. Set permissions
   sudo chown -R www-data:www-data /var/www/html/app/noticeboard

4. Configure database in db.php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_mysql_user');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'noticeboard');

5. Run setup
   http://your-server-ip/app/noticeboard/setup.php

6. Delete setup.php after installation
   sudo rm /var/www/html/app/noticeboard/setup.php

## 🔑 Default Admin Login
- URL: /app/noticeboard/admin/
- Username: admin
- Password: admin123
⚠️ Change password immediately after first login!

## 📺 Usage
| URL | Purpose |
|-----|---------|
| /app/noticeboard/display.php | Public display screen |
| /app/noticeboard/admin/ | Admin panel |
| /app/noticeboard/api.php | REST API |

## 👤 Author
Developed by igris
