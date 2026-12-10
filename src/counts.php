<?php
require_once __DIR__ . '/db.php';

function user_total(PDO $db, int $uid, int $mantra = 1): int {
    $s = $db->prepare('SELECT COALESCE(SUM(count),0) FROM daily_counts WHERE user_id=? AND mantra_id=?');
    $s->execute([$uid, $mantra]);
    return (int)$s->fetchColumn();
}
function today_count(PDO $db, int $uid, int $mantra = 1): int {
    $s = $db->prepare('SELECT count FROM daily_counts WHERE user_id=? AND mantra_id=? AND day=CURDATE()');
    $s->execute([$uid, $mantra]);
    $c = $s->fetchColumn();
    return $c === false ? 0 : (int)$c;
}
function push_days(PDO $db, int $uid, array $days, int $mantra = 1): int {
    $sql = 'INSERT INTO daily_counts (user_id,mantra_id,day,count) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE count = GREATEST(count, VALUES(count))';
    $stmt = $db->prepare($sql);
    foreach ($days as $day => $count) {
        $count = (int)$count;
        if ($count <= 0) continue;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$day)) continue;
        $stmt->execute([$uid, $mantra, $day, $count]);
    }
    return user_total($db, $uid, $mantra);
}
function reset_day(PDO $db, int $uid, string $day, int $mantra = 1): int {
    $db->prepare('DELETE FROM daily_counts WHERE user_id=? AND mantra_id=? AND day=?')
       ->execute([$uid, $mantra, $day]);
    return user_total($db, $uid, $mantra);
}
function pull_state(PDO $db, int $uid, int $recent = 60, int $mantra = 1): array {
    $s = $db->prepare('SELECT day, count FROM daily_counts
                       WHERE user_id=? AND mantra_id=? AND day >= (CURDATE() - INTERVAL ? DAY)
                       ORDER BY day');
    $s->execute([$uid, $mantra, $recent]);
    $days = [];
    foreach ($s as $r) $days[$r['day']] = (int)$r['count'];
    return ['total' => user_total($db,$uid,$mantra), 'today' => today_count($db,$uid,$mantra), 'days' => $days,
            'streak' => streak($db,$uid,$mantra)];
}
function mantra_allowed(PDO $db, int $uid, int $mantra): bool {
    if ($mantra === 1) return true;
    $s = $db->prepare('SELECT 1 FROM mantras WHERE id=? AND user_id=?');
    $s->execute([$mantra, $uid]);
    return (bool)$s->fetchColumn();
}
function list_mantras(PDO $db, int $uid): array {
    // The shared default (id 1) shows the user's own name for it when set.
    $s = $db->prepare('SELECT m.id, IF(m.id=1, COALESCE(u.default_mantra_name, m.name), m.name) AS name
                       FROM mantras m JOIN users u ON u.id=? WHERE m.id=1 OR m.user_id=u.id ORDER BY m.id');
    $s->execute([$uid]);
    return array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name']], $s->fetchAll());
}
function add_mantra(PDO $db, int $uid, string $name): array {
    $name = trim($name);
    $len = mb_strlen($name);
    if ($len < 1 || $len > 100) return ['ok' => false, 'error' => 'invalid'];
    $db->prepare('INSERT INTO mantras (name,user_id) VALUES (?,?)')->execute([$name, $uid]);
    return ['ok' => true, 'id' => (int)$db->lastInsertId(), 'name' => $name];
}
function rename_mantra(PDO $db, int $uid, int $mantra, string $name): array {
    $name = trim($name);
    $len = mb_strlen($name);
    if ($len < 1 || $len > 100 || !mantra_allowed($db, $uid, $mantra)) return ['ok' => false, 'error' => 'invalid'];
    if ($mantra === 1) $db->prepare('UPDATE users SET default_mantra_name=? WHERE id=?')->execute([$name, $uid]);
    else $db->prepare('UPDATE mantras SET name=? WHERE id=? AND user_id=?')->execute([$name, $mantra, $uid]);
    return ['ok' => true, 'id' => $mantra, 'name' => $name];
}
function delete_mantra(PDO $db, int $uid, int $mantra): bool {
    if ($mantra === 1 || !mantra_allowed($db, $uid, $mantra)) return false;
    $db->prepare('DELETE FROM daily_counts WHERE mantra_id=?')->execute([$mantra]);
    $db->prepare('DELETE FROM mantras WHERE id=? AND user_id=?')->execute([$mantra, $uid]);
    return true;
}
// Consecutive days with count>0 ending today (or yesterday if today is empty).
function streak(PDO $db, int $uid, int $mantra = 1, ?string $today = null): int {
    $today = $today ?? date('Y-m-d');
    $s = $db->prepare('SELECT day FROM daily_counts WHERE user_id=? AND mantra_id=? AND count>0 AND day<=? ORDER BY day DESC');
    $s->execute([$uid, $mantra, $today]);
    $have = array_flip($s->fetchAll(PDO::FETCH_COLUMN));
    $d = isset($have[$today]) ? $today : date('Y-m-d', strtotime("$today -1 day"));
    $n = 0;
    while (isset($have[$d])) { $n++; $d = date('Y-m-d', strtotime("$d -1 day")); }
    return $n;
}
function heatmap(PDO $db, int $uid, int $mantra, int $year): array {
    $s = $db->prepare('SELECT day, count FROM daily_counts WHERE user_id=? AND mantra_id=? AND day BETWEEN ? AND ? AND count>0 ORDER BY day');
    $s->execute([$uid, $mantra, sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year)]);
    $out = [];
    foreach ($s as $r) $out[$r['day']] = (int)$r['count'];
    return $out;
}
