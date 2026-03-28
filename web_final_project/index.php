<?php

session_start();



$currentPage = basename($_SERVER['PHP_SELF']);

function isActive($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>


<!-- Accessibility: Skip-to-content link for keyboard users -->
<a href="#main-content" class="skip-link">Skip to main content</a>

<!-- ==================== HEADER ==================== -->
<!-- Shows logo, cart icon (Clients only), profile card, and login/logout buttons -->
<header class="header">

    
    <div class="logo">
        <a href="index.php">Freelance Marketplace</a>
    </div>

    
    <div class="user-controls">

        <?php if (!isset($_SESSION['user'])): ?>
            
            <a href="login.php" class="btn">Login</a>
            <a href="register.php" class="btn outline">Sign Up</a>

        <?php else: ?>
            
            <?php if ($_SESSION['user']['role'] === 'Client'): ?>
                <a href="cart.php" class="cart-icon">
                    🛒
                    <span class="cart-badge">
                        <?= $_SESSION['cart_count'] ?? 0 ?>
                    </span>
                </a>
            <?php endif; ?>

            
            <a href="profile.php"
               class="profile-card <?= strtolower($_SESSION['user']['role']); ?>">
                <img src="<?= htmlspecialchars($_SESSION['user']['photo'] ?: 'images/default-avatar.svg'); ?>" alt="User Photo">
                <span><?= htmlspecialchars($_SESSION['user']['name']); ?></span>
            </a>

            
            <a href="logout.php" class="logout">Logout</a>
        <?php endif; ?>

    </div>
</header>


<div class="container">

    
    <nav class="sidebar">
    <ul>

        
        <?php if (!isset($_SESSION['user'])): ?>
            <li><a class="<?= isActive('index.php') ?>" href="index.php">Home</a></li>
            <li><a class="<?= isActive('services.php') ?>" href="services.php">Browse Services</a></li>
            <li><a class="<?= isActive('login.php') ?>" href="login.php">Login</a></li>
            <li><a class="<?= isActive('register.php') ?>" href="register.php">Sign Up</a></li>

        
        <?php elseif ($_SESSION['user']['role'] === 'Client'): ?>
            <li><a class="<?= isActive('index.php') ?>" href="index.php">Home</a></li>
            <li><a class="<?= isActive('services.php') ?>" href="services.php">Browse Services</a></li>
            <li><a class="<?= isActive('cart.php') ?>" href="cart.php">🛒 Cart</a></li>
            <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
            <li><a class="<?= isActive('profile.php') ?>" href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>

        
        <?php elseif ($_SESSION['user']['role'] === 'Freelancer'): ?>
            <li><a class="<?= isActive('index.php') ?>" href="index.php">Home</a></li>
            <li><a class="<?= isActive('services.php') ?>" href="services.php">Browse Services</a></li>
            <li><a class="<?= isActive('my-services.php') ?>" href="my-services.php">My Services</a></li>
            <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
            <li><a class="<?= isActive('profile.php') ?>" href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>
        <?php endif; ?>

    </ul>
</nav>


    
    <main id="main-content" class="content">
        <h1>Welcome to Freelance Marketplace</h1>
        
        <?php if (!isset($_SESSION['user'])): ?>
            <p>New here? <a href="register.php">Create an account</a> to get started, or <a href="login.php">login</a> if you already have one.</p>
        <?php elseif ($_SESSION['user']['role'] === 'Client'): ?>
            <p>Looking for services? <a href="services.php">Browse our services</a> to find talented freelancers.</p>
        <?php else: ?>
            <p>Ready to offer your skills? <a href="my-services.php">Manage your services</a> or <a href="create-service.php">create a new one</a>.</p>
        <?php endif; ?>
        
        <p class="cta-button"><a href="services.php" class="btn btn-primary">Browse Services</a></p>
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
