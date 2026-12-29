<?php
/**
 * Admin notification bell — include ONCE per admin page inside the sidebar or
 * top bar. Outputs the bell button + dropdown + polling JS.
 *
 * Requires BASE_URL to be defined (config.php must be loaded first).
 */
?>
<!-- Admin Notification Bell -->
<div style="position:relative;" id="adminNotifWrap">
    <button onclick="toggleAdminNotif()"
            id="adminNotifBtn"
            title="Notifications"
            style="display:flex;align-items:center;gap:8px;width:100%;
                   padding:10px 20px;background:none;border:none;cursor:pointer;
                   color:#9ca3af;transition:color .2s;text-align:left;">
        <svg style="flex-shrink:0;" width="18" height="18" fill="none" stroke="currentColor"
             stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0
                     00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159
                     c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <span style="flex:1;">Notifications</span>
        <span id="adminNotifBadge"
              style="display:none;background:#ff4757;color:#fff;font-size:10px;
                     font-weight:700;padding:1px 6px;border-radius:9999px;min-width:18px;
                     text-align:center;">0</span>
    </button>

    <!-- Dropdown panel -->
    <div id="adminNotifDropdown"
         style="display:none;position:fixed;left:260px;width:340px;
                background:#1a1a1a;border:1px solid rgba(0,212,170,.15);
                border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.7);
                z-index:9999;overflow:hidden;max-height:420px;display:none;
                flex-direction:column;">
        <!-- Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;
                    padding:12px 16px;border-bottom:1px solid rgba(0,212,170,.1);
                    background:#111;">
            <span style="color:#fff;font-weight:600;font-size:.875rem;">Notifications</span>
            <button onclick="adminMarkAllRead()"
                    style="background:none;border:none;color:#00d4aa;font-size:.75rem;
                           cursor:pointer;transition:color .2s;"
                    onmouseover="this.style.color='#fff'"
                    onmouseout="this.style.color='#00d4aa'">
                Mark all read
            </button>
        </div>
        <!-- List -->
        <div id="adminNotifList"
             style="overflow-y:auto;flex:1;max-height:340px;scrollbar-width:thin;
                    scrollbar-color:#00d4aa #111;">
            <div style="padding:24px 16px;text-align:center;color:#6b7280;font-size:.85rem;">
                Loading…
            </div>
        </div>
        <!-- Footer -->
        <div style="padding:10px 16px;border-top:1px solid rgba(0,212,170,.08);
                    text-align:center;background:#111;">
            <a href="<?php echo BASE_URL; ?>/public/admin/notifications.php"
               style="color:#00d4aa;font-size:.75rem;text-decoration:none;transition:color .2s;"
               onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#00d4aa'">
                View all notifications →
            </a>
        </div>
    </div>
</div>

<script>
(function(){
    var open = false;
    var API  = '<?php echo BASE_URL; ?>/public/api/admin_notifications.php';

    function fetchNotifs() {
        fetch(API + '?action=fetch')
            .then(function(r){ return r.json(); })
            .then(function(d){
                if (!d.success) return;
                var badge = document.getElementById('adminNotifBadge');
                if (d.count > 0) {
                    badge.textContent = d.count > 99 ? '99+' : d.count;
                    badge.style.display = 'inline-block';
                    document.getElementById('adminNotifBtn').style.color = '#00d4aa';
                } else {
                    badge.style.display = 'none';
                    document.getElementById('adminNotifBtn').style.color = '#9ca3af';
                }
                if (open) renderList(d.notifications);
            }).catch(function(){});
    }

    function renderList(items) {
        var list = document.getElementById('adminNotifList');
        if (!items || items.length === 0) {
            list.innerHTML = '<div style="padding:24px 16px;text-align:center;' +
                             'color:#6b7280;font-size:.85rem;">All caught up! 🎉</div>';
            return;
        }
        var html = '';
        items.forEach(function(n) {
            var bg    = n.is_read == 0 ? 'rgba(0,212,170,.05)' : 'transparent';
            var bar   = n.is_read == 0 ? '#00d4aa' : 'transparent';
            var fw    = n.is_read == 0 ? '600' : '400';
            var color = n.is_read == 0 ? '#fff' : '#9ca3af';
            var dest  = n.link ? n.link : '#';
            html += '<div onclick="adminMarkRead(' + n.id + ',this)"'
                  + ' style="display:flex;gap:10px;padding:12px 16px;cursor:pointer;'
                  + 'background:' + bg + ';border-left:3px solid ' + bar + ';'
                  + 'transition:background .2s;"'
                  + ' onmouseover="this.style.background=\'rgba(255,255,255,.04)\'"'
                  + ' onmouseout="this.style.background=\'' + bg + '\'">'
                  + '  <div style="flex:1;">'
                  + '    <p style="margin:0 0 2px;font-size:.8rem;font-weight:' + fw + ';color:' + color + ';">'
                  + escHtml(n.title) + '</p>'
                  + '    <p style="margin:0 0 4px;font-size:.73rem;color:#6b7280;line-height:1.4;">'
                  + escHtml(n.message) + '</p>'
                  + (n.source_username ? '<p style="margin:0;font-size:.7rem;color:#4b5563;">by ' + escHtml(n.source_username) + '</p>' : '')
                  + '  </div>'
                  + '  <span style="color:#4b5563;font-size:.7rem;white-space:nowrap;padding-top:2px;">'
                  + escHtml(n.time_ago) + '</span>'
                  + '</div>'
                  + '<div style="height:1px;background:rgba(255,255,255,.04);"></div>';
        });
        list.innerHTML = html;
    }

    function escHtml(s) {
        return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;')
                            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    window.toggleAdminNotif = function() {
        var dd = document.getElementById('adminNotifDropdown');
        open = !open;
        dd.style.display = open ? 'flex' : 'none';
        // Position below / to the right of the sidebar
        if (open) {
            var btn = document.getElementById('adminNotifBtn');
            var rect = btn.getBoundingClientRect();
            dd.style.top  = rect.top + 'px';
            fetchNotifs();
        }
    };

    window.adminMarkRead = function(id, el) {
        fetch(API, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
                     body:'action=mark_read&id=' + id })
            .then(function(){ fetchNotifs(); });
    };

    window.adminMarkAllRead = function() {
        fetch(API, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
                     body:'action=mark_all_read' })
            .then(function(){ fetchNotifs(); });
    };

    // Close on outside click
    document.addEventListener('click', function(e) {
        var wrap = document.getElementById('adminNotifWrap');
        if (wrap && !wrap.contains(e.target) && open) {
            document.getElementById('adminNotifDropdown').style.display = 'none';
            open = false;
        }
    });

    // Poll every 30s
    fetchNotifs();
    setInterval(fetchNotifs, 30000);
})();
</script>
