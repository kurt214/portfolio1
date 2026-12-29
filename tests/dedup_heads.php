<?php
/**
 * Cleans up duplicate <script>const BASE_URL</script> and
 * duplicate <link rel="stylesheet" href="...style.css"> tags
 * from every public PHP page, leaving exactly one of each.
 */
$root  = dirname(__DIR__) . '/public';
$files = glob($root . '/*.php');

foreach ($files as $path) {
    $rel     = basename($path);
    $content = file_get_contents($path);
    $orig    = $content;

    // 1. Collapse multiple consecutive BASE_URL script tags to one
    $content = preg_replace(
        '/(?:<script>const BASE_URL[^<]*<\/script>\s*){2,}/',
        '<script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>' . "\n",
        $content
    );

    // 2. Collapse multiple style.css link tags to one
    $content = preg_replace(
        '/(?:<link[^>]*style\.css[^>]*>\s*){2,}/',
        '<link rel="stylesheet" href="../assets/css/style.css">' . "\n",
        $content
    );

    if ($content !== $orig) {
        file_put_contents($path, $content);
        echo "CLEANED: $rel\n";
    } else {
        echo "OK:      $rel\n";
    }
}
echo "Done.\n";
