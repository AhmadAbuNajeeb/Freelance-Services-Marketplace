<?php


require_once 'classes/Service.php';
session_start();
require_once 'db.php.inc';


if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}


if (!isset($_SESSION['completed_orders']) || empty($_SESSION['completed_orders'])) {
    header('Location: orders.php');
    exit;
}

$completedOrders = $_SESSION['completed_orders'];
$transactionId = $_SESSION['transaction_id'] ?? 'N/A';


$grandTotal = 0;
foreach ($completedOrders as $order) {
    $grandTotal += $order['total'];
}



$ordersToDisplay = $_SESSION['completed_orders'];
$txnId = $_SESSION['transaction_id'];
unset($_SESSION['completed_orders']);
unset($_SESSION['transaction_id']);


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
    <title>Order Successful - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/checkout.css">
</head>
<body>


<a href="#main-content" class="skip-link">Skip to main content</a>

<header class="header">
    <div class="logo">
        <a href="index.php">Freelance Marketplace</a>
    </div>
    <div class="user-controls">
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
    </div>
</header>

<div class="container">
    <nav class="sidebar">
        <ul>
            <li><a class="<?= isActive('index.php') ?>" href="index.php">Home</a></li>
            <li><a class="<?= isActive('services.php') ?>" href="services.php">Browse Services</a></li>
            <li><a class="<?= isActive('cart.php') ?>" href="cart.php">🛒 Cart</a></li>
            <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
            <li><a class="<?= isActive('profile.php') ?>" href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>
    
    <main id="main-content" class="content">
        
        <div class="success-header">
            <div class="success-icon">✓</div>
            <h1>Order Placed Successfully!</h1>
            <p class="success-message">Thank you for your order. Your transaction has been completed.</p>
            <p class="transaction-id">Transaction ID: <strong><?= htmlspecialchars($txnId) ?></strong></p>
        </div>
        
        
        <div class="success-content">
            <h2>Order Details</h2>
            <p class="orders-count">You have placed <strong><?= count($ordersToDisplay) ?></strong> order<?= count($ordersToDisplay) > 1 ? 's' : '' ?>.</p>
            
            <div class="order-cards">
                <?php foreach ($ordersToDisplay as $order): ?>
                    <div class="order-success-card">
                        <div class="order-card-header">
                            <span class="order-id-badge">Order #<?= htmlspecialchars($order['order_id']) ?></span>
                            <span class="order-status status-pending">Pending</span>
                        </div>
                        
                        <div class="order-card-body">
                            <h3 class="order-service-title"><?= htmlspecialchars($order['title']) ?></h3>
                            <p class="order-freelancer">
                                Freelancer: <a href="freelancer-profile.php?id=<?= htmlspecialchars($order['freelancer_id']) ?>"><?= htmlspecialchars($order['freelancer_name']) ?></a>
                            </p>
                            
                            <div class="order-pricing">
                                <div class="pricing-row">
                                    <span>Service Price:</span>
                                    <span>$<?= number_format($order['price'], 2) ?></span>
                                </div>
                                <div class="pricing-row">
                                    <span>Service Fee (5%):</span>
                                    <span>$<?= number_format($order['service_fee'], 2) ?></span>
                                </div>
                                <div class="pricing-row pricing-total">
                                    <span>Total:</span>
                                    <span>$<?= number_format($order['total'], 2) ?></span>
                                </div>
                            </div>
                            
                            <div class="order-delivery">
                                <span class="delivery-label">Expected Delivery:</span>
                                <span class="delivery-date"><?= date('F j, Y', strtotime($order['expected_delivery'])) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            
            <div class="grand-total-section">
                <div class="grand-total-row">
                    <span>Grand Total Paid:</span>
                    <span class="grand-total-amount">$<?= number_format($grandTotal, 2) ?></span>
                </div>
            </div>
            
            
            <div class="whats-next">
                <h3>What Happens Next?</h3>
                <ol class="next-steps-list">
                    <li>
                        <span class="step-number">1</span>
                        <span>You will receive an email confirmation with your order details.</span>
                    </li>
                    <li>
                        <span class="step-number">2</span>
                        <span>The freelancer will review your requirements and start working on your order.</span>
                    </li>
                    <li>
                        <span class="step-number">3</span>
                        <span>You can communicate with the freelancer through the order page.</span>
                    </li>
                    <li>
                        <span class="step-number">4</span>
                        <span>Once completed, you'll receive the deliverables for review.</span>
                    </li>
                </ol>
            </div>
            
            
            <div class="success-actions">
                <a href="orders.php" class="btn-primary">View All Orders</a>
                <a href="services.php" class="btn-secondary">Browse More Services</a>
            </div>
        </div>
    </main>
</div>

<footer class="footer">
    <div class="footer-content">
        <p>© 2024 Freelance Marketplace. All rights reserved.</p>
        <div class="footer-links">
            <a href="profile.php">My Profile</a>
            <a href="logout.php">Logout</a>
            <a href="terms.php">Terms of Service</a>
            <a href="privacy.php">Privacy Policy</a>
            <a href="contact.php">Contact Us</a>
        </div>
    </div>
</footer>

</body>
</html>
