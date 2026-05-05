<?php
// ─── API endpoint — all data operations happen SERVER-SIDE ───
// Students CAN call public_notices but get zero sensitive data.
// All admin actions require a valid server session.

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── PUBLIC: Return only published notices (safe for anyone) ──
if ($action === 'public_notices') {
    $db = getDB();
    $stmt = $db->query(
        "SELECT id, title, body, category, author, created_at
         FROM notices
         WHERE published = 1
         ORDER BY sort_order DESC, created_at DESC"
    );
    echo json_encode($stmt->fetchAll());
    exit;
}

// ── ALL OTHER ACTIONS: Require admin session ──────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
}
if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorised']);
    exit;
}

// Verify CSRF for state-changing actions
$mutating = ['add_notice','edit_notice','delete_notice','toggle_pub','save_settings','change_password','change_username'];
if (in_array($action, $mutating)) {
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verifyCsrf($token)) {
        http_response_code(403);
        echo json_encode(['error' => 'CSRF validation failed']);
        exit;
    }
}

$db = getDB();

switch ($action) {

    // ── Get all notices (admin view) ──
    case 'get_notices':
        $cat = $_GET['cat'] ?? 'all';
        if ($cat !== 'all') {
            $stmt = $db->prepare("SELECT * FROM notices WHERE category=? ORDER BY sort_order DESC, created_at DESC");
            $stmt->execute([$cat]);
        } else {
            $stmt = $db->query("SELECT * FROM notices ORDER BY sort_order DESC, created_at DESC");
        }
        echo json_encode($stmt->fetchAll());
        break;

    // ── Add notice ──
    case 'add_notice':
        $title = trim($_POST['title'] ?? '');
        if (!$title) { echo json_encode(['error' => 'Title required']); exit; }
        $stmt = $db->prepare(
            "INSERT INTO notices (title, body, category, author, published) VALUES (?,?,?,?,?)"
        );
        $stmt->execute([
            substr($title, 0, 120),
            trim($_POST['body'] ?? ''),
            in_array($_POST['category']??'', ['announcement','event','urgent','general','reminder','info'])
                ? $_POST['category'] : 'general',
            substr(trim($_POST['author'] ?? ''), 0, 80),
            ($_POST['published'] ?? '0') === '1' ? 1 : 0,
        ]);
        echo json_encode(['ok' => true, 'id' => $db->lastInsertId()]);
        break;

    // ── Edit notice ──
    case 'edit_notice':
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        if (!$id || !$title) { echo json_encode(['error' => 'Invalid']); exit; }
        $stmt = $db->prepare(
            "UPDATE notices SET title=?, body=?, category=?, author=?, published=? WHERE id=?"
        );
        $stmt->execute([
            substr($title, 0, 120),
            trim($_POST['body'] ?? ''),
            in_array($_POST['category']??'', ['announcement','event','urgent','general','reminder','info'])
                ? $_POST['category'] : 'general',
            substr(trim($_POST['author'] ?? ''), 0, 80),
            ($_POST['published'] ?? '0') === '1' ? 1 : 0,
            $id,
        ]);
        echo json_encode(['ok' => true]);
        break;

    // ── Delete notice ──
    case 'delete_notice':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { echo json_encode(['error' => 'Invalid']); exit; }
        $db->prepare("DELETE FROM notices WHERE id=?")->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    // ── Toggle published ──
    case 'toggle_pub':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { echo json_encode(['error' => 'Invalid']); exit; }
        $db->prepare("UPDATE notices SET published = 1 - published WHERE id=?")->execute([$id]);
        $pub = $db->prepare("SELECT published FROM notices WHERE id=?");
        $pub->execute([$id]);
        echo json_encode(['ok' => true, 'published' => (bool)$pub->fetchColumn()]);
        break;

    // ── Stats ──
    case 'stats':
        $total   = $db->query("SELECT COUNT(*) FROM notices")->fetchColumn();
        $pubC    = $db->query("SELECT COUNT(*) FROM notices WHERE published=1")->fetchColumn();
        $draft   = $db->query("SELECT COUNT(*) FROM notices WHERE published=0")->fetchColumn();
        $urgent  = $db->query("SELECT COUNT(*) FROM notices WHERE category='urgent'")->fetchColumn();
        echo json_encode(compact('total','pubC','draft','urgent'));
        break;

    // ── Save settings ──
    case 'save_settings':
        $org = substr(trim($_POST['org_name'] ?? ''), 0, 120) ?: 'Notice Board';
        $dur = max(3, min(60, (int)($_POST['slide_duration'] ?? 8)));
        $stmt = $db->prepare("INSERT INTO settings (key_name, value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=?");
        $stmt->execute(['org_name', $org, $org]);
        $stmt->execute(['slide_duration', $dur, $dur]);
        echo json_encode(['ok' => true]);
        break;

    // ── Change password ──
    case 'change_password':
        $cur  = $_POST['current'] ?? '';
        $new  = $_POST['new']     ?? '';
        $conf = $_POST['confirm'] ?? '';
        $uid  = (int)$_SESSION['admin_id'];
        $row  = $db->prepare("SELECT password FROM admins WHERE id=?");
        $row->execute([$uid]);
        $hash = $row->fetchColumn();
        if (!password_verify($cur, $hash)) { echo json_encode(['error' => 'Current password wrong']); exit; }
        if (strlen($new) < 6)              { echo json_encode(['error' => 'Min 6 characters']); exit; }
        if ($new !== $conf)                { echo json_encode(['error' => 'Passwords do not match']); exit; }
        $db->prepare("UPDATE admins SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_BCRYPT, ['cost'=>12]), $uid]);
        echo json_encode(['ok' => true]);
        break;

    // ── Change username ──
    case 'change_username':
        $newU = trim($_POST['username'] ?? '');
        $pwd  = $_POST['password'] ?? '';
        $uid  = (int)$_SESSION['admin_id'];
        if (strlen($newU) < 3) { echo json_encode(['error' => 'Min 3 chars']); exit; }
        $row = $db->prepare("SELECT password FROM admins WHERE id=?");
        $row->execute([$uid]);
        if (!password_verify($pwd, $row->fetchColumn())) { echo json_encode(['error' => 'Wrong password']); exit; }
        // check unique
        $chk = $db->prepare("SELECT COUNT(*) FROM admins WHERE username=? AND id!=?");
        $chk->execute([$newU, $uid]);
        if ($chk->fetchColumn() > 0) { echo json_encode(['error' => 'Username taken']); exit; }
        $db->prepare("UPDATE admins SET username=? WHERE id=?")->execute([$newU, $uid]);
        $_SESSION['admin_username'] = $newU;
        echo json_encode(['ok' => true]);
        break;

    // ── Get settings ──
    case 'get_settings':
        $rows = $db->query("SELECT key_name, value FROM settings")->fetchAll();
        $out = [];
        foreach ($rows as $r) $out[$r['key_name']] = $r['value'];
        echo json_encode($out);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
}
