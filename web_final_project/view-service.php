<?php

require_once 'classes/Service.php';
session_start();
require_once 'db.php.inc';


if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: services.php');
    exit;
}

$serviceId = trim($_GET['id']);
$isOwner = false;       
$errorMessage = '';
$successMessage = $_SESSION['cart_success'] ?? '';
$cartError = $_SESSION['cart_error'] ?? '';
unset($_SESSION['cart_success']);
unset($_SESSION['cart_error']);




try {
    
    $stmt = $pdo->prepare("
        SELECT s.*, u.user_id as freelancer_user_id, u.first_name, u.last_name, 
               u.profile_photo, u.registration_date, u.city, u.country
        FROM services s
        JOIN users u ON s.freelancer_id = u.user_id
        WHERE s.service_id = ?
    ");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    
    if (!$service) {
        $errorMessage = 'Service not found.';
    } else {
        
        if (isset($_SESSION['user']) && $_SESSION['user']['id'] === $service['freelancer_id']) {
            $isOwner = true;
        }
        
        
        
        if ($service['status'] !== 'Active' && !$isOwner) {
            $errorMessage = 'This service is no longer available.';
            $service = null;
        }
    }
} catch (PDOException $e) {
    $errorMessage = 'Error loading service.';
    $service = null;
}




$isInCart = false;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cartItem) {
        if ($cartItem->getServiceId() === $serviceId) {
            $isInCart = true;
            break;
        }
    }
}






if ($service) {
    $cookieName = 'recently_viewed';
    $recentlyViewed = [];

    
    if (isset($_COOKIE[$cookieName]) && !empty($_COOKIE[$cookieName])) {
        $recentlyViewed = explode(',', $_COOKIE[$cookieName]);
    }

    
    $recentlyViewed = array_filter($recentlyViewed, fn($id) => $id !== $serviceId);

    
    $recentlyViewed[] = $serviceId;

    
    if (count($recentlyViewed) > 4) {
        $recentlyViewed = array_slice($recentlyViewed, -4);
    }

    
    setcookie($cookieName, implode(',', $recentlyViewed), time() + (30 * 24 * 60 * 60), '/');
}




$userType = 'guest';
if (isset($_SESSION['user'])) {
    if ($isOwner) {
        $userType = 'owner';           
    } elseif ($_SESSION['user']['role'] === 'Client') {
        $userType = 'client';          
    } else {
        $userType = 'freelancer_other'; 
    }
}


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
    <title><?= $service ? htmlspecialchars($service['title']) : 'Service Not Found' ?> - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/service-detail.css">
</head>
<body>


<a href="#main-content" class="skip-link">Skip to main content</a>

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
            <a href="profile.php" class="profile-card <?= strtolower($_SESSION['user']['role']); ?>">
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
        <?php if ($errorMessage): ?>
            
            <div class="error-page">
                <h1><?= htmlspecialchars($errorMessage) ?></h1>
                <p>The service you're looking for might have been removed or is temporarily unavailable.</p>
                <a href="services.php" class="btn-primary">Browse All Services</a>
            </div>
        <?php elseif ($service): ?>
            
            <nav class="breadcrumb">
                <a href="index.php">Home</a> &raquo;
                <a href="services.php">Services</a> &raquo;
                <a href="services.php?category=<?= urlencode($service['category']) ?>"><?= htmlspecialchars($service['category']) ?></a> &raquo;
                <span><?= htmlspecialchars($service['subcategory']) ?></span>
            </nav>
            
            <?php if ($successMessage): ?>
                <div class="success-message">
                    ✓ <?= htmlspecialchars($successMessage) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($cartError): ?>
                <div class="error-message">
                    ✗ <?= htmlspecialchars($cartError) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($isOwner && $service['status'] === 'Inactive'): ?>
                <div class="warning-banner">
                    ⚠️ This service is currently inactive and not visible to clients.
                    <a href="edit-service.php?id=<?= htmlspecialchars($serviceId) ?>">Edit Service</a>
                </div>
            <?php endif; ?>
            
            <div class="service-detail-layout">
                
                <div class="service-main">
                    
                    <div class="image-gallery">
                        <?php
                        $images = array_filter([
                            $service['image_1'],
                            $service['image_2'],
                            $service['image_3']
                        ]);
                        $imageCount = count($images);
                        ?>
                        
                        
                        <div class="main-image-container">
                            <?php foreach ($images as $index => $image): ?>
                                <div class="main-image <?= $index === 0 ? 'active' : '' ?>" id="image-<?= $index ?>">
                                    <img src="<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars($service['title']) ?>">
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($images)): ?>
                                <div class="main-image active">
                                    <img src="images/default-service.jpg" alt="<?= htmlspecialchars($service['title']) ?>">
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($service['featured_status'] === 'Yes'): ?>
                                <span class="featured-badge">★ Featured</span>
                            <?php endif; ?>
                        </div>
                        
                    </div>
                    
                    
                    <h1 class="service-title"><?= htmlspecialchars($service['title']) ?></h1>
                    
                    
                    <div class="category-breadcrumb">
                        <a href="services.php?category=<?= urlencode($service['category']) ?>"><?= htmlspecialchars($service['category']) ?></a>
                        <span class="separator">&rsaquo;</span>
                        <span><?= htmlspecialchars($service['subcategory']) ?></span>
                    </div>
                    
                    
                    <div class="freelancer-card">
                        <div class="freelancer-photo">
                            <img src="<?= htmlspecialchars($service['profile_photo'] ?: 'images/default-avatar.svg') ?>" 
                                 alt="<?= htmlspecialchars($service['first_name']) ?>">
                        </div>
                        <div class="freelancer-info">
                            <h3 class="freelancer-name">
                                <a href="freelancer-profile.php?id=<?= htmlspecialchars($service['freelancer_id']) ?>">
                                    <?= htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) ?>
                                </a>
                            </h3>
                            <p class="freelancer-location">📍 <?= htmlspecialchars($service['city'] . ', ' . $service['country']) ?></p>
                            <p class="freelancer-since">Member since <?= date('M Y', strtotime($service['registration_date'])) ?></p>
                            <a href="freelancer-profile.php?id=<?= htmlspecialchars($service['freelancer_id']) ?>" class="view-profile-link">View Profile →</a>
                        </div>
                    </div>
                    
                    
                    <div class="service-description">
                        <h3>About This Service</h3>
                        <div class="description-content">
                            <?= nl2br(htmlspecialchars($service['description'])) ?>
                        </div>
                    </div>
                </div>
                
                
                <aside class="booking-sidebar">
                    <div class="booking-card">
                        <div class="price-section">
                            <span class="price-label">Starting at</span>
                            <span class="price-value">$<?= number_format($service['price'], 2) ?></span>
                        </div>
                        
                        <div class="service-details">
                            <div class="detail-item">
                                <span class="detail-icon">📅</span>
                                <span class="detail-label">Delivery Time</span>
                                <span class="detail-value"><?= $service['delivery_time'] ?> day<?= $service['delivery_time'] > 1 ? 's' : '' ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-icon">🔄</span>
                                <span class="detail-label">Revisions</span>
                                <span class="detail-value"><?= $service['revisions_included'] ?> included</span>
                            </div>
                        </div>
                        
                        <div class="booking-actions">
                            <?php if ($userType === 'guest'): ?>
                                
                                <a href="login.php?redirect=<?= urlencode('view-service.php?id=' . $serviceId) ?>" class="btn-book btn-login">
                                    Login to Order
                                </a>
                            <?php elseif ($userType === 'owner'): ?>
                                
                                <a href="edit-service.php?id=<?= htmlspecialchars($serviceId) ?>" class="btn-book btn-edit">
                                    Edit Service
                                </a>
                            <?php else: ?>
                                
                                <?php if ($isInCart): ?>
                                    <span class="btn-book btn-in-cart disabled">
                                        ✓ In Cart
                                    </span>
                                    <a href="cart.php" class="btn-book btn-order">
                                        View Cart
                                    </a>
                                <?php else: ?>
                                    <form method="POST" action="add-to-cart.php">
                                        <input type="hidden" name="service_id" value="<?= htmlspecialchars($serviceId) ?>">
                                        <button type="submit" name="action" value="add_to_cart" class="btn-book btn-cart">
                                            Add to Cart
                                        </button>
                                    </form>
                                    <form method="POST" action="add-to-cart.php">
                                        <input type="hidden" name="service_id" value="<?= htmlspecialchars($serviceId) ?>">
                                        <button type="submit" name="action" value="order_now" class="btn-book btn-order">
                                            Order Now
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="contact-freelancer">
                            <a href="contact.php?freelancer=<?= htmlspecialchars($service['freelancer_id']) ?>&service=<?= htmlspecialchars($serviceId) ?>" class="btn-contact">
                                💬 Contact Freelancer
                            </a>
                        </div>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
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
