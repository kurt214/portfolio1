// Mobile Menu Toggle
document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    
    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', function() {
            mobileMenu.classList.toggle('hidden');
        });
    }

    // Theme Toggle
    const themeToggle = document.getElementById('themeToggle');
    let isDark = true;
    
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            isDark = !isDark;
            // Simple toggle - you can expand this later
            document.body.style.background = isDark ? '#0a0a0f' : '#ffffff';
            document.body.style.color = isDark ? '#ffffff' : '#000000';
        });
    }

    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Newsletter Form
    const newsletterForm = document.getElementById('newsletterForm');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            if (email) {
                alert('Thank you for subscribing! You\'ll receive our updates.');
                this.reset();
            }
        });
    }

    // Commission Form - Price Calculator
    const serviceSelect = document.getElementById('serviceType');
    const packageSelect = document.getElementById('packageType');
    const priceDisplay = document.getElementById('estimatedPrice');
    
    if (serviceSelect && packageSelect && priceDisplay) {
        const prices = {
            character: { standard: 50, premium: 100, custom: 150 },
            illustration: { standard: 80, premium: 150, custom: 200 },
            chibi: { standard: 30, premium: 60, custom: 90 }
        };
        
        function updatePrice() {
            const service = serviceSelect.value;
            const packageType = packageSelect.value;
            const price = prices[service]?.[packageType] || 0;
            priceDisplay.textContent = '$' + price;
        }
        
        serviceSelect.addEventListener('change', updatePrice);
        packageSelect.addEventListener('change', updatePrice);
        updatePrice();
    }

    // Gallery - Category Filter
    const categoryButtons = document.querySelectorAll('.category-filter');
    const galleryItems = document.querySelectorAll('.gallery-item');
    
    categoryButtons.forEach(button => {
        button.addEventListener('click', function() {
            const category = this.dataset.category;
            
            // Update active button
            categoryButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Filter items
            galleryItems.forEach(item => {
                if (category === 'all' || item.dataset.category === category) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });
});