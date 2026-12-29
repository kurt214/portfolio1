<?php
require_once '../includes/config.php';

// Get some stats for the about page — guarded so a missing table
// degrades to zero instead of a PDOException white screen.
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM portfolios WHERE published = 1");
    $artworks_count = $stmt->fetch()['total'] ?? 0;
} catch (PDOException $e) { $artworks_count = 0; }

try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM commissions WHERE status IN ('completed', 'delivered')");
    $commissions_count = $stmt->fetch()['total'] ?? 0;
} catch (PDOException $e) { $commissions_count = 0; }

try {
    $stmt = $pdo->query("SELECT COUNT(DISTINCT client_id) as total FROM commissions WHERE status IN ('completed', 'delivered')");
    $clients_count = $stmt->fetch()['total'] ?? 0;
} catch (PDOException $e) { $clients_count = 0; }

// Dummy testimonials (since table doesn't exist yet)
$testimonials = [
    [
        'name' => 'Sarah Johnson',
        'rating' => 5,
        'content' => 'Absolutely amazing work! The attention to detail and creativity exceeded my expectations. Will definitely commission again!',
        'avatar' => 'SJ'
    ],
    [
        'name' => 'Michael Chen',
        'rating' => 5,
        'content' => 'Professional, talented, and a joy to work with. The final piece was stunning and captured exactly what I envisioned.',
        'avatar' => 'MC'
    ],
    [
        'name' => 'Emily Rodriguez',
        'rating' => 5,
        'content' => 'Fast delivery and incredible quality. The communication throughout the process was excellent. Highly recommended!',
        'avatar' => 'ER'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>About Me - ArtStudio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        .progress-bar {
            width: 100%;
            height: 8px;
            background: rgba(255,255,255,0.05);
            border-radius: 9999px;
            overflow: hidden;
            margin-top: 8px;
        }
        .progress-fill {
            height: 100%;
            border-radius: 9999px;
            background: linear-gradient(90deg, #00d4aa, #006b5e);
            transition: width 1.5s ease-out;
            width: 0%;
        }
        .progress-fill.animated {
            width: var(--progress);
        }
        
        .timeline-item {
            position: relative;
            padding-left: 30px;
            padding-bottom: 40px;
            border-left: 2px solid rgba(0, 212, 170, 0.2);
        }
        .timeline-item:last-child {
            border-left: 2px solid transparent;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -8px;
            top: 0;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #00d4aa;
            border: 2px solid #0a0a0a;
        }
        .timeline-item .year {
            color: #00d4aa;
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, #00d4aa, #006b5e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .service-card, .tool-card, .reason-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .service-card:hover, .tool-card:hover, .reason-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 212, 170, 0.1);
        }
        
        .testimonial-card {
            transition: all 0.3s ease;
        }
        .testimonial-card:hover {
            transform: scale(1.02);
        }
        
        .faq-question {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .faq-question:hover {
            color: #00d4aa;
        }
        .faq-answer {
            display: none;
            padding-top: 12px;
        }
        .faq-answer.active {
            display: block;
        }
        .faq-item.active .faq-question svg {
            transform: rotate(180deg);
        }
        
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s ease-out;
        }
        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        .float-animation {
            animation: float 3s ease-in-out infinite;
        }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-[#0a0a0a] font-['Inter']">
    <?php include '../includes/header.php'; ?>

    <!-- ============================================ -->
    <!-- 1. HERO SECTION -->
    <!-- ============================================ -->
    <section class="relative min-h-[60vh] flex items-center pt-20 overflow-hidden">
        <!-- Background Effects -->
        <div class="absolute inset-0">
            <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-[#00d4aa] rounded-full filter blur-3xl opacity-5"></div>
            <div class="absolute bottom-0 left-0 w-[500px] h-[500px] bg-[#006b5e] rounded-full filter blur-3xl opacity-5"></div>
        </div>
        
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <!-- Left: Text Content -->
                <div class="space-y-6">
                    <div class="inline-block px-4 py-2 bg-[#00d4aa]/10 rounded-full border border-[#00d4aa]/20">
                        <span class="text-sm text-[#00d4aa]">🎨 Digital Artist</span>
                    </div>
                    
                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold text-white leading-tight">
                        I'm <span class="bg-gradient-to-r from-[#00d4aa] to-[#006b5e] bg-clip-text text-transparent">MEL</span>
                    </h1>
                    
                    <p class="text-xl text-gray-300">Freelance Digital Artist & Illustrator</p>
                    
                    <p class="text-gray-400 max-w-lg leading-relaxed">
                        Bringing imagination to life through digital art. Specializing in character design, 
                        illustrations, and custom commissions for clients worldwide.
                    </p>
                    
                    <div class="flex flex-wrap gap-4">
                        <a href="gallery.php" class="px-8 py-4 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-full font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-105 inline-flex items-center gap-2">
                            <span>View Portfolio</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
                            </svg>
                        </a>
                        <a href="commission.php" class="px-8 py-4 border-2 border-[#00d4aa]/30 text-white rounded-full font-semibold hover:bg-[#00d4aa]/10 hover:border-[#00d4aa] transition">
                            Order Commission
                        </a>
                    </div>
                </div>
                
                <!-- Right: Profile Image - Using Logo -->
                <div class="relative flex justify-center">
                    <div class="relative w-64 h-64 sm:w-80 sm:h-80 lg:w-96 lg:h-96">
                        <!-- Decorative Rings -->
                        <div class="absolute inset-0 rounded-full border-4 border-[#00d4aa]/20 animate-pulse"></div>
                        <div class="absolute inset-[-10px] rounded-full border border-[#00d4aa]/10"></div>
                        <div class="absolute inset-[-20px] rounded-full border border-[#00d4aa]/5"></div>
                        
                        <!-- Profile Image - Using Logo -->
                        <div class="w-full h-full rounded-full bg-[#111111] border-4 border-[#00d4aa]/30 overflow-hidden shadow-2xl shadow-[#00d4aa]/10">
                            <img src="../assets/images/logo.png" alt="MEL - Digital Artist" 
                                 class="w-full h-full rounded-full object-cover">
                        </div>
                        
                        <!-- Floating Badge -->
                        <div class="absolute -bottom-2 -right-2 bg-[#111111] border border-[#00d4aa]/20 rounded-xl p-3 shadow-xl backdrop-blur-sm">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 bg-[#00d4aa] rounded-full animate-pulse"></div>
                                <span class="text-xs text-gray-300">Available for work</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 2. PERSONAL INTRODUCTION -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="fade-in">
                <h2 class="text-3xl sm:text-4xl font-bold text-white text-center mb-4">My Artistic Journey</h2>
                <p class="text-gray-400 text-center max-w-2xl mx-auto mb-12">From a young artist with a dream to a professional digital illustrator</p>
            </div>
            
            <div class="space-y-6 text-gray-300 leading-relaxed">
                <p class="fade-in">
                    I've been drawing for as long as I can remember. What started as doodles on the margins of notebooks 
                    has evolved into a full-fledged career as a digital artist. My passion lies in creating characters and 
                    worlds that tell stories and evoke emotions.
                </p>
                <p class="fade-in">
                    Over the years, I've honed my skills in various styles and techniques, from detailed character illustrations 
                    to cute chibi art. I believe that every artwork should be a unique reflection of the client's vision, 
                    brought to life with creativity and precision.
                </p>
                <p class="fade-in">
                    My goal is simple: to create art that not only meets but exceeds expectations. Whether it's a fantasy 
                    character, a fan art piece, or an original illustration, I pour my heart into every project.
                </p>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 3. SKILLS & EXPERTISE -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Expertise</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Skills & Specialties</h2>
                <p class="text-gray-400 mt-2">Years of experience across various art styles</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <?php
                $skills = [
                    ['name' => 'Character Design', 'level' => 95],
                    ['name' => 'Digital Illustration', 'level' => 92],
                    ['name' => 'Fan Art', 'level' => 90],
                    ['name' => 'Chibi Art', 'level' => 85],
                    ['name' => 'Concept Art', 'level' => 80],
                    ['name' => 'Graphic Design', 'level' => 75],
                    ['name' => 'Digital Painting', 'level' => 88],
                    ['name' => 'Character Rendering', 'level' => 82],
                ];
                foreach($skills as $skill):
                ?>
                <div class="fade-in" style="transition-delay: <?php echo rand(1, 5) * 100; ?>ms">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-300 font-medium"><?php echo $skill['name']; ?></span>
                        <span class="text-[#00d4aa]"><?php echo $skill['level']; ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="--progress: <?php echo $skill['level']; ?>%;" data-level="<?php echo $skill['level']; ?>"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 4. EXPERIENCE TIMELINE -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Timeline</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">My Artistic Journey</h2>
            </div>
            
            <div class="space-y-0">
                <?php
                $timeline = [
                    ['year' => '2016', 'title' => 'Started Digital Art', 'description' => 'Began my journey with digital painting using a basic tablet and free software.'],
                    ['year' => '2018', 'title' => 'First Commission', 'description' => 'Completed my first paid commission, marking the start of my freelance career.'],
                    ['year' => '2019', 'title' => 'Style Development', 'description' => 'Found my unique art style blending anime influences with western illustration.'],
                    ['year' => '2020', 'title' => 'Professional Artist', 'description' => 'Transitioned to full-time freelance digital artist, working with clients worldwide.'],
                    ['year' => '2021', 'title' => '100th Commission', 'description' => 'Reached the milestone of 100 completed commissions.'],
                    ['year' => '2023', 'title' => 'Portfolio Expansion', 'description' => 'Expanded portfolio with character design, illustrations, and chibi art.'],
                    ['year' => '2024', 'title' => 'Studio Growth', 'description' => 'Working on larger projects and building a team to handle more commissions.'],
                ];
                foreach($timeline as $item):
                ?>
                <div class="timeline-item fade-in">
                    <div class="year"><?php echo $item['year']; ?></div>
                    <h3 class="text-white font-semibold text-lg mt-1"><?php echo $item['title']; ?></h3>
                    <p class="text-gray-400 text-sm mt-1"><?php echo $item['description']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 5. SOFTWARE & TOOLS -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Tools</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Software & Tools</h2>
                <p class="text-gray-400 mt-2">Industry-standard tools I use daily</p>
            </div>
            
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-6">
                <?php
                $tools = [
                    ['name' => 'Adobe Photoshop', 'icon' => '🎨', 'level' => 'Expert', 'years' => '8+ years'],
                    ['name' => 'Krita', 'icon' => '🖌️', 'level' => 'Expert', 'years' => '6+ years'],
                    ['name' => 'Paint Tool SAI', 'icon' => '✏️', 'level' => 'Advanced', 'years' => '5+ years'],
                    ['name' => 'Wacom Tablet', 'icon' => '💻', 'level' => 'Expert', 'years' => '7+ years'],
                ];
                foreach($tools as $tool):
                ?>
                <div class="tool-card bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 text-center">
                    <div class="text-4xl mb-3"><?php echo $tool['icon']; ?></div>
                    <h3 class="text-white font-semibold"><?php echo $tool['name']; ?></h3>
                    <p class="text-[#00d4aa] text-sm font-medium mt-1"><?php echo $tool['level']; ?></p>
                    <p class="text-gray-500 text-xs mt-1"><?php echo $tool['years']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 6. SERVICES OFFERED -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Services</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">What I Offer</h2>
                <p class="text-gray-400 mt-2">Services tailored to bring your vision to life</p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php
                $services = [
                    ['name' => 'Character Illustration', 'icon' => '👤', 'desc' => 'Full character designs with detailed rendering'],
                    ['name' => 'Fan Art', 'icon' => '⭐', 'desc' => 'High-quality fan art for your favorite characters'],
                    ['name' => 'Original Character Design', 'icon' => '✨', 'desc' => 'Unique character concepts from scratch'],
                    ['name' => 'Chibi Art', 'icon' => '🌸', 'desc' => 'Cute and expressive chibi-style artwork'],
                    ['name' => 'Custom Commissions', 'icon' => '🎨', 'desc' => 'Tailored artwork to match your vision'],
                ];
                foreach($services as $service):
                ?>
                <div class="service-card bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20">
                    <div class="text-3xl mb-3"><?php echo $service['icon']; ?></div>
                    <h3 class="text-white font-semibold text-lg"><?php echo $service['name']; ?></h3>
                    <p class="text-gray-400 text-sm mt-2"><?php echo $service['desc']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 7. STATISTICS SECTION -->
    <!-- ============================================ -->
    <section class="py-20 bg-gradient-to-r from-[#00d4aa]/5 to-[#006b5e]/5 border-t border-[#00d4aa]/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-8 text-center">
                <div class="fade-in">
                    <div class="stat-number counter" data-target="8">0</div>
                    <p class="text-gray-400 text-sm mt-2">Years Experience</p>
                </div>
                <div class="fade-in">
                    <div class="stat-number counter" data-target="<?php echo $commissions_count; ?>">0</div>
                    <p class="text-gray-400 text-sm mt-2">Completed Commissions</p>
                </div>
                <div class="fade-in">
                    <div class="stat-number counter" data-target="<?php echo $clients_count; ?>">0</div>
                    <p class="text-gray-400 text-sm mt-2">Happy Clients</p>
                </div>
                <div class="fade-in">
                    <div class="stat-number counter" data-target="<?php echo $artworks_count; ?>">0</div>
                    <p class="text-gray-400 text-sm mt-2">Artworks Created</p>
                </div>
                <div class="fade-in">
                    <div class="stat-number counter" data-target="85">0</div>
                    <p class="text-gray-400 text-sm mt-2">Repeat Customers</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 8. WHY CHOOSE ME -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Why Me</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Why Choose Me</h2>
                <p class="text-gray-400 mt-2">What sets me apart as your digital artist</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php
                $reasons = [
                    ['icon' => '🎯', 'title' => 'High-Quality Artwork', 'desc' => 'Every piece is crafted with attention to detail and professional standards.'],
                    ['icon' => '💬', 'title' => 'Friendly Communication', 'desc' => 'Quick, clear, and friendly communication throughout the entire process.'],
                    ['icon' => '🔄', 'title' => 'Regular Updates', 'desc' => 'Progress updates and work-in-progress previews at every stage.'],
                    ['icon' => '💰', 'title' => 'Affordable Pricing', 'desc' => 'Competitive rates without compromising on quality.'],
                    ['icon' => '😊', 'title' => 'Client Satisfaction', 'desc' => 'Your satisfaction is my top priority. I work until you\'re happy.'],
                    ['icon' => '⚡', 'title' => 'Professional Workflow', 'desc' => 'Structured process from concept to final delivery.'],
                ];
                foreach($reasons as $reason):
                ?>
                <div class="reason-card bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20">
                    <div class="text-3xl mb-3"><?php echo $reason['icon']; ?></div>
                    <h3 class="text-white font-semibold"><?php echo $reason['title']; ?></h3>
                    <p class="text-gray-400 text-sm mt-2"><?php echo $reason['desc']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 9. TESTIMONIALS -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Testimonials</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">What Clients Say</h2>
                <p class="text-gray-400 mt-2">Reviews from my wonderful clients</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach($testimonials as $testimonial): ?>
                <div class="testimonial-card bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20">
                    <div class="flex items-center gap-1 text-[#00d4aa] mb-3">
                        <?php for($i = 0; $i < $testimonial['rating']; $i++): ?>
                            ★
                        <?php endfor; ?>
                    </div>
                    <p class="text-gray-300 text-sm leading-relaxed">"<?php echo htmlspecialchars($testimonial['content']); ?>"</p>
                    <div class="flex items-center gap-3 mt-4 pt-4 border-t border-[#00d4aa]/5">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center text-white font-bold text-sm">
                            <?php echo $testimonial['avatar']; ?>
                        </div>
                        <div>
                            <p class="text-white font-medium text-sm"><?php echo htmlspecialchars($testimonial['name']); ?></p>
                            <p class="text-gray-500 text-xs">Client</p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 10. WORK PROCESS -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Process</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">How It Works</h2>
                <p class="text-gray-400 mt-2">Simple 7-step commission process</p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php
                $steps = [
                    ['num' => '01', 'title' => 'Inquiry', 'desc' => 'You reach out with your commission idea'],
                    ['num' => '02', 'title' => 'Discussion', 'desc' => 'We discuss details, style, and pricing'],
                    ['num' => '03', 'title' => 'Upfront Payment', 'desc' => '50% upfront payment to start the work'],
                    ['num' => '04', 'title' => 'Sketch', 'desc' => 'Initial sketch for your approval'],
                    ['num' => '05', 'title' => 'Creation', 'desc' => 'Full artwork creation process'],
                    ['num' => '06', 'title' => 'Revisions', 'desc' => 'Small adjustments based on your feedback'],
                    ['num' => '07', 'title' => 'Final Delivery', 'desc' => 'Receive the full clear version after payment'],
                ];
                foreach($steps as $step):
                ?>
                <div class="bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5 text-center hover:border-[#00d4aa]/20 transition">
                    <div class="text-3xl font-bold text-[#00d4aa] opacity-30"><?php echo $step['num']; ?></div>
                    <h3 class="text-white font-semibold mt-2"><?php echo $step['title']; ?></h3>
                    <p class="text-gray-400 text-sm mt-2"><?php echo $step['desc']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 11. FAQ SECTION -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ FAQ</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Frequently Asked Questions</h2>
            </div>
            
            <div class="space-y-4">
                <?php
                $faqs = [
                    ['q' => 'How long does a commission take?', 'a' => 'Turnaround time varies depending on the complexity. Simple pieces take 3-5 days, while detailed illustrations can take 1-2 weeks. I\'ll provide an estimated timeline during our discussion.'],
                    ['q' => 'How many revisions are included?', 'a' => 'Revisions depend on how big the adjustment is. Only small changes can be done. Please be precise and understandable when you put details in the commission so we can get it right the first time.'],
                    ['q' => 'What payment methods do you accept?', 'a' => 'I accept payments via PayPal, Stripe, and bank transfer. A 50% deposit is required to start, with the remaining 50% due upon completion.'],
                    ['q' => 'Can I use the artwork commercially?', 'a' => 'Yes! Commercial usage rights are available at an additional fee. Please discuss commercial usage during our initial consultation.'],
                    ['q' => 'Do you offer refunds?', 'a' => 'I don\'t offer refunds on completed work. However, if you\'re unhappy during the sketch phase, we can adjust the direction or cancel with a partial refund.'],
                    ['q' => 'How do I get started?', 'a' => 'Simply fill out the commission form on my website, and I\'ll get back to you within 24 hours to discuss your project!'],
                ];
                foreach($faqs as $index => $faq):
                ?>
                <div class="faq-item bg-[#111111] rounded-xl border border-[#00d4aa]/5 overflow-hidden">
                    <div class="faq-question flex items-center justify-between p-5" onclick="toggleFaq(this)">
                        <h3 class="text-white font-medium"><?php echo $faq['q']; ?></h3>
                        <svg class="w-5 h-5 text-[#00d4aa] transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                    <div class="faq-answer px-5 pb-5 text-gray-400 text-sm leading-relaxed">
                        <?php echo $faq['a']; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 12. SOCIAL MEDIA & CONTACT -->
    <!-- ============================================ -->
    <section class="py-20 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Connect</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Let's Connect</h2>
                <p class="text-gray-400 mt-2">Follow me on social media or reach out directly</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-2xl mx-auto">
                <div class="bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-[#00d4aa]/10 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-[#00d4aa]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-gray-400 text-sm">Email</p>
                            <a href="mailto:kurtcalvinbiclar1@gmail.com" class="text-white hover:text-[#00d4aa] transition">kurtcalvinbiclar1@gmail.com</a>
                        </div>
                    </div>
                </div>
                
                <div class="bg-[#111111] rounded-xl p-6 border border-[#00d4aa]/5">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-[#5865F2]/10 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-[#5865F2]" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20.317 4.369a19.791 19.791 0 00-4.885-1.515.074.074 0 00-.079.037c-.21.376-.444.864-.608 1.25a18.27 18.27 0 00-5.487 0 12.64 12.64 0 00-.617-1.25.077.077 0 00-.079-.037A19.736 19.736 0 003.678 4.37a.07.07 0 00-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 00.031.057 19.9 19.9 0 005.993 3.03.078.078 0 00.084-.028c.462-.63.874-1.295 1.226-1.994a.076.076 0 00-.041-.106 13.107 13.107 0 01-1.872-.892.077.077 0 01-.008-.128c.126-.094.251-.189.371-.285a.077.077 0 01.077-.01c3.93 1.793 8.18 1.793 12.062 0a.077.077 0 01.078.01c.12.096.245.19.371.285a.077.077 0 01-.006.128 13.308 13.308 0 01-1.873.892.077.077 0 00-.041.106c.352.699.764 1.364 1.226 1.994a.078.078 0 00.084.028 19.839 19.839 0 005.994-3.03.078.078 0 00.031-.057c.5-5.078-.838-9.574-3.549-13.66a.061.061 0 00-.031-.027zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-gray-400 text-sm">Discord</p>
                            <p class="text-white">justyourmel</p>
                        </div>
                    </div>
                </div>
            </div>
            
            
        </div>
    </section>

    <!-- ============================================ -->
    <!-- 13. CTA SECTION -->
    <!-- ============================================ -->
    <section class="py-20 relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-[#00d4aa]/5 to-[#006b5e]/5"></div>
        <div class="absolute top-0 right-0 w-96 h-96 bg-[#00d4aa]/5 rounded-full filter blur-3xl"></div>
        <div class="absolute bottom-0 left-0 w-96 h-96 bg-[#006b5e]/5 rounded-full filter blur-3xl"></div>
        
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Let's Create</span>
            <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2 mb-4">Ready to Bring Your Vision to Life?</h2>
            <p class="text-xl text-gray-400 mb-8">Let's collaborate on your next creative project</p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="gallery.php" class="px-8 py-4 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-full font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-105 inline-flex items-center gap-2">
                    <span>View Gallery</span>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
                    </svg>
                </a>
                <a href="commission.php" class="px-8 py-4 border-2 border-[#00d4aa]/30 text-white rounded-full font-semibold hover:bg-[#00d4aa]/10 hover:border-[#00d4aa] transition">
                    Place a Commission
                </a>
                <a href="contact.php" class="px-8 py-4 bg-white/5 text-white rounded-full font-semibold hover:bg-white/10 transition">
                    Contact Me
                </a>
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>

    <script>
        // ============================================
        // ANIMATE SKILL BARS ON SCROLL
        // ============================================
        function animateSkillBars() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const rect = bar.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    const level = bar.dataset.level || 0;
                    bar.style.width = '0%';
                    setTimeout(() => {
                        bar.style.width = level + '%';
                    }, 200);
                }
            });
        }

        // ============================================
        // COUNTER ANIMATION
        // ============================================
        function animateCounters() {
            const counters = document.querySelectorAll('.counter');
            counters.forEach(counter => {
                const rect = counter.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    const target = parseInt(counter.dataset.target);
                    let current = 0;
                    const increment = Math.ceil(target / 60);
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            current = target;
                            clearInterval(timer);
                        }
                        counter.textContent = current;
                    }, 25);
                }
            });
        }

        // ============================================
        // FADE IN ON SCROLL
        // ============================================
        function fadeInOnScroll() {
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight - 50) {
                    el.classList.add('visible');
                }
            });
        }

        // ============================================
        // FAQ TOGGLE
        // ============================================
        function toggleFaq(element) {
            const parent = element.closest('.faq-item');
            const answer = parent.querySelector('.faq-answer');
            const isActive = parent.classList.contains('active');
            
            // Close all others
            document.querySelectorAll('.faq-item').forEach(item => {
                item.classList.remove('active');
                item.querySelector('.faq-answer').classList.remove('active');
            });
            
            if (!isActive) {
                parent.classList.add('active');
                answer.classList.add('active');
            }
        }

        // ============================================
        // EVENT LISTENERS
        // ============================================
        window.addEventListener('scroll', () => {
            animateSkillBars();
            animateCounters();
            fadeInOnScroll();
        });

        window.addEventListener('load', () => {
            setTimeout(() => {
                animateSkillBars();
                animateCounters();
                fadeInOnScroll();
            }, 300);
            
            // Open first FAQ by default
            const firstFaq = document.querySelector('.faq-item');
            if (firstFaq) {
                firstFaq.classList.add('active');
                firstFaq.querySelector('.faq-answer').classList.add('active');
            }
        });
    </script>
</body>
</html>