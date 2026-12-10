<?php
require __DIR__ . '/../../vendor/autoload.php';
$db = db();
$db->exec("DROP TABLE IF EXISTS nj_meta");
ensure_schema($db);
assert($db->query("SELECT v FROM nj_meta WHERE k='schema'")->fetchColumn() === md5(file_get_contents(__DIR__ . '/../../schema.sql')));
ensure_schema($db);   // second run is a no-op
$db->exec("UPDATE nj_meta SET v='old' WHERE k='schema'");
ensure_schema($db);   // changed hash -> re-applies and records new hash
assert($db->query("SELECT v FROM nj_meta WHERE k='schema'")->fetchColumn() !== 'old');
assert((int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='default_mantra_name'")->fetchColumn() === 1);
echo "test_schema OK\n";
