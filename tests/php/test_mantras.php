<?php
require __DIR__ . '/../../vendor/autoload.php';
$db = db();
$db->exec(file_get_contents(__DIR__ . '/../../schema.sql'));
$db->exec("DELETE FROM users WHERE username IN ('mia','max')");
foreach (['mia','max'] as $n) $db->exec("INSERT INTO users (username,password_hash,session_token) VALUES ('$n','x','t')");
$a = (int)$db->query("SELECT id FROM users WHERE username='mia'")->fetchColumn();
$b = (int)$db->query("SELECT id FROM users WHERE username='max'")->fetchColumn();

// ownership
$m = add_mantra($db,$a,'  Ram  ');
assert($m['ok'] && $m['name'] === 'Ram');
$mid = $m['id'];
assert(!add_mantra($db,$a,'   ')['ok'] && !add_mantra($db,$a,str_repeat('x',101))['ok']);
assert(mantra_allowed($db,$a,$mid) && mantra_allowed($db,$a,1));
assert(!mantra_allowed($db,$b,$mid) && mantra_allowed($db,$b,1) && !mantra_allowed($db,$b,99999));
assert(count(list_mantras($db,$b)) === 1 && count(list_mantras($db,$a)) === 2);
assert(!delete_mantra($db,$b,$mid) && !delete_mantra($db,$a,1));
assert(!rename_mantra($db,$b,$mid,"x")["ok"] && !rename_mantra($db,$a,$mid,"  ")["ok"]);
assert(rename_mantra($db,$a,$mid,"Ram")["ok"]);
assert(rename_mantra($db,$a,1,"Radhe")["ok"] && list_mantras($db,$a)[0]['name'] === 'Radhe' && list_mantras($db,$b)[0]['name'] === 'Default');

// streak
$d = fn($n) => date('Y-m-d', strtotime("-$n day"));
assert(streak($db,$a,$mid) === 0);
push_days($db,$a,[$d(0)=>5,$d(1)=>5,$d(2)=>5,$d(4)=>5],$mid);
assert(streak($db,$a,$mid) === 3);                    // gap at day 3 stops it
reset_day($db,$a,$d(0),$mid);
assert(streak($db,$a,$mid) === 2);                    // today empty -> counts from yesterday
assert(pull_state($db,$a,60,$mid)['streak'] === 2);
assert(streak($db,$a,1) === 0);                       // per-mantra

// heatmap
push_days($db,$a,['2020-03-01'=>7,'2020-12-31'=>9,'2021-01-01'=>1],$mid);
assert(heatmap($db,$a,$mid,2020) === ['2020-03-01'=>7,'2020-12-31'=>9]);
assert(heatmap($db,$b,$mid,2020) === []);

// delete removes counts
assert(delete_mantra($db,$a,$mid));
assert((int)$db->query("SELECT COUNT(*) FROM daily_counts WHERE mantra_id=$mid")->fetchColumn() === 0);
echo "test_mantras OK\n";
