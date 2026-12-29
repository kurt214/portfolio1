<?php
// Session is already started by includes/config.php, which every page
// that includes this header has required. Nothing to do here.
//
// This partial renders ONLY the <nav> bar.
// Each page must emit its own <!DOCTYPE>/<html>/<head>/<body> first.
// All nav CSS lives in assets/css/style.css.
//
// Every including page's <head> should contain:
//   <script src="https://cdn.tailwindcss.com"></script>
//   <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
//   <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
?>
<!-- Navigation -->
    <nav class="fixed w-full z-50 bg-[#0a0a0a]/95 backdrop-blur-lg border-b border-[#00d4aa]/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center h-16 gap-6">

                <!-- LEFT: Logo — hard left, no shrink -->
                <a href="index.php" class="logo-link flex items-center gap-3 group flex-shrink-0">
                    <div class="logo-wrapper">
                        <div class="logo-glow"></div>
                        <div class="logo-ring pulse"></div>
                        <img src="<?php echo BASE_URL; ?>/assets/images/logo.png" alt="JustYourMel Logo" class="logo-img">
                    </div>
                    <span class="logo-text">
                        <span class="normal">Just</span><span class="highlight">Your</span><span class="normal">Mel</span>
                    </span>
                </a>

                <!-- CENTER: Nav links — flex-1 so they fill available space, centered -->
                <div class="hidden md:flex items-center justify-center gap-6 flex-1 text-sm">
                    <a href="gallery.php"      class="text-gray-400 hover:text-[#00d4aa] transition whitespace-nowrap">Gallery</a>
                    <a href="commission.php"   class="text-gray-400 hover:text-[#00d4aa] transition whitespace-nowrap">Commission</a>
                    <a href="how-it-works.php" class="text-gray-400 hover:text-[#00d4aa] transition whitespace-nowrap">How It Works</a>
                    <a href="about.php"        class="text-gray-400 hover:text-[#00d4aa] transition whitespace-nowrap">About</a>
                    <a href="contact.php"      class="text-gray-400 hover:text-[#00d4aa] transition whitespace-nowrap">Contact</a>
                    <a href="ticket.php"       class="text-gray-400 hover:text-[#00d4aa] transition whitespace-nowrap">Queue</a>
                </div>

                <!-- RIGHT: User actions — hard right, no shrink -->
                <div class="flex items-center gap-3 flex-shrink-0 ml-auto">
                    <?php if(isset($_SESSION['user_id']) && isset($_SESSION['username'])): ?>

                        <!-- Notification Bell -->
                        <div class="relative" id="notifContainer">
                            <button id="notifBtn" onclick="toggleNotifDropdown()"
                                    class="relative w-9 h-9 flex items-center justify-center text-gray-400 hover:text-[#00d4aa] transition rounded-full hover:bg-white/5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                <span id="notifBadge"
                                      class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-[#ff4757] text-white text-[10px] font-bold rounded-full flex items-center justify-center hidden">0</span>
                            </button>
                            <!-- Dropdown -->
                            <div id="notifDropdown"
                                 class="hidden absolute right-0 top-11 w-80 bg-[#111111] border border-[#00d4aa]/15 rounded-2xl shadow-2xl z-50 overflow-hidden">
                                <div class="flex items-center justify-between px-4 py-3 border-b border-[#00d4aa]/10">
                                    <span class="text-white font-semibold text-sm">Notifications</span>
                                    <button onclick="markAllRead()" class="text-[#00d4aa] text-xs hover:text-white transition">Mark all read</button>
                                </div>
                                <div id="notifList" class="max-h-80 overflow-y-auto">
                                    <div class="px-4 py-6 text-center text-gray-500 text-sm">Loading…</div>
                                </div>
                                <div class="px-4 py-2.5 border-t border-[#00d4aa]/10 text-center">
                                    <a href="commissions.php" class="text-[#00d4aa] text-xs hover:text-white transition">View all commissions →</a>
                                </div>
                            </div>
                        </div>

                        <!-- Welcome pill -->
                        <div class="welcome-circle">
                            <div class="welcome-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?></div>
                            <span class="welcome-text hidden lg:inline">Welcome,</span>
                            <span class="welcome-username"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            <span class="status-dot"></span>
                        </div>

                        <a href="dashboard.php" class="text-gray-400 hover:text-[#00d4aa] transition text-sm whitespace-nowrap">Dashboard</a>
                        <a href="logout.php"    class="px-3 py-1.5 bg-red-500/10 text-red-400 hover:text-red-300 rounded-full hover:bg-red-500/20 transition text-sm">Logout</a>

                    <?php else: ?>
                        <a href="login.php"    class="text-gray-400 hover:text-[#00d4aa] transition text-sm">Login</a>
                        <a href="register.php" class="px-4 py-2 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-full hover:shadow-lg hover:shadow-[#00d4aa]/20 transition text-sm font-medium whitespace-nowrap">Sign Up</a>
                    <?php endif; ?>

                    <!-- Mobile menu toggle -->
                    <button id="mobileMenuBtn" class="md:hidden text-gray-400 hover:text-[#00d4aa] transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div id="mobileMenu" class="hidden md:hidden py-4 border-t border-[#00d4aa]/10">
                <div class="flex flex-col space-y-3 text-sm">
                    <a href="gallery.php"      class="text-gray-400 hover:text-[#00d4aa] transition">Gallery</a>
                    <a href="commission.php"   class="text-gray-400 hover:text-[#00d4aa] transition">Commission</a>
                    <a href="how-it-works.php" class="text-gray-400 hover:text-[#00d4aa] transition">How It Works</a>
                    <a href="about.php"        class="text-gray-400 hover:text-[#00d4aa] transition">About</a>
                    <a href="contact.php"      class="text-gray-400 hover:text-[#00d4aa] transition">Contact</a>
                    <a href="ticket.php"       class="text-gray-400 hover:text-[#00d4aa] transition">Queue</a>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="dashboard.php" class="text-gray-400 hover:text-[#00d4aa] transition">Dashboard</a>
                        <a href="logout.php"    class="text-red-400 hover:text-red-300 transition">Logout</a>
                    <?php else: ?>
                        <a href="login.php"    class="text-gray-400 hover:text-[#00d4aa] transition">Login</a>
                        <a href="register.php" class="text-[#00d4aa] hover:text-white transition">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

<?php if(isset($_SESSION['user_id'])): ?>
<script>
(function(){
    var isOpen = false;

    // ── Fetch & render notifications ─────────────────────────────────────────
    function fetchNotifs() {
        fetch(BASE_URL + '/public/api/notifications.php?action=fetch')
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (!data.success) return;

                // Badge
                var badge = document.getElementById('notifBadge');
                if (data.count > 0) {
                    badge.textContent = data.count > 9 ? '9+' : data.count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }

                // List
                var list  = document.getElementById('notifList');
                if (!list) return;
                if (data.notifications.length === 0) {
                    list.innerHTML = '<div class="px-4 py-8 text-center text-gray-500 text-sm">You\'re all caught up! 🎉</div>';
                    return;
                }

                var html = '';
                data.notifications.forEach(function(n) {
                    var unreadCls = n.is_read == 0
                        ? 'background:rgba(0,212,170,0.05); border-left:3px solid #00d4aa;'
                        : 'border-left:3px solid transparent;';
                    html += '<div onclick="markRead('+n.id+',this)" style="'+unreadCls+' cursor:pointer; padding:12px 16px; transition:background .2s;" class="hover:bg-white/5">'
                          +   '<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">'
                          +     '<div style="flex:1;">'
                          +       '<p style="color:'+(n.is_read==0?'#fff':'#9ca3af')+'; font-size:0.8rem; font-weight:'+(n.is_read==0?'600':'400')+';">'+escHtml(n.title)+'</p>'
                          +       '<p style="color:#6b7280; font-size:0.75rem; margin-top:2px; line-height:1.4;">'+escHtml(n.message)+'</p>'
                          +     '</div>'
                          +     '<span style="color:#4b5563; font-size:0.7rem; white-space:nowrap; margin-top:1px;">'+n.time_ago+'</span>'
                          +   '</div>'
                          + '</div>'
                          + '<div style="height:1px; background:rgba(255,255,255,0.04);"></div>';
                });
                list.innerHTML = html;
            })
            .catch(function(){});
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ── Toggle dropdown ────────────────────────────────────────────────────────
    window.toggleNotifDropdown = function() {
        var dd = document.getElementById('notifDropdown');
        isOpen = !isOpen;
        dd.classList.toggle('hidden', !isOpen);
        if (isOpen) fetchNotifs();
    };

    // ── Mark one read ──────────────────────────────────────────────────────────
    window.markRead = function(id, el) {
        fetch(BASE_URL + '/public/api/notifications.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'action=mark_read&id=' + id
        }).then(function(){ fetchNotifs(); });
    };

    // ── Mark all read ──────────────────────────────────────────────────────────
    window.markAllRead = function() {
        fetch(BASE_URL + '/public/api/notifications.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'action=mark_all_read'
        }).then(function(){ fetchNotifs(); });
    };

    // ── Close on outside click ─────────────────────────────────────────────────
    document.addEventListener('click', function(e) {
        var container = document.getElementById('notifContainer');
        if (container && !container.contains(e.target) && isOpen) {
            document.getElementById('notifDropdown').classList.add('hidden');
            isOpen = false;
        }
    });

    // ── Poll every 30s for new notifications ───────────────────────────────────
    fetchNotifs();
    setInterval(fetchNotifs, 30000);
})();
</script>
<?php endif; ?>
