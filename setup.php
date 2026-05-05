<?php
// ─── SETUP SCRIPT ────────────────────────────────────────
// Run this ONCE at: http://localhost/noticeboard/setup.php
// Then DELETE this file from your server for security!

$host = 'localhost';
$user = 'root';
$pass = '';  // Change if you set a MySQL password

try {
    // Create database if not exists
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `noticeboard` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `noticeboard`");

    // ── Admins table ──
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admins` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `username`   VARCHAR(80)  NOT NULL UNIQUE,
            `password`   VARCHAR(255) NOT NULL,  -- bcrypt hash, never plaintext
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // ── Notices table ──
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `notices` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `title`      VARCHAR(120) NOT NULL,
            `body`       TEXT,
            `category`   ENUM('announcement','event','urgent','general','reminder','info') DEFAULT 'general',
            `author`     VARCHAR(80),
            `published`  TINYINT(1) DEFAULT 1,
            `sort_order` INT DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // ── Settings table ──
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `settings` (
            `key_name`  VARCHAR(60) PRIMARY KEY,
            `value`     VARCHAR(255)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // ── Default admin user (password: admin123) ──
    $existing = $pdo->query("SELECT COUNT(*) FROM `admins`")->fetchColumn();
    if ($existing == 0) {
        $hash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare("INSERT INTO `admins` (username, password) VALUES (?, ?)");
        $stmt->execute(['admin', $hash]);
    }

    // ── Default settings ──
    $defaults = [
        'org_name'       => 'Digital Notice Board',
        'slide_duration' => '8',
    ];
    $stmt = $pdo->prepare("INSERT IGNORE INTO `settings` (key_name, value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);

    // ── Sample notice ──
    $count = $pdo->query("SELECT COUNT(*) FROM `notices`")->fetchColumn();
    if ($count == 0) {
        $pdo->exec("
            INSERT INTO `notices` (title, body, category, author, published)
            VALUES (
                'Welcome to Digital Notice Board',
                'This board is now running on your local XAMPP server. Add notices from the Admin Panel.',
                'announcement',
                'Administrator',
                1
            )
        ");
    }

    echo '<!DOCTYPE html><html><head>
    <style>body{font-family:sans-serif;max-width:520px;margin:80px auto;padding:2rem;background:#0b0d14;color:#eef0f6;}
    .ok{background:#1b3a1b;border:1px solid #90d78a;border-radius:10px;padding:1.5rem;margin-bottom:1rem;}
    .warn{background:#3a2500;border:1px solid #ffc87a;border-radius:10px;padding:1.2rem;font-size:0.85rem;}
    h2{color:#90d78a;margin-bottom:0.5rem;} a{color:#f5c842;} code{background:#1a1d28;padding:2px 8px;border-radius:4px;font-size:0.85rem;}
    </style></head><body>
    <div class="ok">
      <h2>✅ Setup Complete!</h2>
      <p>Database and tables created successfully.</p>
      <p style="margin-top:0.75rem">Default login:<br>
        <code>Username: admin</code><br>
        <code>Password: admin123</code>
      </p>
      <p style="margin-top:1rem">
        <a href="admin/login.php">→ Go to Admin Panel</a> &nbsp;|&nbsp;
        <a href="display.php">→ View Display Board</a>
      </p>
    </div>
    <div class="warn">
      ⚠️ <strong>Security:</strong> Delete <code>setup.php</code> from your server after setup!
    </div>
    </body></html>';

} catch (PDOException $e) {
    echo '<pre style="color:red">Setup failed: ' . htmlspecialchars($e->getMessage()) . '</pre>';
}
