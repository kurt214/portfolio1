<?php 
// Session and DB are started by config.php
require_once '../includes/config.php';

// Normalize DB-stored artwork image URLs so they work regardless of
// where the site is hosted (XAMPP subfolder vs InfinityFree root).
function normalize_art_url($url) {
    if (!$url) return '';
    $url = str_replace('\\', '/', $url);
    // strip any leading host-folder prefixes the code used to store
    if (strpos($url, BASE_URL . '/assets/') === 0) return $url;
    $url = preg_replace('#^(/porfolio1)?/?(assets/.*)$#', BASE_URL . '/$2', $url);
    return $url;
}

// Featured artworks — only those marked featured by admin
try {
    $stmt = $pdo->query("SELECT * FROM portfolios WHERE published = 1 AND featured = 1 ORDER BY updated_at DESC LIMIT 6");
    $featured_artworks = $stmt->fetchAll();
} catch (PDOException $e) { $featured_artworks = []; }

// Get testimonials from database
try {
    $stmt = $pdo->query("SELECT * FROM testimonials WHERE is_approved = 1 ORDER BY created_at DESC LIMIT 3");
    $testimonials = $stmt->fetchAll();
} catch (PDOException $e) {
    $testimonials = [];
}

// Get total ratings
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total, AVG(rating) as average FROM testimonials WHERE is_approved = 1");
    $rating_stats = $stmt->fetch();
    $total_reviews = $rating_stats['total'] ?? 0;
    $average_rating = $rating_stats['average'] ?? 0;
} catch (PDOException $e) {
    $total_reviews = 0;
    $average_rating = 0;
}
$average_rating = round($average_rating, 1);
$full_stars  = floor($average_rating);
$half_star   = ($average_rating - $full_stars) >= 0.5 ? 1 : 0;
$empty_stars = 5 - $full_stars - $half_star;

// Recent client usernames for the hero avatars
try {
    $cstmt = $pdo->query("SELECT username FROM users WHERE role IN ('client','new_client','artist','admin') ORDER BY created_at DESC LIMIT 3");
    $recent_clients = $cstmt->fetchAll();
} catch (PDOException $e) { $recent_clients = []; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JustYourMel - Digital Artist Portfolio</title>
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>/assets/images/Icon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; color: #fff; }
        .fade-in-up { animation: fadeInUp .8s ease-out both; }
        @keyframes fadeInUp { from { opacity:0; transform:translateY(20px);} to { opacity:1; transform:none; } }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-[#0a0a0a]">
<?php include '../includes/header.php'; ?>

<!-- Hero Section -->
<section class="relative min-h-screen flex items-center pt-16 bg-[#0a0a0a] overflow-hidden">
    <!-- Animated Background -->
    <div class="absolute inset-0 opacity-30">
        <div class="absolute top-20 left-10 w-72 h-72 bg-[#00d4aa] rounded-full filter blur-3xl opacity-20 animate-pulse"></div>
        <div class="absolute bottom-20 right-10 w-96 h-96 bg-[#006b5e] rounded-full filter blur-3xl opacity-20 animate-pulse delay-1000"></div>
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-[#00b894] rounded-full filter blur-3xl opacity-10"></div>
    </div>
    
    <!-- Grid Pattern Overlay -->
    <div class="absolute inset-0 opacity-5" style="background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%2300d4aa" fill-opacity="0.4"%3E%3Cpath d="M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <!-- Left Content -->
            <div class="space-y-8 fade-in-up">
                <div class="inline-block px-4 py-2 bg-[#00d4aa]/10 rounded-full border border-[#00d4aa]/20 backdrop-blur-sm">
                    <span class="text-sm text-[#00d4aa]">🌿 Digital Artist & Illustrator</span>
                </div>
                
                <h1 class="text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-bold text-white leading-tight">
                    Creating Art That
                    <span class="bg-gradient-to-r from-[#00d4aa] to-[#006b5e] bg-clip-text text-transparent">Comes Alive</span>
                </h1>
                
                <p class="text-xl text-gray-400 max-w-lg leading-relaxed">
                    Bringing your imagination to life through vibrant digital art. 
                    Specializing in character design, illustrations, and custom commissions.
                </p>
                
                <div class="flex flex-wrap gap-4">
                    <a href="gallery.php" class="px-8 py-4 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-full font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-105 inline-flex items-center gap-2">
                        <span>View Gallery</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
                        </svg>
                    </a>
                    <a href="commission.php" class="px-8 py-4 border-2 border-[#00d4aa]/30 text-white rounded-full font-semibold hover:bg-[#00d4aa]/10 hover:border-[#00d4aa] transition">
                        Commission Art
                    </a>
                </div>

                <!-- Social Proof -->
                <div class="flex items-center gap-8 pt-4">
                    <div class="flex -space-x-2">
                        <?php foreach ($recent_clients as $rc): ?>
                            <div class="w-10 h-10 rounded-full border-2 border-[#0a0a0a] bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white text-xs font-bold">
                                <?php echo strtoupper(substr($rc['username'], 0, 2)); ?>
                            </div>
                        <?php endforeach; ?>
                        <div class="w-10 h-10 rounded-full border-2 border-[#0a0a0a] bg-[#1a1a1a] flex items-center justify-center text-[#00d4aa] text-xs font-bold">+</div>
                    </div>
                    <div>
                        <?php if ($total_reviews > 0): ?>
                            <p class="text-white font-semibold"><?php echo $total_reviews; ?> Happy Client<?php echo $total_reviews !== 1 ? 's' : ''; ?></p>
                            <p class="text-gray-400 text-sm"><?php echo $average_rating; ?>/5 Average Rating</p>
                        <?php else: ?>
                            <p class="text-white font-semibold">Be the first client!</p>
                            <p class="text-gray-400 text-sm">Commissions open</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Content - Artwork Slideshow -->
            <div class="relative">
                <div class="relative aspect-square rounded-2xl border border-[#00d4aa]/15 overflow-hidden bg-[#111111]" id="heroSlideshow">

                    <!-- Single img tag — swapped by JS every 10s -->
                    <img id="slideImg" src="" alt=""
                         class="w-full h-full object-cover transition-opacity duration-700"
                         style="opacity:0;">

                    <!-- Gradient overlay -->
                    <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-transparent to-transparent pointer-events-none"></div>

                    <!-- Title label -->
                    <div class="absolute bottom-4 left-4 right-4 pointer-events-none">
                        <p id="slideTitle" class="text-white font-semibold text-base drop-shadow truncate transition-opacity duration-500" style="opacity:0;"></p>
                    </div>

                    <!-- Placeholder shown until first image loads -->
                    <div id="slidePlaceholder" class="absolute inset-0 flex flex-col items-center justify-center text-center p-8">
                        <svg class="w-20 h-20 text-[#00d4aa]/20 mb-3 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <p class="text-gray-600 text-sm">Loading gallery…</p>
                    </div>

                    <!-- Badge -->
                    <div class="absolute top-4 right-4 px-3 py-1 bg-[#00d4aa]/10 border border-[#00d4aa]/20 rounded-full backdrop-blur-sm z-10">
                        <span class="text-xs text-[#00d4aa]">✦ Gallery</span>
                    </div>
                </div>

                <!-- Floating total likes stat -->
                <div class="hidden sm:block absolute -bottom-5 -right-5 bg-[#1a1a1a] border border-[#00d4aa]/10 rounded-xl p-4 shadow-xl z-10">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-[#00d4aa]/10 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-[#00d4aa]" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <div>
                            <p id="slideLikeCount" class="text-white font-semibold">—</p>
                            <p class="text-gray-400 text-xs">Likes</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scroll Indicator -->
    <div class="absolute bottom-8 left-1/2 transform -translate-x-1/2 flex flex-col items-center gap-2 animate-bounce">
        <span class="text-xs text-gray-500 uppercase tracking-wider">Scroll</span>
        <div class="w-6 h-10 border-2 border-gray-500/30 rounded-full flex justify-center">
            <div class="w-1 h-3 bg-[#00d4aa] rounded-full mt-2 animate-pulse"></div>
        </div>
    </div>
</section>

<!-- Featured Works Section -->
<section class="py-20 bg-[#0a0a0a]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-12">
            <div>
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Gallery</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Featured Artworks</h2>
            </div>
            <a href="gallery.php" class="text-[#00d4aa] hover:text-white transition flex items-center gap-2">
                View All
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (count($featured_artworks) > 0): ?>
                <?php foreach ($featured_artworks as $art): ?>
                <a href="gallery.php" class="group bg-[#111111] rounded-xl overflow-hidden border border-[#00d4aa]/5 hover:border-[#00d4aa]/30 transition-all hover:shadow-xl hover:shadow-[#00d4aa]/5 block">
                    <div class="aspect-[4/3] overflow-hidden bg-[#1a1a1a] relative">
                        <?php if ($art['image_url']): ?>
                            <img src="<?php echo htmlspecialchars(normalize_art_url($art['image_url'])); ?>"
                                 alt="<?php echo htmlspecialchars($art['title']); ?>"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                 loading="lazy">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-4xl text-gray-600">🎨</div>
                        <?php endif; ?>
                    </div>
                    <div class="p-5 flex items-center justify-between">
                        <h3 class="text-white font-semibold group-hover:text-[#00d4aa] transition truncate mr-3">
                            <?php echo htmlspecialchars($art['title']); ?>
                        </h3>
                        <span class="text-gray-500 text-xs flex items-center gap-1 shrink-0">
                            <svg class="w-3 h-3 text-[#00d4aa]/70" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                            </svg>
                            <?php echo (int)$art['likes']; ?>
                        </span>
                    </div>
                </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-3 text-center py-12">
                    <p class="text-gray-500">No featured artworks yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Commission Highlights Section -->
<section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Card 1 -->
            <div class="bg-[#111111] rounded-xl p-8 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition group">
                <div class="w-14 h-14 bg-[#00d4aa]/10 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition">
                    <svg class="w-7 h-7 text-[#00d4aa]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                </div>
                <h3 class="text-white font-semibold text-xl mb-2">Custom Designs</h3>
                <p class="text-gray-400">Unique artwork tailored to your vision and specifications.</p>
            </div>

            <!-- Card 2 -->
            <div class="bg-[#111111] rounded-xl p-8 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition group">
                <div class="w-14 h-14 bg-[#00d4aa]/10 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition">
                    <svg class="w-7 h-7 text-[#00d4aa]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="text-white font-semibold text-xl mb-2">Fast Turnaround</h3>
                <p class="text-gray-400">Quality work delivered within agreed timelines.</p>
            </div>

            <!-- Card 3 -->
            <div class="bg-[#111111] rounded-xl p-8 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition group">
                <div class="w-14 h-14 bg-[#00d4aa]/10 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition">
                    <svg class="w-7 h-7 text-[#00d4aa]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <h3 class="text-white font-semibold text-xl mb-2">Flexible Pricing</h3>
                <p class="text-gray-400">Packages to suit every budget and project scope.</p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Testimonials</span>
            <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">What Clients Say</h2>
            
            <!-- Rating Summary -->
            <?php if($total_reviews > 0): ?>
                <div class="mt-4 flex flex-col items-center">
                    <div class="flex items-center gap-1 text-[#00d4aa] text-2xl">
                        <?php for($i = 0; $i < $full_stars; $i++): ?>
                            <span>★</span>
                        <?php endfor; ?>
                        <?php if($half_star): ?>
                            <span>½</span>
                        <?php endif; ?>
                        <?php for($i = 0; $i < $empty_stars; $i++): ?>
                            <span class="text-gray-600">★</span>
                        <?php endfor; ?>
                    </div>
                    <p class="text-white font-semibold text-lg mt-1">
                        <?php echo $average_rating; ?> out of 5
                    </p>
                    <p class="text-gray-400 text-sm">
                        Based on <?php echo $total_reviews; ?> review(s)
                    </p>
                </div>
            <?php else: ?>
                <p class="text-gray-400 text-sm mt-4">No reviews yet. Be the first to share your experience!</p>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if(count($testimonials) > 0): ?>
                <?php foreach($testimonials as $testimonial): ?>
                    <?php 
                    $stmt_user = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                    $stmt_user->execute([$testimonial['user_id']]);
                    $user = $stmt_user->fetch();
                    ?>
                    <div class="bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition">
                        <div class="flex items-center gap-1 text-[#00d4aa] mb-4">
                            <?php for($i = 0; $i < $testimonial['rating']; $i++): ?>
                                ★
                            <?php endfor; ?>
                        </div>
                        <p class="text-gray-300 leading-relaxed">"<?php echo htmlspecialchars($testimonial['content']); ?>"</p>
                        <div class="flex items-center gap-3 mt-4 pt-4 border-t border-[#00d4aa]/5">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white font-bold">
                                <?php echo strtoupper(substr($user['username'] ?? 'U', 0, 2)); ?>
                            </div>
                            <div>
                                <p class="text-white font-semibold"><?php echo htmlspecialchars($user['username'] ?? 'Anonymous'); ?></p>
                                <p class="text-gray-400 text-sm">Happy Client</p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-3 text-center py-8">
                    <p class="text-gray-400">No testimonials yet. Share your experience!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Add Testimonial Button -->
        <div class="text-center mt-8">
            <a href="add-testimonial.php" class="inline-flex items-center gap-2 px-6 py-3 bg-[#00d4aa]/10 border border-[#00d4aa]/20 text-[#00d4aa] rounded-full hover:bg-[#00d4aa]/20 hover:border-[#00d4aa]/40 transition transform hover:scale-105">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                </svg>
                Share Your Experience
            </a>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-20 relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-r from-[#00d4aa]/5 to-[#006b5e]/5"></div>
    <div class="absolute top-0 right-0 w-96 h-96 bg-[#00d4aa]/5 rounded-full filter blur-3xl"></div>
    <div class="absolute bottom-0 left-0 w-96 h-96 bg-[#006b5e]/5 rounded-full filter blur-3xl"></div>
    
    <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Get Started</span>
        <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2 mb-4">Ready to Bring Your Vision to Life?</h2>
        <p class="text-xl text-gray-400 mb-8">Let's collaborate on your next creative project.</p>
        <div class="flex flex-wrap justify-center gap-4">
            <a href="commission.php" class="px-8 py-4 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-full font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-105 inline-flex items-center gap-2">
                <span>Start a Commission</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                </svg>
            </a>
            <a href="gallery.php" class="px-8 py-4 border-2 border-[#00d4aa]/30 text-white rounded-full font-semibold hover:bg-[#00d4aa]/10 hover:border-[#00d4aa] transition">
                Explore Gallery
            </a>
            <a href="add-testimonial.php" class="px-8 py-4 bg-white/5 text-white rounded-full font-semibold hover:bg-white/10 transition">
                Share Your Experience
            </a>
        </div>
    </div>
</section>

<script>
(function () {
    var artworks    = [];   // full list fetched from API
    var lastIndex   = -1;   // avoid showing the same image twice in a row
    var INTERVAL_MS = 10000; // 10 seconds
    var REFRESH_MS  = 60000; // re-fetch artwork list every 60s to pick up new uploads
    var timer       = null;

    var img        = document.getElementById('slideImg');
    var titleEl    = document.getElementById('slideTitle');
    var likeEl     = document.getElementById('slideLikeCount');
    var placeholder= document.getElementById('slidePlaceholder');

    // ── Fetch / refresh artwork list ─────────────────────────────────────────
    function fetchArtworks(callback) {
        fetch('api/artworks.php')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success && data.artworks.length > 0) {
                    artworks = data.artworks;
                }
                if (callback) callback();
            })
            .catch(function() {
                if (callback) callback();
            });
    }

    // ── Pick a random index different from the last one ───────────────────────
    function randomIndex() {
        if (artworks.length === 0) return -1;
        if (artworks.length === 1) return 0;
        var idx;
        do { idx = Math.floor(Math.random() * artworks.length); }
        while (idx === lastIndex);
        return idx;
    }

    // ── Show a slide ──────────────────────────────────────────────────────────
    function showSlide() {
        var idx = randomIndex();
        if (idx === -1) return;
        lastIndex = idx;

        var art = artworks[idx];

        // Fade out
        img.style.opacity    = '0';
        titleEl.style.opacity = '0';

        setTimeout(function () {
            // Swap image
            img.src = art.image_url;
            img.alt = art.title || '';

            img.onload = function () {
                // Hide placeholder once first image is ready
                if (placeholder) placeholder.style.display = 'none';
                // Fade in
                img.style.opacity    = '1';
                titleEl.style.opacity = '1';
            };
            // If image already cached onload may not fire — handle it
            if (img.complete && img.naturalWidth) {
                if (placeholder) placeholder.style.display = 'none';
                img.style.opacity    = '1';
                titleEl.style.opacity = '1';
            }

            // Update labels
            titleEl.textContent = art.title  || '';
            likeEl.textContent  = art.likes  !== undefined ? art.likes : '—';
        }, 600); // wait for fade-out to finish before swapping
    }

    // ── Start the endless loop ────────────────────────────────────────────────
    function startLoop() {
        showSlide();
        timer = setInterval(showSlide, INTERVAL_MS);
    }

    // ── Re-fetch list periodically so new uploads appear ─────────────────────
    setInterval(function () {
        fetchArtworks(); // silently refresh; next slide pick will use new list
    }, REFRESH_MS);

    // ── Boot ─────────────────────────────────────────────────────────────────
    fetchArtworks(startLoop);
})();
</script>

<?php include '../includes/footer.php'; ?>