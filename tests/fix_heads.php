<?php
/**
 * Fixes all public page <head> sections:
 * 1. Removes duplicate <script>const BASE_URL</script>
 * 2. Ensures style.css is loaded (with correct ../assets/ relative path)
 * 3. Fixes broken relative asset paths (assets/css → ../assets/css)
 *
 * Run: php tests/fix_heads.php
 */

$root  = dirname(__DIR__);
$pages = glob($root . '/public/*.php');

$styleTag  = '    <link rel="stylesheet" href="../assets/css/style.css">';
$baseUrlTag = '    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>';

foreach ($pages as $path) {
    $rel     = str_replace($root . '/', '', $path);
    $content = file_get_contents($path);
    $changed = false;

    // 1. Remove duplicate BASE_URL script tags (keep only one)
    $pattern = '/(<script>const BASE_URL[^<]+<\/script>\s*){2,}/s';
    $new     = preg_replace($pattern, $baseUrlTag . "\n", $content);
    if ($new !== $content) { $content = $new; $changed = true; echo "DEDUP BASE_URL: $rel\n"; }

    // 2. Fix broken relative style paths: href="assets/css/style.css" → ../assets/css/style.css
    $new = str_replace('href="assets/css/style.css"', 'href="../assets/css/style.css"', $content);
    if ($new !== $content) { $content = $new; $changed = true; echo "FIX STYLE PATH: $rel\n"; }

    // 3. Add style.css if missing
    if (strpos($content, 'style.css') === false && strpos($content, 'include') !== false
        && strpos($content, 'header.php') !== false) {
        // Insert after last google fonts link or after tailwind
        $insert_after = '</head>';
        $new = str_replace(
            $insert_after,
            $styleTag . "\n    " . $baseUrlTag . "\n" . $insert_after,
            $content, $count
        );
        // Actually insert before </head>
        $new = preg_replace(
            '/(<\/head>)/',
            $styleTag . "\n" . $baseUrlTag . "\n$1",
            $content, 1, $count
        );
        if ($count && strpos($new, 'style.css') !== false) {
            // But avoid duplicating BASE_URL if it was already there
            $new = preg_replace('/(<script>const BASE_URL[^<]+<\/script>\s*){2,}/s',
                                 $baseUrlTag . "\n", $new);
            $content = $new; $changed = true;
            echo "ADD STYLE+BASE: $rel\n";
        }
    }

    if ($changed) file_put_contents($path, $content);
}

echo "Done.\n";
