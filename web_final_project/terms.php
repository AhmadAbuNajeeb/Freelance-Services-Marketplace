<?php

session_start();
require_once 'db.php.inc';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>


<a href="#main-content" class="skip-link">Skip to main content</a>


<header class="header">
    <div class="logo">
        <a href="index.php">Freelance Marketplace</a>
    </div>
    
    <div class="user-controls">
        <?php if (isset($_SESSION['user'])): ?>
            <a href="profile.php" class="profile-card <?= strtolower($_SESSION['user']['role']) ?>">
                <img src="<?= htmlspecialchars($_SESSION['user']['photo'] ?: 'images/default-avatar.svg') ?>" alt="Profile">
                <span><?= htmlspecialchars($_SESSION['user']['name']) ?></span>
            </a>
            <?php if ($_SESSION['user']['role'] === 'Client'): ?>
                <a href="cart.php" class="cart-icon">
                    🛒
                    <?php if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                        <span class="cart-badge"><?= count($_SESSION['cart']) ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <a href="logout.php" class="logout">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-secondary">Login</a>
            <a href="register.php" class="btn btn-primary">Sign Up</a>
        <?php endif; ?>
    </div>
</header>

<div class="main-container">
    
    <nav class="sidebar">
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="services.php">Browse Services</a></li>
            <?php if (isset($_SESSION['user'])): ?>
                <?php if ($_SESSION['user']['role'] === 'Client'): ?>
                    <li><a href="cart.php">🛒 Cart</a></li>
                    <li><a href="orders.php">My Orders</a></li>
                <?php else: ?>
                    <li><a href="my-services.php">My Services</a></li>
                    <li><a href="orders.php">My Orders</a></li>
                <?php endif; ?>
                <li><a href="profile.php">My Profile</a></li>
            <?php else: ?>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php">Sign Up</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    
    <main id="main-content" class="content legal-page">
        <h1>Terms of Service</h1>
        <p class="last-updated">Last Updated: January 2026</p>
        
        <section class="legal-section">
            <h2>1. Acceptance of Terms</h2>
            <p>By accessing or using the Freelance Marketplace platform ("Service"), you agree to be bound by these Terms of Service ("Terms"). If you do not agree to these Terms, please do not use the Service.</p>
        </section>
        
        <section class="legal-section">
            <h2>2. Description of Service</h2>
            <p>Freelance Marketplace is an online platform that connects freelancers with clients seeking professional services. We provide the platform for users to list services, browse offerings, and complete transactions.</p>
        </section>
        
        <section class="legal-section">
            <h2>3. User Accounts</h2>
            <p><strong>3.1 Registration:</strong> To access certain features, you must register for an account. You agree to provide accurate, current, and complete information during registration.</p>
            <p><strong>3.2 Account Security:</strong> You are responsible for maintaining the confidentiality of your account credentials. You agree to notify us immediately of any unauthorized access.</p>
            <p><strong>3.3 Age Requirement:</strong> You must be at least 18 years old to create an account and use our services.</p>
        </section>
        
        <section class="legal-section">
            <h2>4. User Conduct</h2>
            <p>You agree not to:</p>
            <ul>
                <li>Use the Service for any unlawful purpose</li>
                <li>Post false, misleading, or fraudulent content</li>
                <li>Harass, abuse, or harm other users</li>
                <li>Attempt to gain unauthorized access to the Service</li>
                <li>Interfere with the proper functioning of the platform</li>
            </ul>
        </section>
        
        <section class="legal-section">
            <h2>5. Freelancer Services</h2>
            <p><strong>5.1 Service Listings:</strong> Freelancers are responsible for accurately describing their services, pricing, and delivery timeframes.</p>
            <p><strong>5.2 Quality Standards:</strong> Freelancers agree to provide professional-quality work as described in their service listings.</p>
            <p><strong>5.3 Intellectual Property:</strong> Upon payment completion, all work product is transferred to the client unless otherwise specified.</p>
        </section>
        
        <section class="legal-section">
            <h2>6. Client Responsibilities</h2>
            <p><strong>6.1 Clear Requirements:</strong> Clients agree to provide clear and complete project requirements.</p>
            <p><strong>6.2 Timely Communication:</strong> Clients should respond to freelancer questions in a timely manner.</p>
            <p><strong>6.3 Payment:</strong> Clients agree to pay for services as agreed upon in the order.</p>
        </section>
        
        <section class="legal-section">
            <h2>7. Payments and Fees</h2>
            <p><strong>7.1 Service Fees:</strong> We charge a 5% service fee on all transactions.</p>
            <p><strong>7.2 Payment Processing:</strong> All payments are processed securely through our payment system.</p>
            <p><strong>7.3 Refunds:</strong> Refund policies are handled on a case-by-case basis according to our dispute resolution process.</p>
        </section>
        
        <section class="legal-section">
            <h2>8. Limitation of Liability</h2>
            <p>To the maximum extent permitted by law, Freelance Marketplace shall not be liable for any indirect, incidental, special, consequential, or punitive damages arising from your use of the Service.</p>
        </section>
        
        <section class="legal-section">
            <h2>9. Changes to Terms</h2>
            <p>We reserve the right to modify these Terms at any time. We will notify users of significant changes through the platform or via email.</p>
        </section>
        
        <section class="legal-section">
            <h2>10. Contact Information</h2>
            <p>If you have questions about these Terms, please contact us at:</p>
            <p>Email: <a href="mailto:support@freelancemarketplace.com">support@freelancemarketplace.com</a></p>
        </section>
        
        <div class="legal-footer">
            <p>By using the Freelance Marketplace, you acknowledge that you have read, understood, and agree to these Terms of Service.</p>
            <p>See also: <a href="privacy.php">Privacy Policy</a></p>
        </div>
    </main>
</div>


<footer class="footer">
    <div class="footer-content">
        <p>© 2024 Freelance Marketplace. All rights reserved.</p>
        <div class="footer-links">
            <?php if (isset($_SESSION['user'])): ?>
                <a href="profile.php">My Profile</a>
                <a href="logout.php">Logout</a>
            <?php endif; ?>
            <a href="terms.php">Terms of Service</a>
            <a href="privacy.php">Privacy Policy</a>
            <a href="contact.php">Contact Us</a>
        </div>
    </div>
</footer>

</body>
</html>
