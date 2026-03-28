<?php

session_start();
require_once 'db.php.inc';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - Freelance Marketplace</title>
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
        <h1>Privacy Policy</h1>
        <p class="last-updated">Last Updated: January 2026</p>
        
        <section class="legal-section">
            <h2>1. Introduction</h2>
            <p>Freelance Marketplace ("we", "our", or "us") is committed to protecting your privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our platform.</p>
        </section>
        
        <section class="legal-section">
            <h2>2. Information We Collect</h2>
            <h3>2.1 Personal Information</h3>
            <p>When you register for an account, we collect:</p>
            <ul>
                <li>Full name</li>
                <li>Email address</li>
                <li>Phone number</li>
                <li>Location (country and city)</li>
                <li>Profile photo (optional)</li>
                <li>Professional information (for freelancers)</li>
            </ul>
            
            <h3>2.2 Payment Information</h3>
            <p>When you make purchases, we collect payment card information. This data is processed securely and we do not store complete card numbers.</p>
            
            <h3>2.3 Usage Information</h3>
            <p>We automatically collect information about your use of the platform, including:</p>
            <ul>
                <li>Pages visited</li>
                <li>Services viewed or purchased</li>
                <li>Search queries</li>
                <li>Device and browser information</li>
            </ul>
        </section>
        
        <section class="legal-section">
            <h2>3. How We Use Your Information</h2>
            <p>We use the information we collect to:</p>
            <ul>
                <li>Provide and maintain our services</li>
                <li>Process transactions and payments</li>
                <li>Communicate with you about your account and orders</li>
                <li>Improve our platform and user experience</li>
                <li>Ensure security and prevent fraud</li>
                <li>Comply with legal obligations</li>
            </ul>
        </section>
        
        <section class="legal-section">
            <h2>4. Information Sharing</h2>
            <p>We may share your information with:</p>
            <ul>
                <li><strong>Other Users:</strong> Your profile information is visible to other platform users as necessary for service transactions.</li>
                <li><strong>Service Providers:</strong> We work with third-party companies for payment processing, hosting, and analytics.</li>
                <li><strong>Legal Requirements:</strong> We may disclose information if required by law or to protect our rights.</li>
            </ul>
            <p>We do not sell your personal information to third parties.</p>
        </section>
        
        <section class="legal-section">
            <h2>5. Data Security</h2>
            <p>We implement appropriate technical and organizational measures to protect your information, including:</p>
            <ul>
                <li>Encryption of sensitive data</li>
                <li>Secure password hashing</li>
                <li>Regular security assessments</li>
                <li>Access controls for employee data access</li>
            </ul>
        </section>
        
        <section class="legal-section">
            <h2>6. Your Rights</h2>
            <p>You have the right to:</p>
            <ul>
                <li>Access your personal information</li>
                <li>Correct inaccurate data</li>
                <li>Delete your account and associated data</li>
                <li>Export your data</li>
                <li>Opt out of marketing communications</li>
            </ul>
            <p>To exercise these rights, please contact us or visit your profile settings.</p>
        </section>
        
        <section class="legal-section">
            <h2>7. Cookies</h2>
            <p>We use cookies and similar technologies to:</p>
            <ul>
                <li>Keep you logged in</li>
                <li>Remember your preferences</li>
                <li>Analyze platform usage</li>
            </ul>
            <p>You can control cookies through your browser settings.</p>
        </section>
        
        <section class="legal-section">
            <h2>8. Children's Privacy</h2>
            <p>Our platform is not intended for children under 18 years of age. We do not knowingly collect information from children.</p>
        </section>
        
        <section class="legal-section">
            <h2>9. Changes to This Policy</h2>
            <p>We may update this Privacy Policy periodically. We will notify you of significant changes through the platform or via email.</p>
        </section>
        
        <section class="legal-section">
            <h2>10. Contact Us</h2>
            <p>If you have questions about this Privacy Policy, please contact us:</p>
            <p>Email: <a href="mailto:privacy@freelancemarketplace.com">privacy@freelancemarketplace.com</a></p>
        </section>
        
        <div class="legal-footer">
            <p>By using the Freelance Marketplace, you acknowledge that you have read and understood this Privacy Policy.</p>
            <p>See also: <a href="terms.php">Terms of Service</a></p>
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
