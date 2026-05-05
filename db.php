<?php
// ─── Database Configuration ───────────────────────────────
// This file stays on the SERVER. Students never see this.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Your XAMPP MySQL username
define('DB_PASS', '');           // Your XAMPP MySQL password (blank by default)
define('DB_NAME', 'noticeboard');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed. Run setup.php first.']));
        }
    }
    return $pdo;
}

// ─── Session Security ─────────────────────────────────────
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Strict',
        ]);
    }
    if (empty($_SESSION['admin_logged_in'])) {
        header('Location: login.php');
        exit;
    }
}

function isLoggedIn() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start(['cookie_httponly' => true]);
    }
    return !empty($_SESSION['admin_logged_in']);
}

// ─── CSRF Token ───────────────────────────────────────────
function csrfToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start(['cookie_httponly' => true]);
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf($token) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
