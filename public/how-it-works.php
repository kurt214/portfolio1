<?php
require_once '../includes/config.php';
include '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>How It Works — JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:#0a0a0a; }

        /* Fade-in on scroll */
        .reveal { opacity:0; transform:translateY(28px); transition:opacity .6s ease, transform .6s ease; }
        .reveal.visible { opacity:1; transform:none; }

        /* Section cards */
        .section-card {
            background:#111111;
            border:1px solid rgba(0,212,170,.1);
            border-radius:20px;
            padding:40px;
        }
        @media(max-width:640px){ .section-card{ padding:24px; } }

        /* Warning box */
        .warn-box {
            background:rgba(255,71,87,.07);
            border:1.5px solid rgba(255,71,87,.3);
            border-radius:14px;
            padding:20px 24px;
        }

        /* Info box */
        .info-box {
            background:rgba(0,212,170,.06);
            border:1.5px solid rgba(0,212,170,.2);
            border-radius:14px;
            padding:20px 24px;
        }

        /* Rule bullet */
        .rule-item {
            display:flex;
            align-items:flex-start;
            gap:14px;
            padding:14px 0;
            border-bottom:1px solid rgba(255,255,255,.04);
        }
        .rule-item:last-child { border-bottom:none; }
        .rule-icon {
            width:36px; height:36px; flex-shrink:0;
            background:rgba(0,212,170,.1);
            border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            font-size:16px;
        }

        /* Step timeline */
        .timeline { position:relative; }
        .timeline::before {
            content:'';
            position:absolute;
            left:22px; top:0; bottom:0;
            width:2px;
            background:linear-gradient(to bottom,#00d4aa,#006b5e55);
        }
        @media(min-width:768px){
            .timeline::before{ left:50%; transform:translateX(-50%); }
        }
        .step-item {
            position:relative;
            padding-left:64px;
            padding-bottom:36px;
        }
        @media(min-width:768px){
            .step-item { padding-left:0; display:grid; grid-template-columns:1fr 56px 1fr; gap:0 20px; align-items:start; }
            .step-item.odd  .step-content { grid-column:1; text-align:right; }
            .step-item.even .step-content { grid-column:3; }
            .step-item.odd  .step-connector  { grid-column:2; }
            .step-item.even .step-connector  { grid-column:2; }
            .step-item.odd  .step-spacer     { grid-column:3; }
            .step-item.even .step-spacer     { grid-column:1; }
        }
        .step-number {
            width:44px; height:44px; border-radius:50%;
            background:linear-gradient(135deg,#00d4aa,#006b5e);
            display:flex; align-items:center; justify-content:center;
            font-weight:800; color:#fff; font-size:1rem;
            position:absolute; left:0; top:0;
            box-shadow:0 0 0 4px rgba(0,212,170,.15);
            flex-shrink:0;
        }
        @media(min-width:768px){
            .step-number { position:static; margin:0 auto; }
        }
        .step-card {
            background:#1a1a1a;
            border:1px solid rgba(0,212,170,.08);
            border-radius:14px;
            padding:18px 20px;
            transition:border-color .25s;
        }
        .step-card:hover { border-color:rgba(0,212,170,.3); }

        /* Referral badge */
        .ref-rule {
            display:flex; align-items:flex-start; gap:12px;
            padding:12px 16px;
            background:rgba(255,255,255,.03);
            border-radius:10px;
            margin-bottom:8px;
        }
        .ref-rule:last-child{ margin-bottom:0; }
        .ref-num {
            width:26px; height:26px; flex-shrink:0;
            background:rgba(0,212,170,.12);
            border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            font-size:.75rem; font-weight:700; color:#00d4aa;
        }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<!-- PAGE HEADER -->
<section class="pt-28 pb-12 bg-[#0a0a0a] border-b border-[#00d4aa]/10">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-block px-4 py-1.5 bg-[#00d4aa]/10 border border-[#00d4aa]/20 rounded-full text-[#00d4aa] text-sm font-semibold mb-4">📖 Client Guide</span>
        <h1 class="text-4xl sm:text-5xl font-bold text-white mb-4">How It Works</h1>
        <p class="text-gray-400 text-lg max-w-2xl mx-auto">Everything you need to know before placing a commission — rules, referrals, and the step-by-step ordering process.</p>
    </div>
</section>

<main class="py-16 bg-[#0a0a0a]">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">

        <!-- ── WELCOME ─────────────────────────────────────────────────────── -->
        <div class="section-card reveal">
            <div class="flex items-center gap-3 mb-4">
                <span class="text-3xl">👋</span>
                <h2 class="text-2xl font-bold text-white">Welcome</h2>
            </div>
            <p class="text-gray-300 leading-relaxed text-base">
                Thank you for considering commissioning my artwork! This page explains everything you need to know before placing a commission —
                including the commission rules, the referral system, and the complete step-by-step ordering process.
                <strong class="text-white"> Please read everything carefully before submitting your commission request.</strong>
            </p>
            <div class="flex flex-wrap gap-3 mt-6">
                <a href="commission.php"
                   class="inline-flex items-center gap-2 px-5 py-2.5 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-full text-sm font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition">
                    🎨 Place a Commission
                </a>
                <a href="gallery.php"
                   class="inline-flex items-center gap-2 px-5 py-2.5 border border-[#00d4aa]/30 text-[#00d4aa] rounded-full text-sm font-semibold hover:bg-[#00d4aa]/10 transition">
                    🖼 View Gallery
                </a>
            </div>
        </div>

        <!-- ── COMMISSION RULES ────────────────────────────────────────────── -->
        <div class="section-card reveal">
            <div class="flex items-center gap-3 mb-6">
                <span class="text-3xl">📋</span>
                <h2 class="text-2xl font-bold text-white">Commission Rules</h2>
            </div>

            <!-- PayPal warning -->
            <div class="warn-box mb-7">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">⚠️</span>
                    <div>
                        <p class="text-[#ff4757] font-bold text-base">ONLY PAYPAL PAYMENT IS ACCEPTED</p>
                        <p class="text-gray-400 text-sm mt-0.5">No other payment methods are accepted at this time.</p>
                    </div>
                </div>
            </div>

            <div class="divide-y divide-white/5">
                <?php
                $rules = [
                    ['🎨', 'Art Style', 'Please check my previous artworks before commissioning so you understand my art style.'],
                    ['📝', 'Clear Descriptions', 'When commissioning, provide clear descriptions and complete information about your request.'],
                    ['🖼', 'Reference Images', 'Please include proper reference images whenever possible to help me understand your vision.'],
                    ['🤝', 'Be Respectful', 'Be patient and respectful throughout the commission process.'],
                    ['💬', 'Special Commissions', 'For custom, private, commercial, or other special commission types, please contact me first on Discord: <strong class="text-[#5865F2]">justyourmel</strong>'],
                    ['🙏', 'Respect the Artist', 'Please respect the artist and the creative process at all times.'],
                    ['✏️', 'Revisions', 'Small revisions are acceptable, but major revisions after work has begun may require additional charges.'],
                    ['💳', 'Payment Terms', 'To avoid scams, commissions require a <strong class="text-white">50% upfront payment</strong> and the remaining <strong class="text-white">50% before receiving the final artwork</strong>.'],
                    ['🔒', 'No Refunds', 'No refunds will be given once the sketch has been completed.'],
                ];
                foreach ($rules as [$icon, $label, $desc]):
                ?>
                <div class="rule-item">
                    <div class="rule-icon"><?php echo $icon; ?></div>
                    <div>
                        <p class="text-white font-semibold text-sm"><?php echo $label; ?></p>
                        <p class="text-gray-400 text-sm mt-0.5 leading-relaxed"><?php echo $desc; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Discord requirement -->
            <div class="info-box mt-7">
                <div class="flex items-start gap-3">
                    <span class="text-2xl mt-0.5">💬</span>
                    <div>
                        <p class="text-[#00d4aa] font-bold text-sm mb-2">Discord Is Required</p>
                        <p class="text-gray-300 text-sm leading-relaxed">When submitting a commission you <strong class="text-white">must provide your Discord username</strong>. Discord will be used for:</p>
                        <ul class="mt-3 space-y-1.5">
                            <?php foreach (['Commission acceptance','Questions and clarifications','Progress updates','Extra service discussions','Payment communication'] as $item): ?>
                            <li class="flex items-center gap-2 text-gray-400 text-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#00d4aa] flex-shrink-0"></span>
                                <?php echo $item; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="text-gray-500 text-xs mt-3">I will only contact you if your commission has been accepted.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── REFERRAL SYSTEM ─────────────────────────────────────────────── -->
        <div class="section-card reveal">
            <div class="flex items-center gap-3 mb-6">
                <span class="text-3xl">🎟</span>
                <h2 class="text-2xl font-bold text-white">Referral System</h2>
            </div>
            <p class="text-gray-400 text-sm mb-6 leading-relaxed">
                Earn discount rewards by referring new clients to commission my artwork.
                Here's how the referral system works:
            </p>

            <?php
            $ref_rules = [
                ['🔒', 'Unlock Requirement', 'You must reach <strong class="text-white">$40 Total Spent</strong> on completed commissions before your referral code is unlocked.'],
                ['⏳', 'Total Spent Counter', 'Your Total Spent only increases after a commission is marked as <strong class="text-[#00b894]">Completed</strong> by the artist.'],
                ['🆕', 'New Clients Only', 'You may refer new clients only. Existing clients who have already completed a commission cannot be referred.'],
                ['♾️', 'Unlimited Referrals', 'You can refer unlimited new clients — there is no cap on how many people you refer.'],
                ['💰', 'Reward', 'When someone you referred successfully places a commission, you receive a <strong class="text-[#00d4aa]">$5 Referral Discount</strong>.'],
                ['🚫', 'No Discount for Referred', 'The referred client does not receive any discount — only the referrer is rewarded.'],
                ['1️⃣', 'No Stacking', 'Referral discounts cannot stack. Only <strong class="text-white">one $5 referral discount</strong> can be applied per commission.'],
            ];
            foreach ($ref_rules as [$num, $label, $desc]):
            ?>
            <div class="ref-rule">
                <div class="ref-num"><?php echo $num; ?></div>
                <div>
                    <p class="text-white font-semibold text-sm"><?php echo $label; ?></p>
                    <p class="text-gray-400 text-sm mt-0.5 leading-relaxed"><?php echo $desc; ?></p>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="warn-box mt-6">
                <p class="text-[#fdcb6e] font-semibold text-sm mb-1">📌 Important Reminder</p>
                <p class="text-gray-400 text-sm">Your referral discount is visible in the receipt panel on the commission page. Press <strong class="text-white">"Use Referral Discount"</strong> before placing your order to apply it.</p>
            </div>
        </div>

        <!-- ── HOW TO COMMISSION ───────────────────────────────────────────── -->
        <div class="section-card reveal">
            <div class="flex items-center gap-3 mb-8">
                <span class="text-3xl">🗺️</span>
                <h2 class="text-2xl font-bold text-white">How to Commission</h2>
            </div>

            <?php
            $steps = [
                ['Go to the Commission Page', 'Navigate to the <a href="commission.php" class="text-[#00d4aa] hover:text-white transition underline underline-offset-2">Commission page</a> from the navigation menu.', null],
                ['Enter Your Client Name', 'Type in your name or username as you\'d like to be addressed.', null],
                ['Choose Your Commission Style', 'Select from Sketch ($10), Flat Color ($14), Rendered ($18), or Chibi ($10).', null],
                ['Choose the Commission Type', 'Select Headshot (+$0), Halfbody (+$3), or Fullbody (+$5). <em class="text-gray-500">Not available for Chibi.</em>', null],
                ['Select Number of Characters', 'Choose how many characters you want (maximum 5). Additional characters cost extra depending on style.', null],
                ['Choose Background', 'Select No Background (+$0) or Yes Background (+$5).', null],
                ['Write a Detailed Description', 'Describe your commission thoroughly — character appearance, outfit, pose, expression, mood, colors, and any references.', '⚠️ Please provide a clear and understandable description to avoid misunderstandings.'],
                ['Enter Your Discord Username', 'This is required. I will contact you on Discord for updates, questions, and payment.', null],
                ['Upload Reference Images', 'Upload reference images to help me understand your vision (up to 10 images, max 5 MB each).', '💡 If you have an available referral discount, press "Use Referral Discount" in the receipt panel before placing your order.'],
                ['Review & Place Order', 'Check your receipt summary carefully, then click <strong class="text-white">Place Order</strong>. A confirmation dialog will appear — review everything before confirming.', null],
                ['Screenshot Your Ticket', 'After submission, <strong class="text-white">screenshot your ticket</strong> as proof of your queue position. Keep it safe!', null],
                ['Monitor Your Discord', 'Frequently check your Discord for updates, questions, payment requests, and commission acceptance notifications from me.', null],
            ];
            ?>
            <div class="space-y-5">
                <?php foreach ($steps as $i => [$title, $desc, $note]): ?>
                <div class="flex gap-4 reveal" style="transition-delay:<?php echo $i * 40; ?>ms">
                    <!-- Number -->
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-gradient-to-br from-[#00d4aa] to-[#006b5e] flex items-center justify-center font-bold text-white text-sm shadow-lg shadow-[#00d4aa]/20">
                        <?php echo $i + 1; ?>
                    </div>
                    <!-- Content -->
                    <div class="flex-1 pb-5 border-b border-white/5 last:border-0">
                        <p class="text-white font-semibold text-base mb-1"><?php echo $title; ?></p>
                        <p class="text-gray-400 text-sm leading-relaxed"><?php echo $desc; ?></p>
                        <?php if ($note): ?>
                        <div class="mt-3 px-4 py-2.5 rounded-xl <?php echo str_starts_with($note,'⚠') ? 'bg-[#ff4757]/8 border border-[#ff4757]/20 text-[#ff4757]' : 'bg-[#00d4aa]/6 border border-[#00d4aa]/15 text-[#00d4aa]'; ?> text-sm font-medium">
                            <?php echo $note; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── CTA ────────────────────────────────────────────────────────── -->
        <div class="reveal text-center py-8">
            <p class="text-gray-400 mb-6 text-base">Ready to get started? Place your commission now!</p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="commission.php"
                   class="px-8 py-4 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-full font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition transform hover:scale-105 inline-flex items-center gap-2">
                    🎨 Start a Commission
                </a>
                <a href="gallery.php"
                   class="px-8 py-4 border-2 border-[#00d4aa]/30 text-white rounded-full font-semibold hover:bg-[#00d4aa]/10 hover:border-[#00d4aa] transition">
                    View Gallery
                </a>
            </div>
        </div>

    </div>
</main>

<?php include '../includes/footer.php'; ?>

<script>
// Intersection Observer for reveal animations
(function(){
    var els = document.querySelectorAll('.reveal');
    if (!els.length) return;
    var io = new IntersectionObserver(function(entries){
        entries.forEach(function(e){
            if(e.isIntersecting){ e.target.classList.add('visible'); io.unobserve(e.target); }
        });
    }, { threshold: 0.1 });
    els.forEach(function(el){ io.observe(el); });
})();
</script>
</body>
</html>
