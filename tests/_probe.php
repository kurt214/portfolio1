<?php
error_reporting(E_ALL); ini_set('display_errors','1');
$_SERVER['DOCUMENT_ROOT'] = $argv[1];
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = [];
chdir($argv[2]);
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        fwrite(STDERR, "SHUTDOWN-FATAL: {$e['message']} in {$e['file']}:{$e['line']}\n");
    }
});
ob_start();
try { include $argv[3]; }
catch (Throwable $e) { echo "\nTHROWN: ", $e->getMessage(); }
$out = ob_get_clean();
fwrite(STDOUT, "LEN:" . strlen($out) . "\n" . substr($out, 0, 300));
