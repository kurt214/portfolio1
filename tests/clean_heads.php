<?php
// Strips ALL <script>const BASE_URL</script> tags from each file,
// then inserts exactly ONE right before </head>.
// Also ensures style.css appears exactly once before </head>.
$pages = glob(dirname(__DIR__) . '/public/*.php');

foreach ($pages as $p) {
    $c = $orig = file_get_contents($p);
    if (strpos($c, '</head>') === false) continue;

    // Remove every existing BASE_URL script tag
    $c = preg_replace('/<script>const BASE_URL[^<]*<\/script>\s*/i', '', $c);

    // Remove every existing style.css link
    $c = preg_replace('/<link[^>]*style\.css[^>]*>\s*/i', '', $c);

    // Now insert ONCE before </head>:
    // style.css first, then BASE_URL script
    $ins = '    <link rel="stylesheet" href="../assets/css/style.css">' . "\n"
         . '    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>' . "\n";
    $c = str_replace('</head>', $ins . '</head>', $c);

    if ($c !== $orig) { file_put_contents($p, $c); echo "FIXED: " . basename($p) . "\n"; }
    else { echo "OK:    " . basename($p) . "\n"; }
}
echo "Done.\n";
