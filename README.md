# 🖥 Digital Notice Board — XAMPP Installation Guide

## Folder Structure
Place everything inside XAMPP's `htdocs` folder:

```
C:\xampp\htdocs\noticeboard\
│
├── display.php          ← Students open this (read-only, safe)
├── db.php               ← Database config (NEVER visible to students)
├── api.php              ← Server-side API (session-protected)
├── setup.php            ← Run ONCE, then delete
├── .htaccess            ← Security rules
│
└── admin\
    ├── index.php        ← Admin dashboard (login required)
    ├── login.php        ← Login page
    ├── logout.php       ← Logout handler
    └── .htaccess        ← Admin folder security
```

---

## Step-by-Step Installation

### 1. Start XAMPP
Open XAMPP Control Panel and start:
- ✅ **Apache**
- ✅ **MySQL**

### 2. Copy Files
Copy the entire `noticeboard` folder to:
```
C:\xampp\htdocs\noticeboard\
```

### 3. Run Setup (Creates Database)
Open your browser and go to:
```
http://localhost/noticeboard/setup.php
```
This will:
- Create the `noticeboard` MySQL database
- Create all tables (notices, admins, settings)
- Create the default admin account
- Insert a sample notice

### 4. ⚠️ DELETE setup.php
After setup is complete, **delete** `setup.php` from the server:
```
C:\xampp\htdocs\noticeboard\setup.php  ← DELETE THIS
```

### 5. Open Admin Panel
```
http://localhost/noticeboard/admin/
```
Default credentials:
- **Username:** `admin`
- **Password:** `admin123`

🔐 Change these immediately in Settings → Change Password!

### 6. Open Display Board
On the monitor computer, open in fullscreen (F11):
```
http://<your-ip>/noticeboard/display.php
```

To find your IP: open Command Prompt and type `ipconfig`
Look for **IPv4 Address** (e.g. `192.168.1.105`)

Students open:
```
http://192.168.1.105/noticeboard/display.php
```

---

## Security Summary

| What students see | What they get |
|---|---|
| View source of display.php | Only HTML + clock JS. No credentials, no data |
| Try to open admin/index.php | Redirected to login page immediately |
| Try to open db.php directly | 403 Forbidden (blocked by .htaccess) |
| Try to open api.php directly | 403 Forbidden (no valid session) |
| Try to guess admin URL | Must have valid PHP session cookie |
| Try to tamper with POST data | CSRF token validation blocks it |

### Why it's secure:
- ✅ **Passwords stored as bcrypt hashes** in MySQL — not plaintext
- ✅ **PHP sessions** — authentication happens on the server, not in JavaScript
- ✅ **CSRF tokens** — prevent cross-site form submissions
- ✅ **Prepared statements** — prevent SQL injection
- ✅ **.htaccess rules** — block direct file access
- ✅ **No credentials in HTML/JS** — students can view source all they want
- ✅ **Session destroyed on logout** — back button won't work

---

## Changing MySQL Password (if needed)
If your XAMPP MySQL has a password, edit `db.php`:
```php
define('DB_PASS', 'your_mysql_password');
```

## Network Access
Make sure Windows Firewall allows Apache on port 80 for local network:
- Windows Firewall → Allow an app → Add Apache (httpd.exe)

---

## URL Reference

| URL | Who accesses |
|---|---|
| `http://[ip]/noticeboard/display.php` | Students / Monitor |
| `http://[ip]/noticeboard/admin/` | Admin only |
| `http://[ip]/noticeboard/admin/login.php` | Admin login page |
