<?php
/**
 * Runtime smoke test — renders every public/admin/api entry point in a
 * SEPARATE php process (like real HTTP requests), reporting fatals,
 * blank pages, and DB-gated results.
 *
 * Usage:  php tests/render_pages.php
 */
$root     = dirname(__DIR__);
$public   = $root . '/public';
$phpBin   = PHP_BINARY;

$pages = [
    'index.php', 'gallery.php', 'about.php', 'contact.php', 'how-it-works.php',
    'login.php', 'register.php', 'ticket.php', 'commission.php',
    'commissions.php', 'add-testimonial.php', 'dashboard.php',
    'api/artwork.php', 'api/artworks.php', 'api/like_artwork.php',
    'api/notifications.php',
    'admin/index.php', 'admin/login.php', 'admin/users/index.php',
    'admin/commissions/index.php', 'admin/commissions/get_commission.php',
    'admin/referrals/index.php', 'admin/testimonials/index.php',
    'admin/analytics/index.php', 'admin/settings/index.php',
    'admin/gallery/index.php', 'admin/gallery/add-artwork.php',
];

$probe = <<<'EOT'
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
fwrite(STDOUT, "LEN:" . strlen($out) . "\n" . substr($out, 0, 120));
EOT;

$probeFile = __DIR__ . '/_render_probe.php';
file_put_contents($probeFile, $probe);

$htdocs   = dirname($root);
$fail     = 0;
$downSeen = false;

foreach ($pages as $p) {
    $cmd = '"' . $phpBin . '" ' . escapeshellarg($probeFile) . ' '
         . escapeshellarg($htdocs) . ' '
         . escapeshellarg($public) . ' '
         . escapeshellarg($public . '/' . $p) . ' 2>&1';
    exec($cmd, $lines, $code);
    $txt = implode("\n", $lines); $lines = [];

    $len    = (preg_match('/LEN:(\d+)/', $txt, $m)) ? (int)$m[1] : -1;
    $thrown = stripos($txt, 'THROWN:')  !== false;
    $fatal  = stripos($txt, 'Fatal error') !== false || stripos($txt, 'SHUTDOWN-FATAL') !== false;
    $warn   = (bool)preg_match('/Warning:|Deprecated:|Notice:/i', $txt);
    $dbDown = stripos($txt, 'temporarily unavailable') !== false || stripos($txt, 'Connection failed') !== false;
    $out    = substr($txt, strpos($txt, "\nLEN:") === false ? 0 : strpos($txt, "\nLEN:"));

    $status = 'OK';
    if ($fatal || $thrown)      $status = 'FATAL — FIX';
    elseif ($dbDown)            { $status = 'DB-GATED'; $downSeen = true; }
    elseif ($len === 0)         $status = 'BLANK — FIX';
    elseif ($len < 0)           $status = 'NO OUTPUT PARSED';
    elseif ($warn)              $status = 'OK (warnings)';

    if ($status !== 'OK' && $status !== 'DB-GATED' && $status !== 'OK (warnings)') $fail++;
    printf("%-34s len=%-6s %s\n", $p, $len, $status);
    if ($fatal || $thrown) {
        foreach (explode("\n", $txt) as $l) {
            if (stripos($l,'fatal')!==false || stripos($l,'thrown')!==false) { echo "    $l\n"; }
        }
    }
}

@unlink($probeFile);
echo $downSeen ? "\n(MySQL was down — rerun after starting it for query-level checks.)\n" : '';
echo $fail === 0 ? "RENDER TESTS PASSED\n" : "$fail PAGE(S) FAILED\n";
exit($fail === 0 ? 0 : 1);
