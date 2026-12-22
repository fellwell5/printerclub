<?php
// Prints every Bon that is due. Run it every minute:
// * * * * * /usr/bin/php /path/to/printerclub/bin/print-due.php
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}
require dirname(__DIR__)."/vendor/autoload.php";

// A slow run must not overlap with the next one
$lock = fopen(sys_get_temp_dir()."/printerclub-".md5(__DIR__).".lock", "c");
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit;
}
foreach (array_merge(Bon\Printer::runDue(time()), DirectPrinter::cleanUp(time())) as $line) {
    echo date("Y-m-d H:i:s")." ".$line."\n";
}
