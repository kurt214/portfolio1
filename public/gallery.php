<?php
require_once '../includes/config.php';

// Normalize DB-stored artwork URLs so images render on any host layout
function normalize_art_url($url) {
    if (!$url) return '';
    $url = str_replace('\\', '/', $url);
    if (strpos($url, BASE_URL . '/assets/') === 0) return $url;
    return preg_replace('#^(/porfolio1)?/?(assets/.*)$#', BASE_URL . '/$2', $url);
}

$search   = isset($_GET['search'])   ? sanitize($_GET['search'])   : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : 'all';
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12;
$offset   = ($page - 1) * $per_page;

// Valid categories
$valid_categories = ['commissions', 'personal'];

// Build WHERE
$where  = "WHERE published = 1";
$params = [];

if (in_array($category, $valid_categories)) {
    $where   .= " AND category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $where   .= " AND title LIKE ?";
    $params[] = "%$search%";
}

// Count
$cnt_stmt = $pdo->prepare("SELECT COUNT(*) as c FROM portfolios $where");
$cnt_stmt->execute($params);
$total_count = (int)$cnt_stmt->fetch()['c'];
$total_pages = max(1, ceil($total_count / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

// Fetch — latest first
$art_stmt = $pdo->prepare(
    "SELECT * FROM portfolios $where ORDER BY created_at DESC LIMIT " . (int)$per_page . " OFFSET " . (int)$offset
);
$art_stmt->execute($params);
$artworks = $art_stmt->fetchAll();

// Per-category counts for tabs
$counts = ['all' => 0, 'commissions' => 0, 'personal' => 0];
try {
    $c_all = $pdo->query("SELECT COUNT(*) FROM portfolios WHERE published=1")->fetchColumn();
    $counts['all'] = (int)$c_all;
    foreach (['commissions','personal'] as $cat) {
        $cs = $pdo->prepare("SELECT COUNT(*) FROM portfolios WHERE published=1 AND category=?");
        $cs->execute([$cat]);
        $counts[$cat] = (int)$cs->fetchColumn();
    }
} catch (PDOException $e) {}

// Liked artwork IDs for current user
$liked_ids = [];
if (isLoggedIn()) {
    try {
        // Auto-create table if missing
        $pdo->exec("CREATE TABLE IF NOT EXISTS artwork_likes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            artwork_id INT NOT NULL,
            user_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_like (artwork_id, user_id),
            FOREIGN KEY (artwork_id) REFERENCES portfolios(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id)   REFERENCES users(id)      ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $l = $pdo->prepare("SELECT artwork_id FROM artwork_likes WHERE user_id = ?");
        $l->execute([$_SESSION['user_id']]);
        $liked_ids = array_column($l->fetchAll(), 'artwork_id');
    } catch (PDOException $e) { $liked_ids = []; }
}

// Helper for pagination link
function pageLink($p, $cat, $q) {
    $qs = '?page=' . $p;
    if ($cat !== 'all') $qs .= '&category=' . urlencode($cat);
    if ($q !== '')       $qs .= '&search='   . urlencode($q);
    return $qs;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>Gallery — JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:#0a0a0a; }

        /* Category tabs */
        .cat-tab { padding:8px 22px; border-radius:9999px; font-size:.875rem; font-weight:500; cursor:pointer; border:1px solid transparent; transition:all .2s; text-decoration:none; color:#9ca3af; background:rgba(255,255,255,.04); }
        .cat-tab:hover { color:#fff; background:rgba(255,255,255,.08); }
        .cat-tab.active { background:linear-gradient(135deg,#00d4aa,#006b5e); color:#fff; border-color:transparent; }

        /* Cards */
        .gallery-card { transition:transform .3s ease, box-shadow .3s ease; }
        .gallery-card:hover { transform:translateY(-6px); box-shadow:0 16px 40px rgba(0,212,170,.08); }
        .gallery-card:hover .card-overlay { opacity:1; }
        .card-overlay { opacity:0; transition:opacity .25s ease; }

        /* Like button */
        .like-btn { transition:transform .15s; display:flex; align-items:center; gap:5px; font-size:.8rem; font-weight:600; padding:4px 10px; border-radius:9999px; border:1px solid rgba(255,255,255,.08); background:rgba(255,255,255,.04); color:#6b7280; cursor:pointer; }
        .like-btn:hover { border-color:rgba(255,71,87,.4); color:#ff4757; transform:scale(1.06); }
        .like-btn.liked { background:rgba(255,71,87,.1); border-color:rgba(255,71,87,.35); color:#ff4757; }
        .like-btn svg { width:14px; height:14px; flex-shrink:0; }

        /* Lightbox */
        #lightbox { display:none; position:fixed; inset:0; background:rgba(0,0,0,.96); backdrop-filter:blur(14px); z-index:3000; align-items:center; justify-content:center; padding:20px; }
        #lightbox.open { display:flex; }
        #lb-img { max-width:min(90vw,900px); max-height:80vh; object-fit:contain; border-radius:12px; box-shadow:0 0 80px rgba(0,212,170,.12); display:block; }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<section class="pt-28 pb-10 bg-[#0a0a0a] border-b border-[#00d4aa]/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-4xl sm:text-5xl font-bold text-white mb-1">Art Gallery</h1>
        <p class="text-gray-400">Explore my digital artworks</p>
    </div>
</section>

<section class="py-10 bg-[#0a0a0a]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Controls row: category tabs left, search right -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">

            <!-- Category tabs -->
            <div class="flex gap-2 flex-wrap">
                <?php
                $tabs = [
                    'all'         => 'All',
                    'commissions' => 'Commissions',
                    'personal'    => 'Personal Arts',
                ];
                foreach ($tabs as $slug => $label):
                    $href = '?category=' . $slug . (!empty($search) ? '&search='.urlencode($search) : '');
                    $active = ($category === $slug) || ($slug === 'all' && !in_array($category, $valid_categories));
                ?>
                <a href="<?php echo $href; ?>"
                   class="cat-tab <?php echo $active ? 'active' : ''; ?>">
                    <?php echo $label; ?>
                    <span class="ml-1 opacity-60 text-xs">(<?php echo $counts[$slug]; ?>)</span>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- Search -->
            <form method="GET" action="" class="flex gap-2">
                <?php if ($category !== 'all'): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                <?php endif; ?>
                <div class="relative">
                    <input type="text" name="search" placeholder="Search by title..."
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="pl-9 pr-4 py-2.5 bg-white/5 border border-[#00d4aa]/15 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition text-sm w-56">
                    <svg class="absolute left-3 top-2.5 w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <button type="submit" class="px-4 py-2.5 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-xl text-sm font-semibold hover:shadow-lg transition">
                    Go
                </button>
                <?php if (!empty($search)): ?>
                    <a href="?category=<?php echo htmlspecialchars($category); ?>"
                       class="px-3 py-2.5 bg-white/5 text-gray-400 rounded-xl text-sm hover:bg-white/10 transition">✕</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Grid -->
        <?php if (count($artworks) > 0): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            <?php foreach ($artworks as $art):
                $is_liked = in_array((int)$art['id'], $liked_ids);
            ?>
            <div class="gallery-card group bg-[#111111] rounded-2xl overflow-hidden border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition-all">

                <!-- Image — click to enlarge -->
                <div class="relative aspect-square overflow-hidden cursor-zoom-in bg-[#1a1a1a]"
                     onclick="openLightbox(<?php echo (int)$art['id']; ?>, '<?php echo htmlspecialchars(normalize_art_url($art['image_url'])); ?>', '<?php echo addslashes(htmlspecialchars($art['title'])); ?>')">
                    <?php if ($art['image_url']): ?>
                        <img src="<?php echo htmlspecialchars(normalize_art_url($art['image_url'])); ?>"
                             alt="<?php echo htmlspecialchars($art['title']); ?>"
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                             loading="lazy">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-5xl text-gray-700">🖼</div>
                    <?php endif; ?>

                    <!-- Hover overlay -->
                    <div class="card-overlay absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent flex items-end justify-start p-3">
                        <span class="text-white text-xs font-medium bg-black/40 px-3 py-1 rounded-full backdrop-blur-sm">🔍 Zoom</span>
                    </div>

                    <!-- Category badge -->
                    <?php if (!empty($art['category']) && $art['category'] !== 'art'): ?>
                    <div class="absolute top-2 left-2">
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full"
                              style="background:rgba(0,0,0,.5); color:<?php echo $art['category']==='commissions' ? '#00d4aa' : '#a78bfa'; ?>; backdrop-filter:blur(4px);">
                            <?php echo $art['category'] === 'commissions' ? 'Commission' : 'Personal'; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Info row -->
                <div class="flex items-center justify-between px-4 py-3 gap-2">
                    <p class="text-white font-medium text-sm truncate flex-1"><?php echo htmlspecialchars($art['title']); ?></p>

                    <!-- Like button -->
                    <button class="like-btn <?php echo $is_liked ? 'liked' : ''; ?>"
                            onclick="toggleLike(this, <?php echo (int)$art['id']; ?>)"
                            data-id="<?php echo (int)$art['id']; ?>">
                        <svg fill="<?php echo $is_liked ? 'currentColor' : 'none'; ?>"
                             stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                        <span class="like-count"><?php echo (int)$art['likes']; ?></span>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="flex justify-center gap-2 mt-10 flex-wrap">
            <?php if ($page > 1): ?>
                <a href="<?php echo pageLink($page-1, $category, $search); ?>"
                   class="px-4 py-2 bg-white/5 text-gray-300 rounded-lg hover:bg-white/10 transition text-sm">← Prev</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="<?php echo pageLink($i, $category, $search); ?>"
                   class="px-4 py-2 rounded-lg text-sm transition <?php echo $i===$page ? 'bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white' : 'bg-white/5 text-gray-300 hover:bg-white/10'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
                <a href="<?php echo pageLink($page+1, $category, $search); ?>"
                   class="px-4 py-2 bg-white/5 text-gray-300 rounded-lg hover:bg-white/10 transition text-sm">Next →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="text-center py-24">
            <p class="text-6xl mb-4">🎨</p>
            <p class="text-white text-xl font-semibold">
                <?php echo !empty($search) ? 'No results for "' . htmlspecialchars($search) . '"' : 'No artworks in this category yet'; ?>
            </p>
            <a href="gallery.php" class="inline-block mt-4 text-[#00d4aa] hover:text-white transition text-sm">← View all</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ── Lightbox ──────────────────────────────────────────────────────────── -->
<div id="lightbox" onclick="closeLightbox()">
    <div class="relative flex flex-col items-center" onclick="event.stopPropagation()">
        <button onclick="closeLightbox()"
                class="absolute -top-10 right-0 text-gray-300 hover:text-white text-3xl leading-none">✕</button>
        <img id="lb-img" src="" alt="">
        <div class="flex items-center justify-between w-full mt-4 px-1">
            <p id="lb-title" class="text-white font-semibold text-lg"></p>
            <!-- Like inside lightbox -->
            <button id="lb-like-btn" class="like-btn"
                    onclick="toggleLike(this, window._lbId)">
                <svg id="lb-like-svg" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
                <span id="lb-like-count">0</span>
            </button>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
const IS_LOGGED_IN = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;

// ── Lightbox ─────────────────────────────────────────────────────────────
window._lbId = 0;

function openLightbox(id, src, title) {
    window._lbId = id;
    document.getElementById('lb-img').src = src;
    document.getElementById('lb-title').textContent = title;

    // Sync lightbox like state from the card button
    var cardBtn = document.querySelector('.like-btn[data-id="' + id + '"]');
    var lbBtn   = document.getElementById('lb-like-btn');
    var lbSvg   = document.getElementById('lb-like-svg');
    var lbCount = document.getElementById('lb-like-count');

    if (cardBtn) {
        var isLiked = cardBtn.classList.contains('liked');
        lbCount.textContent = cardBtn.querySelector('.like-count').textContent;
        lbBtn.dataset.id = id;
        if (isLiked) {
            lbBtn.classList.add('liked');
            lbSvg.setAttribute('fill','currentColor');
        } else {
            lbBtn.classList.remove('liked');
            lbSvg.setAttribute('fill','none');
        }
    }

    document.getElementById('lightbox').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    document.getElementById('lightbox').classList.remove('open');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });

// ── Like toggle ───────────────────────────────────────────────────────────
function toggleLike(btn, id) {
    if (!IS_LOGGED_IN) { window.location.href = 'login.php'; return; }
    if (!id) id = btn.dataset.id;

    // Optimistic UI
    var isNowLiked = !btn.classList.contains('liked');
    var svg        = btn.querySelector('svg');
    var countEl    = btn.querySelector('.like-count') || btn.querySelector('#lb-like-count');
    var current    = parseInt(countEl ? countEl.textContent : 0) || 0;

    if (isNowLiked) {
        btn.classList.add('liked');
        if (svg) svg.setAttribute('fill','currentColor');
    } else {
        btn.classList.remove('liked');
        if (svg) svg.setAttribute('fill','none');
    }
    if (countEl) countEl.textContent = isNowLiked ? current + 1 : Math.max(0, current - 1);

    // Sync card ↔ lightbox
    syncLikeButtons(id, isNowLiked, isNowLiked ? current+1 : Math.max(0,current-1));

    fetch('api/like_artwork.php', {
        method:  'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body:    'artwork_id=' + encodeURIComponent(id)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            syncLikeButtons(id, data.liked, data.likes);
        } else {
            // Revert on error
            syncLikeButtons(id, !isNowLiked, current);
        }
    })
    .catch(() => { syncLikeButtons(id, !isNowLiked, current); });
}

function syncLikeButtons(id, liked, count) {
    // Sync the card button
    var cardBtn = document.querySelector('.like-btn[data-id="' + id + '"]');
    if (cardBtn) {
        liked ? cardBtn.classList.add('liked') : cardBtn.classList.remove('liked');
        var svg = cardBtn.querySelector('svg');
        if (svg) svg.setAttribute('fill', liked ? 'currentColor' : 'none');
        var c = cardBtn.querySelector('.like-count');
        if (c) c.textContent = count;
    }
    // Sync lightbox button if open for same artwork
    if (window._lbId == id) {
        var lbBtn = document.getElementById('lb-like-btn');
        if (lbBtn) {
            liked ? lbBtn.classList.add('liked') : lbBtn.classList.remove('liked');
            var lbSvg = document.getElementById('lb-like-svg');
            if (lbSvg) lbSvg.setAttribute('fill', liked ? 'currentColor' : 'none');
            var lbC = document.getElementById('lb-like-count');
            if (lbC) lbC.textContent = count;
        }
    }
}
</script>
</body>
</html>
