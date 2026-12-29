<?php
/**
 * One-time script: injects <script>const BASE_URL</script> into the <head>
 * of every public page that includes header.php but doesn't already have it.
 * Run: php tests/inject_base_url.php
 */
$inject = '    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>' . "\n";

$pages = [
    'public/ticket.php', 'public/index.php', 'public/dashboard.php',
    'public/gallery.php', 'public/commissions.php', 'public/commission.php',
    'public/contact.php', 'public/add-testimonial.php', 'public/about.php',
    'public/how-it-works.php',
];

$root = dirname(__DIR__);
foreach ($pages as $rel) {
    $path = $root . '/' . $rel;
    $content = file_get_contents($path);
    if (strpos($content, 'const BASE_URL') !== false) {
        echo "SKIP (already has BASE_URL): $rel\n";
        continue;
    }
    // Insert before </head>
    $new = str_replace('</head>', $inject . '</head>', $content, $count);
    if ($count === 0) {
        echo "WARN (no </head> found): $rel\n";
        continue;
    }
    file_put_contents($path, $new);
    echo "INJECTED: $rel\n";
}
echo "Done.\n";
