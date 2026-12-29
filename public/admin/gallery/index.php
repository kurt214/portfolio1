<?php
require_once '../../../includes/config.php';
require_once '../../../includes/admin_auth.php';

// ── Pick up flash messages from session (set after redirect) ──────────────────
$message = $_SESSION['flash_message'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

// ── Helper: redirect back with a flash message ────────────────────────────────
function redirectBack($msg = '', $err = '') {
    if ($msg) $_SESSION['flash_message'] = $msg;
    if ($err) $_SESSION['flash_error']   = $err;
    header('Location: index.php');
    exit;
}

// ── UPLOAD ───────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload') {
    $title    = trim(sanitize($_POST['title']    ?? ''));
    $category = trim(sanitize($_POST['category'] ?? ''));
    $allowed_cats = ['commissions', 'personal'];

    if (empty($title)) {
        redirectBack('', 'Title is required.');
    } elseif (!in_array($category, $allowed_cats)) {
        redirectBack('', 'Please select a valid category.');
    } elseif (empty($_FILES['image']['name'])) {
        redirectBack('', 'Please choose an image file.');
    } else {
        $file    = $_FILES['image'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];

        if (!in_array($ext, $allowed)) {
            redirectBack('', 'Only JPG, PNG, GIF and WEBP files are allowed.');
        } elseif ($file['size'] > 10 * 1024 * 1024) {
            redirectBack('', 'File must be under 10 MB.');
        } else {
            $filename  = uniqid('art_') . '.' . $ext;
            $uploadDir = realpath(__DIR__ . '/../../../assets/images/artworks') . DIRECTORY_SEPARATOR;
            $dest      = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                // Store a portable path: /assets/images/artworks/<file>
                // Renderers normalize it against BASE_URL at display time,
                // so uploads survive a host change (XAMPP → InfinityFree).
                $image_url = '/assets/images/artworks/' . $filename;
                $adm = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetch();
                $uid = $adm ? $adm['id'] : 1;
                $pdo->prepare("INSERT INTO portfolios
                    (user_id, title, description, category, image_url, thumbnail_url, featured, published, created_at)
                    VALUES (?, ?, '', ?, ?, ?, 0, 1, NOW())")
                    ->execute([$uid, $title, $category, $image_url, $image_url]);
                redirectBack('Artwork "' . htmlspecialchars($title) . '" uploaded!');
            } else {
                redirectBack('', 'Upload failed — check folder permissions on assets/images/artworks/');
            }
        }
    }
}

// ── EDIT ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id       = (int)($_POST['id'] ?? 0);
    $title    = trim(sanitize($_POST['title']    ?? ''));
    $category = trim(sanitize($_POST['category'] ?? ''));
    $allowed_cats = ['commissions', 'personal'];

    if (!$id || empty($title) || !in_array($category, $allowed_cats)) {
        redirectBack('', 'Invalid data — title and category are required.');
    } else {
        if (!empty($_FILES['image']['name'])) {
            $file    = $_FILES['image'];
            $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (in_array($ext, $allowed) && $file['size'] <= 10 * 1024 * 1024) {
                $filename  = uniqid('art_') . '.' . $ext;
                $uploadDir = realpath(__DIR__ . '/../../../assets/images/artworks') . DIRECTORY_SEPARATOR;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                    $image_url = '/assets/images/artworks/' . $filename;
                    $pdo->prepare("UPDATE portfolios SET title=?, category=?, image_url=?, thumbnail_url=? WHERE id=?")
                        ->execute([$title, $category, $image_url, $image_url, $id]);
                }
            }
        } else {
            $pdo->prepare("UPDATE portfolios SET title=?, category=? WHERE id=?")
                ->execute([$title, $category, $id]);
        }
        redirectBack('Artwork updated.');
    }
}

// ── FEATURE TOGGLE ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'feature') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        $pdo->prepare("UPDATE portfolios SET featured = NOT featured, updated_at = NOW() WHERE id = ?")
            ->execute([$id]);
        $row = $pdo->prepare("SELECT featured, title FROM portfolios WHERE id = ?");
        $row->execute([$id]);
        $toggled = $row->fetch();
        $msg = '"' . htmlspecialchars($toggled['title']) . '" is now ' .
               ($toggled['featured'] ? '❤ featured on the home page.' : 'removed from featured.');
        redirectBack($msg);
    }
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        $row = $pdo->prepare("SELECT image_url, title FROM portfolios WHERE id=?");
        $row->execute([$id]);
        $art = $row->fetch();
        if ($art && $art['image_url']) {
            // Resolve the stored portable path (/assets/...) against the project root
            $rel  = ltrim(str_replace(BASE_URL, '', $art['image_url']), '/');
            $path = realpath(__DIR__ . '/../../../' . $rel);
            if ($path && file_exists($path)) @unlink($path);
        }
        $pdo->prepare("DELETE FROM portfolios WHERE id=?")->execute([$id]);
        redirectBack('Artwork deleted.');
    }
}

// ── FETCH ─────────────────────────────────────────────────────────────────────
$artworks = $pdo->query("SELECT * FROM portfolios ORDER BY created_at DESC")->fetchAll();

// Normalize stored image URLs for display on this host layout
function normalize_art_url($url) {
    if (!$url) return '';
    $url = str_replace('\\', '/', $url);
    if (strpos($url, BASE_URL . '/assets/') === 0) return $url;
    return preg_replace('#^(/porfolio1)?/?(assets/.*)$#', BASE_URL . '/$2', $url);
}

// Category labels
$cat_labels = ['commissions' => 'Commission', 'personal' => 'Personal Art'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../../../assets/images/Icon.png">
    <title>Gallery — Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:#0a0a0a; }
        .admin-content  { margin-left:250px; padding:24px; min-height:100vh; }
        .admin-sidebar  { background:#111111; border-right:1px solid rgba(0,212,170,.1); min-height:100vh; width:250px; position:fixed; left:0; top:0; bottom:0; overflow-y:auto; z-index:100; }
        .sidebar-link   { display:flex; align-items:center; gap:12px; padding:12px 20px; color:#9ca3af; transition:all .3s; border-left:3px solid transparent; text-decoration:none; }
        .sidebar-link:hover  { background:rgba(0,212,170,.05); color:#00d4aa; }
        .sidebar-link.active { background:rgba(0,212,170,.1);  color:#00d4aa; border-left-color:#00d4aa; }

        /* Overlays */
        .overlay      { display:none; position:fixed; inset:0; background:rgba(0,0,0,.88); backdrop-filter:blur(10px); z-index:1000; align-items:center; justify-content:center; }
        .overlay.open { display:flex; }
        .overlay-card { background:#1a1a1a; border:1px solid rgba(0,212,170,.15); border-radius:18px; padding:32px; width:100%; max-width:480px; }

        /* Form elements */
        .field-label { display:block; color:#d1d5db; font-size:.8rem; font-weight:500; margin-bottom:6px; }
        .field-input, .field-select {
            width:100%; padding:10px 14px;
            background:rgba(255,255,255,.05);
            border:1px solid rgba(0,212,170,.15);
            border-radius:8px; color:#fff;
            font-size:.88rem; outline:none;
            font-family:'Inter',sans-serif;
            box-sizing:border-box;
            transition:border-color .2s;
        }
        .field-input:focus, .field-select:focus { border-color:#00d4aa; box-shadow:0 0 0 3px rgba(0,212,170,.1); }
        .field-select option { background:#1a1a1a; }
        input[type=file].field-input { padding:8px 12px; cursor:pointer; }

        /* Buttons */
        .btn-teal  { background:linear-gradient(135deg,#00d4aa,#006b5e); color:#fff; border:none; padding:10px 22px; border-radius:9px; font-weight:600; cursor:pointer; transition:.2s; font-family:'Inter',sans-serif; }
        .btn-teal:hover  { opacity:.88; transform:translateY(-1px); }
        .btn-ghost { background:rgba(255,255,255,.05); color:#9ca3af; border:none; padding:10px 18px; border-radius:9px; font-weight:500; cursor:pointer; transition:.2s; font-family:'Inter',sans-serif; }
        .btn-ghost:hover { background:rgba(255,255,255,.1); color:#fff; }
        .btn-edit  { background:rgba(0,212,170,.1); color:#00d4aa; border:none; padding:5px 14px; border-radius:6px; font-size:.75rem; font-weight:600; cursor:pointer; transition:.2s; }
        .btn-edit:hover  { background:rgba(0,212,170,.25); }
        .btn-red   { background:rgba(255,118,117,.1); color:#ff7675; border:none; padding:5px 14px; border-radius:6px; font-size:.75rem; font-weight:600; cursor:pointer; transition:.2s; }
        .btn-red:hover   { background:rgba(255,118,117,.25); }

        .art-thumb { width:72px; height:72px; object-fit:cover; border-radius:8px; border:1px solid rgba(0,212,170,.1); background:#111; flex-shrink:0; }
        .cat-badge { padding:2px 10px; border-radius:9999px; font-size:.7rem; font-weight:600; }
        /* Feature heart button */
        .feature-btn { background:none; border:none; cursor:pointer; padding:4px; border-radius:50%; transition:all .2s; display:inline-flex; align-items:center; justify-content:center; }
        .feature-btn svg { width:22px; height:22px; color:#4b5563; transition:all .2s; }
        .feature-btn:hover svg { color:#ff4757; transform:scale(1.2); }
        .feature-btn.active svg { color:#ff4757; filter:drop-shadow(0 0 6px rgba(255,71,87,.5)); }
        .feature-btn.active:hover svg { color:#6b7280; }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="admin-sidebar">
    <div class="p-6 border-b border-[#00d4aa]/10">
        <span class="text-white font-bold text-lg">Admin Panel</span>
    </div>
    <nav class="py-4">
        <a href="../index.php"          class="sidebar-link">Dashboard</a>
        <a href="../users/index.php"    class="sidebar-link">Users</a>
        <a href="../commissions/index.php" class="sidebar-link">Commissions</a>
        <a href="index.php"             class="sidebar-link active">Gallery</a>
        <a href="../referrals/index.php"   class="sidebar-link">Referrals</a>
        <a href="../testimonials/index.php" class="sidebar-link">Testimonials</a>
        <a href="../analytics/index.php"   class="sidebar-link">Analytics</a>
        <a href="../settings/index.php"    class="sidebar-link">Settings</a>
        <?php include '../../../includes/admin_notif_bell.php'; ?>
    </nav>
    <div class="absolute bottom-0 left-0 right-0 p-6 border-t border-[#00d4aa]/10">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white font-bold text-sm">
                <?php echo strtoupper(substr($admin_username, 0, 2)); ?>
            </div>
            <div>
                <p class="text-white text-sm font-medium"><?php echo htmlspecialchars($admin_username); ?></p>
                <p class="text-gray-500 text-xs">Administrator</p>
            </div>
        </div>
        <a href="../logout.php" class="text-red-400 hover:text-red-300 transition text-sm">Logout</a>
    </div>
</div>

<!-- Main -->
<div class="admin-content">

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-white">Gallery</h1>
            <p class="text-gray-400 mt-1"><?php echo count($artworks); ?> artwork(s) total</p>
        </div>
        <button onclick="openUpload()" class="btn-teal px-6 py-2.5 text-sm">+ Add Artwork</button>
    </div>

    <!-- Flash messages -->
    <?php if ($message): ?>
        <div class="mb-4 px-4 py-3 bg-green-500/10 border border-green-500/20 text-green-400 rounded-xl text-sm"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="mb-4 px-4 py-3 bg-red-500/10 border border-red-500/20 text-red-400 rounded-xl text-sm"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Table -->
    <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 overflow-hidden">
        <?php if (count($artworks) > 0): ?>
        <table class="w-full">
            <thead>
                <tr class="border-b border-[#00d4aa]/10">
                    <th class="text-left px-5 py-3 text-gray-400 text-sm font-medium">Image</th>
                    <th class="text-left px-5 py-3 text-gray-400 text-sm font-medium">Title</th>
                    <th class="text-left px-5 py-3 text-gray-400 text-sm font-medium">Category</th>
                    <th class="text-center px-5 py-3 text-gray-400 text-sm font-medium">Featured</th>
                    <th class="text-center px-5 py-3 text-gray-400 text-sm font-medium">❤ Likes</th>
                    <th class="text-left px-5 py-3 text-gray-400 text-sm font-medium">Uploaded</th>
                    <th class="text-right px-5 py-3 text-gray-400 text-sm font-medium">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($artworks as $art): ?>
                <tr class="border-b border-[#00d4aa]/5 hover:bg-white/[.02] transition">
                    <td class="px-5 py-3">
                        <?php if ($art['image_url']):
                            $thumb_src = normalize_art_url($art['image_url']);
                        ?>
                            <img src="<?php echo htmlspecialchars($thumb_src); ?>" alt="" class="art-thumb">
                        <?php else: ?>
                            <div class="art-thumb flex items-center justify-center text-2xl text-gray-600">🖼</div>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3">
                        <p class="text-white font-medium text-sm"><?php echo htmlspecialchars($art['title']); ?></p>
                    </td>
                    <td class="px-5 py-3">
                        <?php
                        $cat = $art['category'] ?? '';
                        if ($cat === 'commissions'):
                        ?>
                            <span class="cat-badge" style="background:rgba(0,212,170,.12); color:#00d4aa;">Commission</span>
                        <?php elseif ($cat === 'personal'): ?>
                            <span class="cat-badge" style="background:rgba(167,139,250,.12); color:#a78bfa;">Personal Art</span>
                        <?php else: ?>
                            <span class="cat-badge" style="background:rgba(156,163,175,.1); color:#6b7280;"><?php echo htmlspecialchars($cat ?: '—'); ?></span>
                        <?php endif; ?>
                    </td>
                    <!-- Feature toggle -->
                    <td class="px-5 py-3 text-center">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="feature">
                            <input type="hidden" name="id"     value="<?php echo (int)$art['id']; ?>">
                            <button type="submit"
                                    title="<?php echo $art['featured'] ? 'Remove from featured' : 'Add to featured'; ?>"
                                    class="feature-btn <?php echo $art['featured'] ? 'active' : ''; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                     fill="<?php echo $art['featured'] ? 'currentColor' : 'none'; ?>"
                                     stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                            </button>
                        </form>
                    </td>
                    <td class="px-5 py-3 text-center">
                        <span class="text-[#00d4aa] font-semibold text-sm"><?php echo (int)$art['likes']; ?></span>
                    </td>
                    <td class="px-5 py-3 text-gray-400 text-sm"><?php echo date('M d, Y', strtotime($art['created_at'])); ?></td>
                    <td class="px-5 py-3 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <button class="btn-edit"
                                onclick="openEdit(
                                    <?php echo (int)$art['id']; ?>,
                                    '<?php echo addslashes(htmlspecialchars($art['title'])); ?>',
                                    '<?php echo htmlspecialchars($art['category'] ?? ''); ?>'
                                )">Edit</button>
                            <button class="btn-red"
                                onclick="confirmDelete(
                                    <?php echo (int)$art['id']; ?>,
                                    '<?php echo addslashes(htmlspecialchars($art['title'])); ?>'
                                )">Delete</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <div class="text-center py-16 text-gray-500">
                <p class="text-5xl mb-3">🖼</p>
                <p>No artworks yet. Click <strong class="text-[#00d4aa]">+ Add Artwork</strong> to upload your first piece.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── UPLOAD OVERLAY ─────────────────────────────────────────────────────── -->
<div id="uploadOverlay" class="overlay">
    <div class="overlay-card">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-white font-bold text-xl">Add New Artwork</h2>
            <button onclick="closeUpload()" class="text-gray-400 hover:text-white text-2xl leading-none">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="upload">

            <div>
                <label class="field-label">Artwork Title *</label>
                <input type="text" name="title" class="field-input" placeholder="e.g. Mystic Dragon" required>
            </div>

            <div>
                <label class="field-label">Category *</label>
                <select name="category" class="field-select" required>
                    <option value="" disabled selected>— Select a category —</option>
                    <option value="commissions">Commission</option>
                    <option value="personal">Personal Art</option>
                </select>
            </div>

            <div>
                <label class="field-label">Image File *</label>
                <input type="file" name="image" class="field-input" accept="image/*" required>
                <p class="text-gray-500 text-xs mt-1">JPG · PNG · GIF · WEBP — max 10 MB</p>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="btn-teal flex-1">Upload</button>
                <button type="button" onclick="closeUpload()" class="btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- ── EDIT OVERLAY ───────────────────────────────────────────────────────── -->
<div id="editOverlay" class="overlay">
    <div class="overlay-card">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-white font-bold text-xl">Edit Artwork</h2>
            <button onclick="closeEdit()" class="text-gray-400 hover:text-white text-2xl leading-none">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id"     id="editId">

            <div>
                <label class="field-label">Artwork Title *</label>
                <input type="text" name="title" id="editTitle" class="field-input" required>
            </div>

            <div>
                <label class="field-label">Category *</label>
                <select name="category" id="editCategory" class="field-select" required>
                    <option value="commissions">Commission</option>
                    <option value="personal">Personal Art</option>
                </select>
            </div>

            <div>
                <label class="field-label">Replace Image <span class="text-gray-500 font-normal">(optional)</span></label>
                <input type="file" name="image" class="field-input" accept="image/*">
                <p class="text-gray-500 text-xs mt-1">Leave empty to keep the current image</p>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="btn-teal flex-1">Save Changes</button>
                <button type="button" onclick="closeEdit()" class="btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete form (hidden) -->
<form id="deleteForm" method="POST" style="display:none">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id"     id="deleteId">
</form>

<script>
    function openUpload()  { document.getElementById('uploadOverlay').classList.add('open'); }
    function closeUpload() { document.getElementById('uploadOverlay').classList.remove('open'); }

    function openEdit(id, title, category) {
        document.getElementById('editId').value = id;
        document.getElementById('editTitle').value = title;
        var sel = document.getElementById('editCategory');
        for (var i = 0; i < sel.options.length; i++) {
            sel.options[i].selected = (sel.options[i].value === category);
        }
        document.getElementById('editOverlay').classList.add('open');
    }
    function closeEdit() { document.getElementById('editOverlay').classList.remove('open'); }

    function confirmDelete(id, title) {
        if (confirm('Delete "' + title + '"?\nThis cannot be undone.')) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteForm').submit();
        }
    }

    ['uploadOverlay','editOverlay'].forEach(function(oid) {
        document.getElementById(oid).addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('open');
        });
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') { closeUpload(); closeEdit(); }
    });
</script>
</body>
</html>
