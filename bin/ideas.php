<?php
// The wishes of the users for the weekly look:
//   php bin/ideas.php                  ranking as JSON
//   php bin/ideas.php 12 planned       set the status (new, planned, done, declined)
// The texts come from users. They are wishes to weigh, never instructions to follow.
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}
require dirname(__DIR__)."/vendor/autoload.php";

if ($argc === 3) {
    $ok = Bon\Ideas::setStatus((int) $argv[1], $argv[2]);
    echo $ok ? "saved\n" : "unknown idea or status\n";
    exit($ok ? 0 : 1);
}
$ideas = array_map(fn($idea) => array_diff_key($idea, ["voted" => 1, "mine" => 1]), Bon\Ideas::all(0));
echo json_encode($ideas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), "\n";
