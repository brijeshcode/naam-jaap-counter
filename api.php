<?php
require_once __DIR__ . '/vendor/autoload.php';

if (!headers_sent()) header('Content-Type: application/json');

$db = db();
ensure_schema($db);
$action = $_GET['action'] ?? '';
$b = req_body();

// Requested mantra (default 1); responds 403 and returns null unless it is the user's or the default.
if (!function_exists("pick_mantra")) { function pick_mantra(PDO $db, int $uid, array $b): ?int {
    $m = (int)($b['mantra'] ?? $_GET['mantra'] ?? 1);
    if (!mantra_allowed($db, $uid, $m)) { http_response_code(403); out(['error' => 'forbidden_mantra']); return null; }
    return $m;
} }

switch ($action) {
    case 'register':
    case 'login':
        // Throttle auth attempts per client IP to blunt brute-force / signup abuse.
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        if (!rate_check($db, $ip)) { http_response_code(429); out(['error' => 'rate_limited']); break; }
        if ($action === 'register') {
            out(register_user($db, (string)($b['username'] ?? ''), (string)($b['password'] ?? '')));
        } else {
            out(login_user($db, (string)($b['username'] ?? ''), (string)($b['password'] ?? ''), !empty($b['force'])));
        }
        break;
    case 'logout':
        logout_user($db, (string)($b['token'] ?? ''));
        out(['ok' => true]);
        break;
    case 'push':
        $uid = require_user($db, $b);
        if ($uid === null || ($m = pick_mantra($db, $uid, $b)) === null) break;
        $total = push_days($db, $uid, is_array($b['days'] ?? null) ? $b['days'] : [], $m);
        out(['ok' => true, 'total' => $total, 'today' => today_count($db, $uid, $m)]);
        break;
    case 'reset_day':
        $uid = require_user($db, $b);
        if ($uid === null || ($m = pick_mantra($db, $uid, $b)) === null) break;
        $total = reset_day($db, $uid, (string)($b['day'] ?? date('Y-m-d')), $m);
        out(['ok' => true, 'total' => $total, 'today' => today_count($db, $uid, $m)]);
        break;
    case 'pull':
        $uid = require_user($db, $b);
        if ($uid === null || ($m = pick_mantra($db, $uid, $b)) === null) break;
        out(pull_state($db, $uid, 60, $m));
        break;
    case 'chart':
        $uid = require_user($db, $b);
        if ($uid === null || ($m = pick_mantra($db, $uid, $b)) === null) break;
        out(chart_data($db, $uid, (string)($_GET['type'] ?? 'weekly'), (int)($_GET['cursor'] ?? 0), $m));
        break;
    case 'heatmap':
        $uid = require_user($db, $b);
        if ($uid === null || ($m = pick_mantra($db, $uid, $b)) === null) break;
        out(heatmap($db, $uid, $m, (int)($b['year'] ?? $_GET['year'] ?? date('Y'))));
        break;
    case 'mantras':
        $uid = require_user($db, $b);
        if ($uid === null) break;
        out(['mantras' => list_mantras($db, $uid)]);
        break;
    case 'add_mantra':
        $uid = require_user($db, $b);
        if ($uid === null) break;
        $r = add_mantra($db, $uid, (string)($b['name'] ?? ''));
        if (!$r['ok']) http_response_code(400);
        out($r);
        break;
    case 'rename_mantra':
        $uid = require_user($db, $b);
        if ($uid === null) break;
        $r = rename_mantra($db, $uid, (int)($b['mantra'] ?? 0), (string)($b['name'] ?? ''));
        if (!$r['ok']) http_response_code(400);
        out($r);
        break;
    case 'delete_mantra':
        $uid = require_user($db, $b);
        if ($uid === null) break;
        $ok = delete_mantra($db, $uid, (int)($b['mantra'] ?? 0));
        if (!$ok) http_response_code(403);
        out(['ok' => $ok]);
        break;
    default:
        http_response_code(400);
        out(['error' => 'unknown_action']);
}
