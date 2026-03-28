<?php



require_once 'classes/Service.php';
session_start();
require_once 'db.php.inc';


if (!isset($_SESSION['user'])) {
    $_SESSION['login_error'] = 'Please login as client to view cart.';
    
    header('Location: login.php?redirect=' . urlencode('cart.php'));
    exit;
}

$userRole = $_SESSION['user']['role'];


if ($userRole !== 'Client' && $userRole !== 'Freelancer') {
    $_SESSION['login_error'] = 'Please login as client to view cart.';
    header('Location: login.php');
    exit;
}



$successMessage = $_SESSION['cart_success'] ?? '';
$errorMessage = $_SESSION['cart_error'] ?? '';
$warningMessage = $_SESSION['cart_warning'] ?? '';
unset($_SESSION['cart_success']);
unset($_SESSION['cart_error']);
unset($_SESSION['cart_warning']);


if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}




if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    
    if ($action === 'remove' && isset($_POST['service_id'])) {
        $removeId = (int) $_POST['service_id'];
        
        
        foreach ($_SESSION['cart'] as $index => $cartItem) {
            if ($cartItem->getServiceId() === $removeId) {
                $removedTitle = $cartItem->getTitle();
                unset($_SESSION['cart'][$index]);
                
                $_SESSION['cart'] = array_values($_SESSION['cart']); 
                $_SESSION['cart_count'] = count($_SESSION['cart']);
                $_SESSION['cart_success'] = 'Service removed from cart.';
                break;
            }
        }
        
        
        header('Location: cart.php');
        exit;
    }
    
    
    if ($action === 'checkout') {
        
        
        if (empty($_SESSION['cart'])) {
            $_SESSION['cart_error'] = 'Your cart is empty. Please add services before checkout.';
            header('Location: services.php');
            exit;
        }
        
        
        
        $removedServices = [];  
        $validCart = [];        
        
        foreach ($_SESSION['cart'] as $cartItem) {
            try {
                $stmt = $pdo->prepare("SELECT status, title FROM services WHERE service_id = ?");
                $stmt->execute([$cartItem->getServiceId()]);
                $serviceCheck = $stmt->fetch();
                
                if (!$serviceCheck || $serviceCheck['status'] !== 'Active') {
                    
                    $removedServices[] = $cartItem->getTitle();
                } else {
                    
                    $validCart[] = $cartItem;
                }
            } catch (PDOException $e) {
                
                $validCart[] = $cartItem;
            }
        }
        
        
        $_SESSION['cart'] = $validCart;
        $_SESSION['cart_count'] = count($_SESSION['cart']);
        
        
        if (!empty($removedServices)) {
            $warnings = [];
            foreach ($removedServices as $title) {
                $warnings[] = "Service '$title' is no longer available and has been removed.";
            }
            $_SESSION['cart_warning'] = implode('<br>', $warnings);
            header('Location: cart.php');
            exit;
        }
        
        
        if (empty($_SESSION['cart'])) {
            $_SESSION['cart_error'] = 'All services in your cart are no longer available.';
            header('Location: services.php');
            exit;
        }
        
        
        header('Location: checkout.php');
        exit;
    }
}




$subtotal = 0;
foreach ($_SESSION['cart'] as $cartItem) {
    $subtotal += $cartItem->getPrice();
}
$serviceFee = $subtotal * 0.05;   
$total = $subtotal + $serviceFee;






$recentlyViewedServices = [];
if (empty($_SESSION['cart']) && isset($_COOKIE['recently_viewed']) && !empty($_COOKIE['recently_viewed'])) {
    
    $recentIds = array_filter(explode(',', $_COOKIE['recently_viewed']));
    
    if (!empty($recentIds)) {
        try {
            
            $placeholders = implode(',', array_fill(0, count($recentIds), '?'));
            $stmt = $pdo->prepare("
                SELECT s.service_id, s.title, s.price, s.image_1, s.category,
                       u.first_name, u.last_name
                FROM services s
                JOIN users u ON s.freelancer_id = u.user_id
                WHERE s.service_id IN ($placeholders) AND s.status = 'Active'
                ORDER BY FIELD(s.service_id, $placeholders)
                LIMIT 4
            ");
            
            $stmt->execute(array_merge($recentIds, $recentIds));
            $recentlyViewedServices = $stmt->fetchAll();
        } catch (PDOException $e) {
            $recentlyViewedServices = [];
        }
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
    <title>Shopping Cart - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/cart.css">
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
        <h1>Shopping Cart</h1>
        
        
        <?php if ($successMessage): ?>
            <div class="alert alert-success">
                ✓ <?= htmlspecialchars($successMessage) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
            <div class="alert alert-error">
                ✗ <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($warningMessage): ?>
            <div class="alert alert-warning">
                ⚠ <?= $warningMessage ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($_SESSION['cart'])): ?>
            
            <div class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any services yet.</p>
                <a href="services.php" class="btn-browse">Browse Services</a>
            </div>
            
            
            <?php if (!empty($recentlyViewedServices)): ?>
                <section class="recently-viewed">
                    <h2>Recently Viewed Services</h2>
                    <div class="recently-viewed-grid">
                        <?php foreach ($recentlyViewedServices as $recent): ?>
                            <article class="service-card">
                                <a href="view-service.php?id=<?= htmlspecialchars($recent['service_id']) ?>" class="card-image">
                                    <img src="<?= htmlspecialchars($recent['image_1'] ?: 'images/default-service.jpg') ?>" 
                                         alt="<?= htmlspecialchars($recent['title']) ?>">
                                </a>
                                <div class="card-body">
                                    <span class="card-category"><?= htmlspecialchars($recent['category']) ?></span>
                                    <h3 class="card-title">
                                        <a href="view-service.php?id=<?= htmlspecialchars($recent['service_id']) ?>">
                                            <?= htmlspecialchars($recent['title']) ?>
                                        </a>
                                    </h3>
                                    <p class="card-freelancer">
                                        <?= htmlspecialchars($recent['first_name'] . ' ' . $recent['last_name']) ?>
                                    </p>
                                </div>
                                <div class="card-footer">
                                    <span class="card-price">$<?= number_format($recent['price'], 0) ?></span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            
        <?php else: ?>
            
            <div class="cart-layout">
                
                <div class="cart-items">
                    <div class="cart-table-wrapper">
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th class="col-service">Service</th>
                                    <th class="col-category">Category</th>
                                    <th class="col-delivery">Delivery</th>
                                    <th class="col-revisions">Revisions</th>
                                    <th class="col-price">Price</th>
                                    <th class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['cart'] as $cartItem): ?>
                                    <tr>
                                        <td class="col-service">
                                            <div class="service-info">
                                                <a href="view-service.php?id=<?= htmlspecialchars($cartItem->getServiceId()) ?>" class="service-thumbnail">
                                                    <img src="<?= htmlspecialchars($cartItem->getMainImagePath() ?: 'images/default-service.jpg') ?>" 
                                                         alt="<?= htmlspecialchars($cartItem->getTitle()) ?>">
                                                </a>
                                                <div class="service-details">
                                                    <a href="view-service.php?id=<?= htmlspecialchars($cartItem->getServiceId()) ?>" class="service-title">
                                                        <?= htmlspecialchars($cartItem->getTitle()) ?>
                                                    </a>
                                                    <a href="services.php?q=<?= urlencode($cartItem->getFreelancerName()) ?>" class="service-freelancer">
                                                        by <?= htmlspecialchars($cartItem->getFreelancerName()) ?>
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="col-category">
                                            <span class="category-badge"><?= htmlspecialchars($cartItem->getCategory()) ?></span>
                                        </td>
                                        <td class="col-delivery">
                                            <?= htmlspecialchars($cartItem->getFormattedDelivery()) ?>
                                        </td>
                                        <td class="col-revisions">
                                            <?= $cartItem->getRevisionsIncluded() ?>
                                        </td>
                                        <td class="col-price">
                                            <?= htmlspecialchars($cartItem->getFormattedPrice()) ?>
                                        </td>
                                        <td class="col-action">
                                            <form method="POST" action="cart.php" class="remove-form">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="service_id" value="<?= htmlspecialchars($cartItem->getServiceId()) ?>">
                                                <button type="submit" class="btn-remove" title="Remove from cart">×</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="cart-actions">
                        <a href="services.php" class="btn-continue">← Continue Shopping</a>
                    </div>
                </div>
                
                
                <aside class="order-summary">
                    <div class="summary-card">
                        <h2>ORDER SUMMARY</h2>
                        
                        <div class="summary-row">
                            <span class="summary-label">Services Subtotal:</span>
                            <span class="summary-value">$<?= number_format($subtotal, 2) ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span class="summary-label">Service Fee (5%):</span>
                            <span class="summary-value">$<?= number_format($serviceFee, 2) ?></span>
                        </div>
                        
                        <div class="summary-divider"></div>
                        
                        <div class="summary-row summary-total">
                            <span class="summary-label">Total:</span>
                            <span class="summary-value">$<?= number_format($total, 2) ?></span>
                        </div>
                        
                        <form method="POST" action="cart.php">
                            <input type="hidden" name="action" value="checkout">
                            <button type="submit" class="btn-checkout">Proceed to Checkout</button>
                        </form>
                        
                        <p class="summary-note">
                            <small>Service fee helps maintain the marketplace platform.</small>
                        </p>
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
