<?php
session_start();
require_once 'db.php.inc';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user']['id'];
$userRole = $_SESSION['user']['role'];

if ($userRole !== 'Client') {
    $_SESSION['order_error'] = 'Only clients can cancel orders.';
    header('Location: orders.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['order_error'] = 'No order specified.';
    header('Location: orders.php');
    exit;
}

$orderId = trim($_GET['id']);
$order = null;
$errorMessage = '';

try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               s.title as service_title, s.category, s.subcategory,
               freelancer.first_name as freelancer_first, freelancer.last_name as freelancer_last
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        JOIN users freelancer ON o.freelancer_id = freelancer.user_id
        WHERE o.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    if (!$order) {
        $_SESSION['order_error'] = 'Order not found.';
        header('Location: orders.php');
        exit;
    }
    
    if ($order['client_id'] !== $userId) {
        $_SESSION['order_error'] = 'Access denied. You can only cancel your own orders.';
        header('Location: orders.php');
        exit;
    }
    
    if ($order['status'] !== 'Pending') {
        $_SESSION['order_error'] = 'This order cannot be cancelled. Only pending orders can be cancelled.';
        header('Location: order-details.php?id=' . $orderId);
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['order_error'] = 'Error loading order.';
    header('Location: orders.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirmCancel = isset($_POST['confirm_cancel']);
    $cancellationReason = trim($_POST['cancellation_reason'] ?? '');
    
    if (!$confirmCancel) {
        $errorMessage = 'You must check the confirmation box to cancel this order.';
    } else {
        $stmt = $pdo->prepare("SELECT status FROM orders WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $currentOrder = $stmt->fetch();
        
        if ($currentOrder['status'] !== 'Pending') {
            $errorMessage = 'This order can no longer be cancelled. The status has changed.';
        } else {
            try {
                $reasonText = !empty($cancellationReason) ? $cancellationReason : 'No reason provided';
                $stmt = $pdo->prepare("
                    UPDATE orders 
                    SET status = 'Cancelled', 
                        cancelled_date = NOW(),
                        cancellation_reason = ?
                    WHERE order_id = ? AND status = 'Pending'
                ");
                $stmt->execute([$reasonText, $orderId]);
                
                if ($stmt->rowCount() > 0) {
                    $_SESSION['order_success'] = 'Order #' . $orderId . ' has been cancelled successfully. A refund of $' . number_format($order['total_amount'], 2) . ' will be processed within 5-7 business days.';
                    header('Location: orders.php');
                    exit;
                } else {
                    $errorMessage = 'Failed to cancel order. The order status may have changed.';
                }
            } catch (PDOException $e) {
                $errorMessage = 'An error occurred while cancelling the order. Please try again.';
            }
        }
    }
}

function isActive($page) {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage === $page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Order - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/orders.css">
</head>
<body>

<div class="page-wrapper">
    <header class="header">
        <div class="header-content">
            <a href="index.php" class="logo">Freelance Marketplace</a>
            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="services.php">Browse Services</a>
                <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
                <?php if ($userRole === 'Freelancer'): ?>
                <a href="my-services.php">My Services</a>
                <?php endif; ?>
                <a href="cart.php">Cart</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="cancel-order-container">
            <div class="breadcrumb">
                <a href="orders.php">My Orders</a> &raquo;
                <a href="order-details.php?id=<?= htmlspecialchars($orderId) ?>">Order #<?= htmlspecialchars($orderId) ?></a> &raquo;
                <span>Cancel Order</span>
            </div>

            <div class="cancel-order-page">
                <div class="warning-banner">
                    <div class="warning-icon">⚠</div>
                    <h1>Cancel Order</h1>
                    <p class="warning-message">You are about to cancel this order. This action cannot be undone.</p>
                </div>

                <?php if ($errorMessage): ?>
                    <div class="error-message"><?= htmlspecialchars($errorMessage) ?></div>
                <?php endif; ?>

                <div class="order-summary-card">
                    <h2>Order Details</h2>
                    <div class="order-info-grid">
                        <div class="info-row">
                            <span class="label">Order ID:</span>
                            <span class="value">#<?= htmlspecialchars($order['order_id']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Service:</span>
                            <span class="value"><?= htmlspecialchars($order['service_title']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Category:</span>
                            <span class="value"><?= htmlspecialchars($order['category']) ?> - <?= htmlspecialchars($order['subcategory']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Freelancer:</span>
                            <span class="value"><?= htmlspecialchars($order['freelancer_first'] . ' ' . $order['freelancer_last']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Order Date:</span>
                            <span class="value"><?= date('F j, Y', strtotime($order['order_date'])) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Current Status:</span>
                            <span class="value"><span class="badge badge-warning">Pending</span></span>
                        </div>
                        <div class="info-row total-row">
                            <span class="label">Total Amount:</span>
                            <span class="value price">$<?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    </div>
                </div>

                <div class="refund-notice">
                    <h3>Refund Information</h3>
                    <p>Upon cancellation, a full refund of <strong>$<?= number_format($order['total_amount'], 2) ?></strong> will be processed to your original payment method within 5-7 business days.</p>
                </div>

                <form method="POST" class="cancellation-form">
                    <div class="form-group">
                        <label for="cancellation_reason">Reason for Cancellation (Optional):</label>
                        <textarea 
                            name="cancellation_reason" 
                            id="cancellation_reason" 
                            rows="4" 
                            maxlength="500"
                            placeholder="Please let us know why you're cancelling this order. This helps the freelancer improve their services."
                        ><?= htmlspecialchars($_POST['cancellation_reason'] ?? '') ?></textarea>
                        <small class="char-count">Maximum 500 characters</small>
                    </div>

                    <div class="confirmation-box">
                        <label class="checkbox-label">
                            <input type="checkbox" name="confirm_cancel" id="confirm_cancel" required>
                            <span class="checkmark"></span>
                            <span class="checkbox-text">I understand that this action cannot be undone and I want to cancel this order.</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <a href="order-details.php?id=<?= htmlspecialchars($orderId) ?>" class="btn btn-secondary">Go Back</a>
                        <button type="submit" class="btn btn-danger">Cancel Order</button>
                    </div>
                </form>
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
        </div>
    </div>
</footer>

</body>
</html>
