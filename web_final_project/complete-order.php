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
    $_SESSION['order_error'] = 'Only clients can mark orders as completed.';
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
               freelancer.first_name as freelancer_first, freelancer.last_name as freelancer_last,
               freelancer.user_id as freelancer_user_id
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
        $_SESSION['order_error'] = 'Access denied. You can only complete your own orders.';
        header('Location: orders.php');
        exit;
    }
    
    if ($order['status'] !== 'Delivered') {
        $_SESSION['order_error'] = 'Only delivered orders can be marked as completed.';
        header('Location: order-details.php?id=' . $orderId);
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['order_error'] = 'Error loading order.';
    header('Location: orders.php');
    exit;
}

$deliverables = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM file_attachments WHERE order_id = ? AND file_type IN ('deliverable', 'revision') ORDER BY upload_timestamp DESC");
    $stmt->execute([$orderId]);
    $deliverables = $stmt->fetchAll();
} catch (PDOException $e) {
    $deliverables = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirmComplete = isset($_POST['confirm_complete']);
    
    if (!$confirmComplete) {
        $errorMessage = 'You must confirm that you want to mark this order as completed.';
    } else {
        $stmt = $pdo->prepare("SELECT status FROM orders WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $currentOrder = $stmt->fetch();
        
        if ($currentOrder['status'] !== 'Delivered') {
            $errorMessage = 'This order can no longer be marked as completed. The status has changed.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE orders 
                    SET status = 'Completed', 
                        completion_date = NOW()
                    WHERE order_id = ? AND status = 'Delivered'
                ");
                $stmt->execute([$orderId]);
                
                if ($stmt->rowCount() > 0) {
                    $_SESSION['order_success'] = 'Order #' . $orderId . ' has been marked as completed. Thank you for using Freelance Marketplace! You can now leave a review for the freelancer.';
                    header('Location: order-details.php?id=' . $orderId);
                    exit;
                } else {
                    $errorMessage = 'Failed to complete order. The order status may have changed.';
                }
            } catch (PDOException $e) {
                $errorMessage = 'An error occurred while completing the order. Please try again.';
            }
        }
    }
}

function isActive($page) {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage === $page ? 'active' : '';
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Order - Freelance Marketplace</title>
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
                <a href="cart.php">Cart</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="complete-order-container">
            <div class="breadcrumb">
                <a href="orders.php">My Orders</a> &raquo;
                <a href="order-details.php?id=<?= htmlspecialchars($orderId) ?>">Order #<?= htmlspecialchars($orderId) ?></a> &raquo;
                <span>Complete Order</span>
            </div>

            <div class="complete-order-page">
                <div class="success-banner">
                    <div class="success-icon">&#10003;</div>
                    <h1>Mark Order as Completed</h1>
                    <p class="success-subtitle">Review the delivered work before confirming completion</p>
                </div>

                <?php if ($errorMessage): ?>
                    <div class="error-message"><?= htmlspecialchars($errorMessage) ?></div>
                <?php endif; ?>

                <div class="order-summary-card">
                    <h2>Order Summary</h2>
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
                            <span class="label">Freelancer:</span>
                            <span class="value"><?= htmlspecialchars($order['freelancer_first'] . ' ' . $order['freelancer_last']) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Order Date:</span>
                            <span class="value"><?= date('F j, Y', strtotime($order['order_date'])) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Delivered On:</span>
                            <span class="value"><?= $order['actual_delivery_date'] ? date('F j, Y', strtotime($order['actual_delivery_date'])) : 'N/A' ?></span>
                        </div>
                        <div class="info-row total-row">
                            <span class="label">Total Paid:</span>
                            <span class="value price">$<?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($order['deliverable_notes'])): ?>
                <div class="delivery-notes-card">
                    <h2>Freelancer's Delivery Message</h2>
                    <p><?= nl2br(htmlspecialchars($order['deliverable_notes'])) ?></p>
                </div>
                <?php endif; ?>

                <?php if (!empty($deliverables)): ?>
                <div class="deliverables-card">
                    <h2>Delivered Files</h2>
                    <ul class="file-list">
                        <?php foreach ($deliverables as $file): ?>
                        <li class="file-item">
                            <span class="file-icon">&#128196;</span>
                            <div class="file-info">
                                <a href="<?= htmlspecialchars($file['file_path']) ?>" target="_blank" class="file-name">
                                    <?= htmlspecialchars($file['original_filename']) ?>
                                </a>
                                <span class="file-meta">
                                    <?= formatFileSize($file['file_size']) ?> 
                                    | <?= ucfirst($file['file_type']) ?>
                                    | <?= date('M j, Y', strtotime($file['upload_timestamp'])) ?>
                                </span>
                            </div>
                            <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="btn btn-sm btn-secondary">Download</a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="completion-notice">
                    <h3>Before You Complete</h3>
                    <ul class="checklist">
                        <li>Make sure you have downloaded all delivered files</li>
                        <li>Verify the work meets your requirements</li>
                        <li>Check all files open correctly and are not corrupted</li>
                    </ul>
                    <div class="warning-text">
                        <strong>Important:</strong> This action cannot be undone. Once marked as completed, the order is finalized and the freelancer will receive payment.
                    </div>
                </div>

                <form method="POST" class="completion-form">
                    <div class="confirmation-box">
                        <label class="checkbox-label">
                            <input type="checkbox" name="confirm_complete" id="confirm_complete" required>
                            <span class="checkmark"></span>
                            <span class="checkbox-text">I have reviewed the delivered work and confirm that I want to mark this order as completed. I understand this action cannot be undone.</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <a href="order-details.php?id=<?= htmlspecialchars($orderId) ?>" class="btn btn-secondary">Go Back</a>
                        <button type="submit" class="btn btn-success">Mark as Completed</button>
                    </div>
                </form>

                <div class="revision-alternative">
                    <h3>Not Satisfied?</h3>
                    <p>If the delivered work doesn't meet your requirements, you can request a revision instead.</p>
                    <a href="order-details.php?id=<?= htmlspecialchars($orderId) ?>" class="btn btn-outline">Request Revision</a>
                </div>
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
