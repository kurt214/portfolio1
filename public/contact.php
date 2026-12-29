<?php
require_once '../includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>Contact - ArtStudio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        .social-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .social-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 212, 170, 0.1);
        }
        .social-icon {
            transition: all 0.3s ease;
        }
        .social-card:hover .social-icon {
            transform: scale(1.1);
        }
        .contact-item {
            transition: all 0.3s ease;
        }
        .contact-item:hover {
            background: rgba(0, 212, 170, 0.05);
            border-color: rgba(0, 212, 170, 0.2);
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
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-[#0a0a0a] font-['Inter']">
    <?php include '../includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="relative pt-32 pb-16 overflow-hidden">
        <div class="absolute inset-0">
            <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-[#00d4aa] rounded-full filter blur-3xl opacity-5"></div>
            <div class="absolute bottom-0 left-0 w-[500px] h-[500px] bg-[#006b5e] rounded-full filter blur-3xl opacity-5"></div>
        </div>
        
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="fade-in">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Connect</span>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold text-white mt-2 mb-4">
                    Let's <span class="bg-gradient-to-r from-[#00d4aa] to-[#006b5e] bg-clip-text text-transparent">Connect</span>
                </h1>
                <p class="text-xl text-gray-400 max-w-2xl mx-auto">
                    Follow me on social media for daily art updates, or reach out directly for commissions and collaborations.
                </p>
            </div>
        </div>
    </section>

    <!-- Social Media Section -->
    <section class="py-12 bg-[#0a0a0a]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Follow Me</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Social Media</h2>
                <p class="text-gray-400 mt-2">Please consider following and supporting my art journey!</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- YouTube -->
                <a href="https://www.youtube.com/@just_mel8229" target="_blank" 
                   class="social-card bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/5 hover:border-[#FF0000]/40 group">
                    <div class="flex items-center gap-4">
                        <div class="social-icon w-16 h-16 rounded-full bg-[#FF0000]/10 flex items-center justify-center text-3xl group-hover:bg-[#FF0000]/20 transition">
                            ▶️
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-lg">YouTube</h3>
                            <p class="text-gray-400 text-sm">@just_mel8229</p>
                            <span class="text-xs text-[#00d4aa]">107 Subscribers</span>
                        </div>
                    </div>
                    <div class="mt-4 text-gray-400 text-sm">
                        Watch my art videos and tutorials
                    </div>
                </a>

                <!-- TikTok -->
                <a href="https://www.tiktok.com/@just_your_mel" target="_blank" 
                   class="social-card bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/5 hover:border-[#00f2ea]/40 group">
                    <div class="flex items-center gap-4">
                        <div class="social-icon w-16 h-16 rounded-full bg-[#00f2ea]/10 flex items-center justify-center text-3xl group-hover:bg-[#00f2ea]/20 transition">
                            🎵
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-lg">TikTok</h3>
                            <p class="text-gray-400 text-sm">@just_your_mel</p>
                            <span class="text-xs text-[#00d4aa]">Art & Creative Content</span>
                        </div>
                    </div>
                    <div class="mt-4 text-gray-400 text-sm">
                        Short art videos and process reels
                    </div>
                </a>

                <!-- Instagram -->
                <a href="https://www.instagram.com/justyourmel27/" target="_blank" 
                   class="social-card bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/5 hover:border-[#E4405F]/40 group">
                    <div class="flex items-center gap-4">
                        <div class="social-icon w-16 h-16 rounded-full bg-[#E4405F]/10 flex items-center justify-center text-3xl group-hover:bg-[#E4405F]/20 transition">
                            📸
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-lg">Instagram</h3>
                            <p class="text-gray-400 text-sm">@justyourmel27</p>
                            <span class="text-xs text-[#00d4aa]">Art Portfolio</span>
                        </div>
                    </div>
                    <div class="mt-4 text-gray-400 text-sm">
                        Daily art posts and behind-the-scenes
                    </div>
                </a>

                <!-- DeviantArt -->
                <a href="https://www.deviantart.com/spherekillerz" target="_blank" 
                   class="social-card bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/5 hover:border-[#05CC47]/40 group">
                    <div class="flex items-center gap-4">
                        <div class="social-icon w-16 h-16 rounded-full bg-[#05CC47]/10 flex items-center justify-center text-3xl group-hover:bg-[#05CC47]/20 transition">
                            🎨
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-lg">DeviantArt</h3>
                            <p class="text-gray-400 text-sm">@spherekillerz</p>
                            <span class="text-xs text-[#00d4aa]">Art Gallery</span>
                        </div>
                    </div>
                    <div class="mt-4 text-gray-400 text-sm">
                        Full portfolio and high-res artwork
                    </div>
                </a>

                <!-- Twitch -->
                <a href="https://www.twitch.tv/just_your_mel" target="_blank" 
                   class="social-card bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/5 hover:border-[#9146FF]/40 group">
                    <div class="flex items-center gap-4">
                        <div class="social-icon w-16 h-16 rounded-full bg-[#9146FF]/10 flex items-center justify-center text-3xl group-hover:bg-[#9146FF]/20 transition">
                            🎮
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-lg">Twitch</h3>
                            <p class="text-gray-400 text-sm">@just_your_mel</p>
                            <span class="text-xs text-[#00d4aa]">Live Art Streams</span>
                        </div>
                    </div>
                    <div class="mt-4 text-gray-400 text-sm">
                        Watch me create art live!
                    </div>
                </a>

                <!-- Coming Soon - Facebook -->
                <div class="social-card bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/5 opacity-60">
                    <div class="flex items-center gap-4">
                        <div class="social-icon w-16 h-16 rounded-full bg-[#1877F2]/10 flex items-center justify-center text-3xl">
                            👍
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-lg">Facebook</h3>
                            <p class="text-gray-400 text-sm">Coming Soon</p>
                            <span class="text-xs text-gray-500">Page in development</span>
                        </div>
                    </div>
                    <div class="mt-4 text-gray-500 text-sm">
                        Official art page coming soon
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Direct Contact Section -->
    <section class="py-16 bg-[#0a0a0a] border-t border-[#00d4aa]/5">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Contact</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2">Direct Contact</h2>
                <p class="text-gray-400 mt-2">Reach out to me directly for commissions or inquiries</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Discord -->
                <div class="contact-item bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/5 hover:border-[#5865F2]/40 transition">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-full bg-[#5865F2]/10 flex items-center justify-center text-2xl">
                            💬
                        </div>
                        <div>
                            <p class="text-gray-400 text-sm">Discord</p>
                            <p class="text-white font-semibold text-lg">justyourmel</p>
                            <span class="text-xs text-[#00d4aa]">Fastest response</span>
                        </div>
                    </div>
                    <div class="mt-4 flex gap-2">
                        <button onclick="copyDiscord.call(this)" class="px-4 py-2 bg-[#5865F2] text-white rounded-lg text-sm font-semibold hover:bg-[#4752C4] transition">
                            Copy Username
                        </button>
                        <a href="https://discord.com/users/justyourmel" target="_blank" 
                           class="px-4 py-2 bg-white/5 text-gray-300 rounded-lg text-sm hover:bg-white/10 transition">
                            Open Discord
                        </a>
                    </div>
                </div>

                <!-- Email -->
                <div class="contact-item bg-[#111111] rounded-2xl p-6 border border-[#00d4aa]/5 hover:border-[#00d4aa]/20 transition">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-full bg-[#00d4aa]/10 flex items-center justify-center text-2xl">
                            ✉️
                        </div>
                        <div>
                            <p class="text-gray-400 text-sm">Email</p>
                            <p class="text-white font-semibold text-lg">kurtcalvinbiclar1@gmail.com</p>
                            <span class="text-xs text-[#00d4aa]">For business inquiries</span>
                        </div>
                    </div>
                    <div class="mt-4 flex gap-2">
                        <a href="mailto:kurtcalvinbiclar1@gmail.com" 
                           class="px-4 py-2 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg text-sm font-semibold hover:shadow-lg transition">
                            Send Email
                        </a>
                    </div>
                </div>
            </div>

            <!-- Commission CTA -->
            <div class="mt-8 bg-gradient-to-r from-[#00d4aa]/10 to-[#006b5e]/10 rounded-2xl p-8 border border-[#00d4aa]/10 text-center">
                <h3 class="text-white font-bold text-xl mb-2">Want to Commission Art?</h3>
                <p class="text-gray-400 mb-4">Fill out the commission form and I'll get back to you within 24 hours!</p>
                <a href="commission.php" class="inline-block px-8 py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-full font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-105">
                    Start a Commission
                </a>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 relative overflow-hidden border-t border-[#00d4aa]/5">
        <div class="absolute inset-0 bg-gradient-to-r from-[#00d4aa]/5 to-[#006b5e]/5"></div>
        <div class="absolute top-0 right-0 w-96 h-96 bg-[#00d4aa]/5 rounded-full filter blur-3xl"></div>
        <div class="absolute bottom-0 left-0 w-96 h-96 bg-[#006b5e]/5 rounded-full filter blur-3xl"></div>
        
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="text-[#00d4aa] text-sm font-semibold uppercase tracking-wider">✦ Stay Connected</span>
            <h2 class="text-3xl sm:text-4xl font-bold text-white mt-2 mb-4">Let's Create Something Amazing</h2>
            <p class="text-xl text-gray-400 mb-8">Follow me on social media for daily art, or reach out for commissions!</p>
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
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>

    <script>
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
        // COPY DISCORD USERNAME
        // ============================================
        function copyDiscord() {
            const username = 'justyourmel';
            const copyBtn = this;
            navigator.clipboard.writeText(username).then(() => {
                const originalText = copyBtn.textContent;
                copyBtn.textContent = '✅ Copied!';
                copyBtn.style.background = '#00d4aa';
                copyBtn.style.color = '#000';
                setTimeout(() => {
                    copyBtn.textContent = originalText;
                    copyBtn.style.background = '#5865F2';
                    copyBtn.style.color = '#fff';
                }, 2000);
            });
        }

        // ============================================
        // EVENT LISTENERS
        // ============================================
        window.addEventListener('scroll', fadeInOnScroll);
        window.addEventListener('load', () => {
            setTimeout(fadeInOnScroll, 300);
        });
    </script>
</body>
</html>