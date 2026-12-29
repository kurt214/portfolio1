    <!-- Footer -->
    <footer class="bg-[#0a0a0a] border-t border-[#00d4aa]/10 py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10">
                <!-- Brand -->
                <div>
                    <div class="flex items-center space-x-2 mb-4">
                        <!-- Footer Logo - Round with white stroke -->
                        <div class="relative w-10 h-10 flex-shrink-0">
                            <!-- White stroke ring -->
                            <div class="absolute inset-0 rounded-full border-2 border-white/70"></div>
                            <img src="<?php echo BASE_URL; ?>/assets/images/logo.png" alt="JustYourMel Logo" class="w-10 h-10 rounded-full object-cover border-2 border-white/90">
                        </div>
                        <span class="text-white font-bold text-xl">Just<span class="text-[#00d4aa]">Your</span>Mel</span>
                    </div>
                    <p class="text-gray-400 text-sm leading-relaxed">Creating beautiful digital art for clients worldwide. Every stroke tells a story.</p>
                </div>

                <!-- Quick Links -->
                <div>
                    <h3 class="text-white font-semibold mb-4">Quick Links</h3>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="gallery.php" class="hover:text-[#00d4aa] transition flex items-center gap-2">
                            <span class="w-1 h-1 bg-[#00d4aa] rounded-full"></span>Gallery
                        </a></li>
                        <li><a href="commission.php" class="hover:text-[#00d4aa] transition flex items-center gap-2">
                            <span class="w-1 h-1 bg-[#00d4aa] rounded-full"></span>Commission
                        </a></li>
                        <li><a href="about.php" class="hover:text-[#00d4aa] transition flex items-center gap-2">
                            <span class="w-1 h-1 bg-[#00d4aa] rounded-full"></span>About
                        </a></li>
                        <li><a href="contact.php" class="hover:text-[#00d4aa] transition flex items-center gap-2">
                            <span class="w-1 h-1 bg-[#00d4aa] rounded-full"></span>Contact
                        </a></li>
                    </ul>
                </div>

                <!-- Services -->
                <div>
                    <h3 class="text-white font-semibold mb-4">Services</h3>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li class="flex items-center gap-2">
                            <span class="w-1 h-1 bg-[#00d4aa] rounded-full"></span>Character Art
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1 h-1 bg-[#00d4aa] rounded-full"></span>Illustrations
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1 h-1 bg-[#00d4aa] rounded-full"></span>Fan Art
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-1 h-1 bg-[#00d4aa] rounded-full"></span>Chibi Art
                        </li>
                    </ul>
                </div>

                <!-- Newsletter -->
                <div>
                    <h3 class="text-white font-semibold mb-4">Stay Updated</h3>
                    <p class="text-gray-400 text-sm mb-4">Get the latest updates on new artworks and commission slots.</p>
                    <form id="newsletterForm" class="flex flex-col space-y-3">
                        <div class="relative">
                            <input type="email" placeholder="Enter your email" 
                                   class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition">
                            <button type="submit" class="absolute right-1 top-1 px-4 py-2 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg hover:shadow-lg transition text-sm">
                                Subscribe
                            </button>
                        </div>
                        <p class="text-gray-500 text-xs">No spam, unsubscribe anytime.</p>
                    </form>
                </div>
            </div>

            <div class="mt-12 pt-8 border-t border-[#00d4aa]/5 text-center">
                <p class="text-gray-400 text-sm">&copy; 2026 JustYourMel. Developed by <span class="text-[#00d4aa]">Mel</span>, 2026.</p>
            </div>
        </div>
    </footer>

    <script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
</body>
</html>