<?php
require_once '../includes/config.php';

// Session was started by config.php. Redirect unauthorized users.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Check if user already has a testimonial
$stmt = $pdo->prepare("SELECT id FROM testimonials WHERE user_id = ?");
$stmt->execute([$user_id]);
$has_testimonial = $stmt->fetch();

// Check if user has any completed commissions
$stmt = $pdo->prepare("SELECT id FROM commissions WHERE client_id = ? AND status = 'completed'");
$stmt->execute([$user_id]);
$has_completed_commission = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $content = isset($_POST['content']) ? sanitize($_POST['content']) : '';
    
    if ($rating < 1 || $rating > 5) {
        $errors[] = "Please select a rating (1-5 stars)";
    }
    if (empty($content) || strlen($content) < 10) {
        $errors[] = "Please write a review (minimum 10 characters)";
    }
    
    if (empty($errors)) {
        if ($has_testimonial) {
            $errors[] = "You have already submitted a testimonial. Thank you!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO testimonials (user_id, rating, content, is_approved) VALUES (?, ?, ?, 0)");
            $stmt->execute([$user_id, $rating, $content]);
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/images/Icon.png">
    <title>Add Testimonial - JustYourMel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; }
        .input-focus:focus {
            border-color: #00d4aa !important;
            box-shadow: 0 0 0 3px rgba(0, 212, 170, 0.1) !important;
        }
        .star-btn {
            font-size: 2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #4a4a4a;
        }
        .star-btn.active {
            color: #00d4aa;
        }
        .star-btn:hover {
            transform: scale(1.2);
        }
    </style>
    <script>const BASE_URL = "<?php echo BASE_URL; ?>";</script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="pt-24 pb-12 px-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-[#111111] rounded-2xl border border-[#00d4aa]/10 p-8">
                <h1 class="text-2xl font-bold text-white mb-2">Add a Testimonial</h1>
                <p class="text-gray-400 mb-6">Share your experience with others!</p>

                <?php if($success): ?>
                    <div class="bg-green-500/10 border border-green-500/20 text-green-400 px-4 py-3 rounded-lg mb-6">
                        ✅ Thank you! Your testimonial has been submitted and is pending approval.
                    </div>
                    <div class="mt-4">
                        <a href="index.php" class="px-6 py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg transition">
                            Back to Home
                        </a>
                    </div>
                <?php elseif($has_testimonial): ?>
                    <div class="bg-yellow-500/10 border border-yellow-500/20 text-yellow-400 px-4 py-3 rounded-lg mb-6">
                        ⚠️ You have already submitted a testimonial. Thank you for your feedback!
                    </div>
                    <div class="mt-4">
                        <a href="index.php" class="px-6 py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg transition">
                            Back to Home
                        </a>
                    </div>
                <?php elseif(!$has_completed_commission): ?>
                    <div class="text-center py-8">
                        <p class="text-gray-400">You don't have any completed commissions yet.</p>
                        <a href="commission.php" class="inline-block mt-4 text-[#00d4aa] hover:text-white transition">Start a commission →</a>
                    </div>
                <?php else: ?>
                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-lg mb-6">
                            <?php foreach($errors as $error): ?>
                                <p class="text-sm">• <?php echo htmlspecialchars($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" class="space-y-6">
                        <div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">Rating</label>
                            <div class="flex gap-2" id="starContainer">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <span class="star-btn" data-value="<?php echo $i; ?>" onclick="setRating(<?php echo $i; ?>)">★</span>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="rating" id="ratingInput" value="0">
                            <p class="text-gray-500 text-sm mt-2" id="ratingText">Click a star to rate</p>
                        </div>

                        <div>
                            <label class="text-gray-300 text-sm font-medium block mb-2">Your Review</label>
                            <textarea name="content" rows="5" required 
                                      placeholder="Share your experience working with me..."
                                      class="w-full px-4 py-3 bg-white/5 border border-[#00d4aa]/10 rounded-lg text-white placeholder-gray-500 focus:outline-none focus:border-[#00d4aa] transition input-focus"></textarea>
                        </div>

                        <button type="submit" class="w-full py-3 bg-gradient-to-r from-[#00d4aa] to-[#006b5e] text-white rounded-lg font-semibold hover:shadow-lg hover:shadow-[#00d4aa]/20 transition">
                            Submit Testimonial
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        let selectedRating = 0;

        function setRating(value) {
            selectedRating = value;
            document.getElementById('ratingInput').value = value;
            
            const stars = document.querySelectorAll('.star-btn');
            stars.forEach((star, index) => {
                if (index < value) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
            
            const texts = ['', '⭐ Poor', '⭐⭐ Fair', '⭐⭐⭐ Good', '⭐⭐⭐⭐ Very Good', '⭐⭐⭐⭐⭐ Excellent'];
            document.getElementById('ratingText').textContent = texts[value] || 'Click a star to rate';
        }
    </script>
</body>
</html>