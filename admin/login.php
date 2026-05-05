<?php
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
}

// Already logged in → go to dashboard
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: index.php'); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        try {
            $db   = getDB();
            $stmt = $db->prepare("SELECT id, username, password FROM admins WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            // password_verify compares against bcrypt hash in DB — password NEVER in HTML
            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true); // prevent session fixation
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id']        = $admin['id'];
                $_SESSION['admin_username']  = $admin['username'];
                header('Location: index.php'); exit;
            } else {
                // Deliberate delay — slows brute-force attempts
                sleep(1);
                $error = 'Incorrect username or password.';
            }
        } catch (Exception $e) {
            $error = 'System error. Please try again.';
        }
    } else {
        $error = 'Please enter both username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Notice Board</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'DM Sans',sans-serif;background:#0b0d14;color:#eef0f6;min-height:100vh;display:flex;align-items:center;justify-content:center;}
.card{background:#13151e;border:1px solid rgba(255,255,255,0.1);border-radius:20px;padding:2.5rem;width:100%;max-width:400px;box-shadow:0 32px 80px rgba(0,0,0,0.6);}
.logo{font-family:'DM Serif Display',serif;font-size:1.6rem;color:#f5c842;text-align:center;margin-bottom:4px;}
.sub{font-size:0.78rem;color:#7a7f9a;text-align:center;margin-bottom:1.8rem;}
.field{display:flex;flex-direction:column;gap:5px;margin-bottom:1rem;}
label{font-size:0.72rem;font-weight:600;color:#7a7f9a;text-transform:uppercase;letter-spacing:0.08em;}
input{background:#0b0d14;border:1px solid rgba(255,255,255,0.12);border-radius:8px;padding:0.7rem 0.9rem;font-size:0.9rem;color:#eef0f6;outline:none;font-family:inherit;transition:border-color 0.15s;width:100%;}
input:focus{border-color:#f5c842;}
.error{background:rgba(244,151,142,0.12);border:1px solid rgba(244,151,142,0.3);border-radius:8px;padding:0.6rem 0.9rem;font-size:0.8rem;color:#f4978e;margin-bottom:1rem;}
.btn{background:#f5c842;color:#111;border:none;border-radius:8px;padding:0.75rem;font-size:0.9rem;font-weight:700;width:100%;cursor:pointer;font-family:inherit;transition:opacity 0.15s;margin-top:0.5rem;}
.btn:hover{opacity:0.87;}
.back{display:block;text-align:center;margin-top:1.2rem;font-size:0.78rem;color:#7a7f9a;text-decoration:none;}
.back:hover{color:#eef0f6;}
</style>
</head>
<body>
<div class="card">
  <div class="logo">🖥 Notice Board</div>
  <p class="sub">Admin Panel — Sign In</p>

  <?php if ($error): ?>
    <div class="error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <div class="field">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" placeholder="admin" autocomplete="username" required
             value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn">Sign In</button>
  </form>

  <a href="../display.php" class="back">← Back to Display Board</a>
</div>
</body>
</html>
