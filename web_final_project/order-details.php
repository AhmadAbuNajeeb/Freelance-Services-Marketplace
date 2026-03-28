<?php

session_start();
require_once 'db.php.inc';





if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user']['id'];
$userRole = $_SESSION['user']['role'];




if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['order_error'] = 'No order specified.';
    header('Location: orders.php');
    exit;
}

$orderId = trim($_GET['id']);
$order = null;
$errorMessage = '';

$successMessage = $_SESSION['order_success'] ?? '';
unset($_SESSION['order_success']);









try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               s.category, s.subcategory, s.image_1 as service_image,
               client.first_name as client_first, client.last_name as client_last, 
               client.profile_photo as client_photo, client.email as client_email,
               freelancer.first_name as freelancer_first, freelancer.last_name as freelancer_last, 
               freelancer.profile_photo as freelancer_photo, freelancer.email as freelancer_email
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        JOIN users client ON o.client_id = client.user_id
        JOIN users freelancer ON o.freelancer_id = freelancer.user_id
        WHERE o.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    if (!$order) {
        $errorMessage = 'Order not found.';
    } elseif ($order['client_id'] !== $userId && $order['freelancer_id'] !== $userId) {
        
        $errorMessage = 'Access denied. You do not have permission to view this order.';
        $order = null;
    }
} catch (PDOException $e) {
    $errorMessage = 'Error loading order.';
}





$files = [];
$revisionRequests = [];

if ($order) {
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM file_attachments WHERE order_id = ? ORDER BY upload_timestamp DESC");
        $stmt->execute([$orderId]);
        $files = $stmt->fetchAll();
    } catch (PDOException $e) {
        $files = [];
    }
    
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM revision_requests WHERE order_id = ? ORDER BY request_date DESC");
        $stmt->execute([$orderId]);
        $revisionRequests = $stmt->fetchAll();
    } catch (PDOException $e) {
        $revisionRequests = [];
    }
}


$requirementFiles = array_filter($files, fn($f) => $f['file_type'] === 'requirement');
$deliverableFiles = array_filter($files, fn($f) => $f['file_type'] === 'deliverable');
$revisionFiles = array_filter($files, fn($f) => $f['file_type'] === 'revision');

$revisionsUsed = count($revisionRequests);
$revisionsRemaining = $order ? max(0, $order['revisions_included'] - $revisionsUsed) : 0;






if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order) {
    $action = $_POST['action'] ?? '';
    
    
    
    if ($action === 'start_working' && $userRole === 'Freelancer' && $order['status'] === 'Pending') {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'In Progress' WHERE order_id = ?");
            $stmt->execute([$orderId]);
            $_SESSION['order_success'] = 'Order is now in progress. Start working on it!';
            header('Location: order-details.php?id=' . $orderId);
            exit;
        } catch (PDOException $e) {
            $errorMessage = 'Failed to update order status.';
        }
    }
    
    
    
    if ($action === 'request_revision' && $userRole === 'Client' && $order['status'] === 'Delivered' && $revisionsRemaining > 0) {
        $revisionNotes = trim($_POST['revision_notes'] ?? '');
        
        if (empty($revisionNotes)) {
            $errorMessage = 'Please describe what changes you need.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO revision_requests (order_id, revision_notes) VALUES (?, ?)");
                $stmt->execute([$orderId, $revisionNotes]);
                
                $stmt = $pdo->prepare("UPDATE orders SET status = 'Revision Requested' WHERE order_id = ?");
                $stmt->execute([$orderId]);
                
                $_SESSION['order_success'] = 'Revision requested. The freelancer will review your request.';
                header('Location: order-details.php?id=' . $orderId);
                exit;
            } catch (PDOException $e) {
                $errorMessage = 'Failed to submit revision request.';
            }
        }
    }
    
    
    
    if ($action === 'reject_revision' && $userRole === 'Freelancer' && $order['status'] === 'Revision Requested') {
        $rejectReason = trim($_POST['reject_reason'] ?? '');
        
        if (empty($rejectReason)) {
            $errorMessage = 'Please provide a reason for rejection.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE revision_requests SET request_status = 'Rejected', response_date = NOW(), freelancer_response = ? WHERE order_id = ? AND request_status = 'Pending'");
                $stmt->execute([$rejectReason, $orderId]);
                
                $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered' WHERE order_id = ?");
                $stmt->execute([$orderId]);
                
                $_SESSION['order_success'] = 'Revision request rejected.';
                header('Location: order-details.php?id=' . $orderId);
                exit;
            } catch (PDOException $e) {
                $errorMessage = 'Failed to reject revision.';
            }
        }
    }
    
    
    
    
    
    
    $stmt = $pdo->prepare("
        SELECT o.*, 
               s.category, s.subcategory, s.image_1 as service_image,
               client.first_name as client_first, client.last_name as client_last, 
               client.profile_photo as client_photo, client.email as client_email,
               freelancer.first_name as freelancer_first, freelancer.last_name as freelancer_last, 
               freelancer.profile_photo as freelancer_photo, freelancer.email as freelancer_email
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        JOIN users client ON o.client_id = client.user_id
        JOIN users freelancer ON o.freelancer_id = freelancer.user_id
        WHERE o.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    $stmt = $pdo->prepare("SELECT * FROM file_attachments WHERE order_id = ? ORDER BY upload_timestamp DESC");
    $stmt->execute([$orderId]);
    $files = $stmt->fetchAll();
    $requirementFiles = array_filter($files, fn($f) => $f['file_type'] === 'requirement');
    $deliverableFiles = array_filter($files, fn($f) => $f['file_type'] === 'deliverable');
    $revisionFiles = array_filter($files, fn($f) => $f['file_type'] === 'revision');
    
    $stmt = $pdo->prepare("SELECT * FROM revision_requests WHERE order_id = ? ORDER BY request_date DESC");
    $stmt->execute([$orderId]);
    $revisionRequests = $stmt->fetchAll();
    $revisionsUsed = count($revisionRequests);
    $revisionsRemaining = max(0, $order['revisions_included'] - $revisionsUsed);
}






$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}


function getStatusBadgeClass($status) {
    return match($status) {
        'Pending' => 'badge-warning',
        'In Progress' => 'badge-info',
        'Delivered' => 'badge-primary',
        'Completed' => 'badge-success',
        'Revision Requested' => 'badge-secondary',
        'Cancelled' => 'badge-danger',
        default => 'badge-secondary'
    };
}


function formatFileSize($bytes) {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}


function getFileIcon($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return match($ext) {
        'pdf' => '📄',
        'doc', 'docx' => '📝',
        'txt' => '📃',
        'zip', 'rar' => '📦',
        'jpg', 'jpeg', 'png', 'gif' => '🖼️',
        'psd', 'ai' => '🎨',
        default => '📎'
    };
}
?>
<!-- ==================================================================
     HTML SECTION
     Layout: Header → Sidebar → Main Content (two-column grid)
     Left column:  Service details, requirements, deliverables, revision history
     Right column: Pricing summary, order timeline, action buttons
     Actions shown depend on user role (Client vs Freelancer) and order status.
     ================================================================== -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $order ? 'Order #' . htmlspecialchars($order['order_id']) : 'Order Details' ?> - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/orders.css">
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
                <span class="cart-badge"><?= $_SESSION['cart_count'] ?? 0 ?></span>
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
            <?php if ($userRole === 'Client'): ?>
                <li><a class="<?= isActive('cart.php') ?>" href="cart.php">🛒 Cart</a></li>
                <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
            <?php else: ?>
                <li><a class="<?= isActive('my-services.php') ?>" href="my-services.php">My Services</a></li>
                <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
            <?php endif; ?>
            <li><a class="<?= isActive('profile.php') ?>" href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>
    
    <main id="main-content" class="content">
        <nav class="breadcrumb">
            <a href="orders.php">My Orders</a> &raquo;
            <span>Order Details</span>
        </nav>
        
        <?php if ($errorMessage && !$order): ?>
            <div class="error-page">
                <h1><?= htmlspecialchars($errorMessage) ?></h1>
                <p>The order you're looking for might not exist or you don't have permission to view it.</p>
                <a href="orders.php" class="btn btn-primary">Back to My Orders</a>
            </div>
        <?php elseif ($order): ?>
            
            <?php if ($successMessage): ?>
                <div class="status-alert alert-success">
                    <span class="alert-icon">&#10003;</span>
                    <span class="alert-text"><?= htmlspecialchars($successMessage) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($errorMessage): ?>
                <div class="status-alert alert-danger">
                    <span class="alert-icon">&#10007;</span>
                    <span class="alert-text"><?= htmlspecialchars($errorMessage) ?></span>
                </div>
            <?php endif; ?>
            
            <?php
            $statusAlerts = [
                'Pending' => ['type' => 'warning', 'icon' => '&#9679;', 'message' => 'This order is awaiting the freelancer to start working.'],
                'In Progress' => ['type' => 'info', 'icon' => '&#9881;', 'message' => 'The freelancer is currently working on your order.'],
                'Delivered' => ['type' => 'success', 'icon' => '&#10003;', 'message' => 'Your order has been delivered! Please review the work and mark as completed or request a revision.'],
                'Revision Requested' => ['type' => 'warning', 'icon' => '&#8635;', 'message' => 'A revision has been requested. The freelancer will update the delivery.'],
                'Completed' => ['type' => 'success', 'icon' => '&#9733;', 'message' => 'This order has been completed successfully.'],
                'Cancelled' => ['type' => 'danger', 'icon' => '&#10007;', 'message' => 'This order has been cancelled.']
            ];
            $alert = $statusAlerts[$order['status']] ?? null;
            ?>
            <?php if ($alert): ?>
                <div class="status-alert alert-<?= $alert['type'] ?>">
                    <span class="alert-icon"><?= $alert['icon'] ?></span>
                    <span class="alert-text"><?= $alert['message'] ?></span>
                </div>
            <?php endif; ?>
            
            <div class="order-header">
                <div class="order-id-section">
                    <h1>Order #<?= htmlspecialchars($order['order_id']) ?></h1>
                    <span class="badge <?= getStatusBadgeClass($order['status']) ?> badge-large">
                        <?= htmlspecialchars($order['status']) ?>
                    </span>
                </div>
                <p class="order-date">Placed on <?= date('F d, Y \a\t h:i A', strtotime($order['order_date'])) ?></p>
            </div>
            
            <div class="order-details-grid">
                <div class="order-main">
                    <section class="detail-card">
                        <h2>Service Details</h2>
                        <div class="service-summary">
                            <img src="<?= htmlspecialchars($order['service_image'] ?: 'images/default-service.jpg') ?>" alt="Service" class="service-thumb">
                            <div class="service-info">
                                <h3><?= htmlspecialchars($order['service_title']) ?></h3>
                                <p class="category"><?= htmlspecialchars($order['category']) ?> &rsaquo; <?= htmlspecialchars($order['subcategory']) ?></p>
                                <div class="service-meta">
                                    <span>📅 <?= $order['delivery_time'] ?> day<?= $order['delivery_time'] > 1 ? 's' : '' ?> delivery</span>
                                    <span>🔄 <?= $order['revisions_included'] ?> revision<?= $order['revisions_included'] > 1 ? 's' : '' ?> included</span>
                                </div>
                            </div>
                        </div>
                    </section>
                    
                    <section class="detail-card">
                        <h2><?= $userRole === 'Client' ? 'Freelancer' : 'Client' ?> Information</h2>
                        <div class="user-card">
                            <?php if ($userRole === 'Client'): ?>
                                <img src="<?= htmlspecialchars($order['freelancer_photo'] ?: 'images/default-avatar.svg') ?>" alt="Freelancer" class="user-photo">
                                <div class="user-details">
                                    <h3><?= htmlspecialchars($order['freelancer_first'] . ' ' . $order['freelancer_last']) ?></h3>
                                    <p class="user-email"><?= htmlspecialchars($order['freelancer_email']) ?></p>
                                </div>
                            <?php else: ?>
                                <img src="<?= htmlspecialchars($order['client_photo'] ?: 'images/default-avatar.svg') ?>" alt="Client" class="user-photo">
                                <div class="user-details">
                                    <h3><?= htmlspecialchars($order['client_first'] . ' ' . $order['client_last']) ?></h3>
                                    <p class="user-email"><?= htmlspecialchars($order['client_email']) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                    
                    <section class="detail-card">
                        <h2>Service Requirements</h2>
                        <div class="requirements-content">
                            <?= nl2br(htmlspecialchars($order['requirements'])) ?>
                        </div>
                        
                        <?php if (!empty($requirementFiles)): ?>
                            <div class="files-section">
                                <h4>Attached Files</h4>
                                <div class="file-list">
                                    <?php foreach ($requirementFiles as $file): ?>
                                        <div class="file-item">
                                            <span class="file-icon"><?= getFileIcon($file['original_filename']) ?></span>
                                            <div class="file-info">
                                                <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="file-name">
                                                    <?= htmlspecialchars($file['original_filename']) ?>
                                                </a>
                                                <span class="file-meta">
                                                    <?= formatFileSize($file['file_size']) ?> • 
                                                    <?= date('M d, Y', strtotime($file['upload_timestamp'])) ?>
                                                </span>
                                            </div>
                                            <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="btn btn-small">Download</a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </section>
                    
                    <?php if (!empty($deliverableFiles) || !empty($revisionFiles)): ?>
                        <section class="detail-card">
                            <h2>Delivery Files</h2>
                            <?php if (!empty($deliverableFiles)): ?>
                                <div class="files-section">
                                    <h4>Deliverables</h4>
                                    <div class="file-list">
                                        <?php foreach ($deliverableFiles as $file): ?>
                                            <div class="file-item">
                                                <span class="file-icon"><?= getFileIcon($file['original_filename']) ?></span>
                                                <div class="file-info">
                                                    <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="file-name">
                                                        <?= htmlspecialchars($file['original_filename']) ?>
                                                    </a>
                                                    <span class="file-meta">
                                                        <?= formatFileSize($file['file_size']) ?> • 
                                                        <?= date('M d, Y', strtotime($file['upload_timestamp'])) ?>
                                                    </span>
                                                </div>
                                                <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="btn btn-small">Download</a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($revisionFiles)): ?>
                                <div class="files-section">
                                    <h4>Revision Files</h4>
                                    <div class="file-list">
                                        <?php foreach ($revisionFiles as $file): ?>
                                            <div class="file-item">
                                                <span class="file-icon"><?= getFileIcon($file['original_filename']) ?></span>
                                                <div class="file-info">
                                                    <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="file-name">
                                                        <?= htmlspecialchars($file['original_filename']) ?>
                                                    </a>
                                                    <span class="file-meta">
                                                        <?= formatFileSize($file['file_size']) ?> • 
                                                        <?= date('M d, Y', strtotime($file['upload_timestamp'])) ?>
                                                    </span>
                                                </div>
                                                <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="btn btn-small">Download</a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($order['deliverable_notes']): ?>
                                <div class="delivery-notes">
                                    <h4>Delivery Notes</h4>
                                    <p><?= nl2br(htmlspecialchars($order['deliverable_notes'])) ?></p>
                                </div>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                    
                    <?php if (!empty($revisionRequests) || $order['revisions_included'] > 0): ?>
                        <section class="detail-card revision-history-card">
                            <h2>Revision History</h2>
                            
                            <?php
                            $acceptedCount = count(array_filter($revisionRequests, fn($r) => $r['request_status'] === 'Accepted'));
                            $rejectedCount = count(array_filter($revisionRequests, fn($r) => $r['request_status'] === 'Rejected'));
                            $pendingCount = count(array_filter($revisionRequests, fn($r) => $r['request_status'] === 'Pending'));
                            ?>
                            <div class="revision-summary">
                                <div class="revision-stat">
                                    <span class="stat-number"><?= count($revisionRequests) ?></span>
                                    <span class="stat-label">Total Requests</span>
                                </div>
                                <div class="revision-stat accepted">
                                    <span class="stat-number"><?= $acceptedCount ?></span>
                                    <span class="stat-label">Accepted</span>
                                </div>
                                <div class="revision-stat rejected">
                                    <span class="stat-number"><?= $rejectedCount ?></span>
                                    <span class="stat-label">Rejected</span>
                                </div>
                                <div class="revision-stat pending">
                                    <span class="stat-number"><?= $pendingCount ?></span>
                                    <span class="stat-label">Pending</span>
                                </div>
                                <div class="revision-stat remaining <?= $revisionsRemaining === 0 ? 'exhausted' : '' ?>">
                                    <span class="stat-number"><?= $revisionsRemaining ?>/<?= $order['revisions_included'] ?></span>
                                    <span class="stat-label">Remaining</span>
                                </div>
                            </div>
                            
                            <?php if (!empty($revisionRequests)): ?>
                            <div class="revision-table-container">
                                <table class="revision-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                            <th>Response</th>
                                            <th>Response Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($revisionRequests as $index => $revision): ?>
                                        <tr>
                                            <td><?= count($revisionRequests) - $index ?></td>
                                            <td><?= date('M d, Y', strtotime($revision['request_date'])) ?></td>
                                            <td class="revision-desc"><?= htmlspecialchars(substr($revision['revision_notes'], 0, 100)) ?><?= strlen($revision['revision_notes']) > 100 ? '...' : '' ?></td>
                                            <td>
                                                <span class="badge <?= $revision['request_status'] === 'Accepted' ? 'badge-success' : ($revision['request_status'] === 'Rejected' ? 'badge-danger' : 'badge-warning') ?>">
                                                    <?= $revision['request_status'] ?>
                                                </span>
                                            </td>
                                            <td class="revision-response"><?= $revision['freelancer_response'] ? htmlspecialchars(substr($revision['freelancer_response'], 0, 50)) . (strlen($revision['freelancer_response']) > 50 ? '...' : '') : '-' ?></td>
                                            <td><?= $revision['response_date'] ? date('M d, Y', strtotime($revision['response_date'])) : '-' ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <p class="no-revisions-text">No revision requests have been made for this order.</p>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                    
                    <?php if ($order['status'] === 'Cancelled'): ?>
                        <section class="detail-card cancelled-info">
                            <h2>Cancellation Information</h2>
                            <p><strong>Status:</strong> Order Cancelled</p>
                            <?php if ($order['deliverable_notes']): ?>
                                <p><strong>Reason:</strong> <?= htmlspecialchars($order['deliverable_notes']) ?></p>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                </div>
                
                <div class="order-sidebar">
                    <section class="detail-card pricing-card">
                        <h2>Order Summary</h2>
                        <div class="pricing-details">
                            <div class="pricing-row">
                                <span>Service Price</span>
                                <span>$<?= number_format($order['price'] / 1.05, 2) ?></span>
                            </div>
                            <div class="pricing-row">
                                <span>Service Fee (5%)</span>
                                <span>$<?= number_format($order['price'] - ($order['price'] / 1.05), 2) ?></span>
                            </div>
                            <div class="pricing-row total">
                                <span>Total</span>
                                <span>$<?= number_format($order['price'], 2) ?></span>
                            </div>
                        </div>
                        <div class="payment-info">
                            <p><strong>Payment Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
                        </div>
                    </section>
                    
                    <section class="detail-card dates-card">
                        <h2>Order Timeline</h2>
                        <div class="order-timeline">
                            <?php
                            $timelineEvents = [
                                [
                                    'status' => 'placed',
                                    'label' => 'Order Placed',
                                    'date' => $order['order_date'],
                                    'completed' => true,
                                    'description' => 'Order was placed by client'
                                ],
                                [
                                    'status' => 'started',
                                    'label' => 'Work Started',
                                    'date' => in_array($order['status'], ['In Progress', 'Delivered', 'Revision Requested', 'Completed']) ? $order['order_date'] : null,
                                    'completed' => in_array($order['status'], ['In Progress', 'Delivered', 'Revision Requested', 'Completed']),
                                    'description' => 'Freelancer started working'
                                ],
                                [
                                    'status' => 'delivered',
                                    'label' => 'Delivered',
                                    'date' => $order['actual_delivery_date'] ?? null,
                                    'completed' => in_array($order['status'], ['Delivered', 'Completed']),
                                    'description' => 'Work delivered for review'
                                ],
                                [
                                    'status' => 'completed',
                                    'label' => 'Completed',
                                    'date' => $order['completion_date'] ?? null,
                                    'completed' => $order['status'] === 'Completed',
                                    'description' => 'Order marked as complete'
                                ]
                            ];
                            
                            if ($order['status'] === 'Cancelled') {
                                $timelineEvents = [
                                    [
                                        'status' => 'placed',
                                        'label' => 'Order Placed',
                                        'date' => $order['order_date'],
                                        'completed' => true,
                                        'description' => 'Order was placed'
                                    ],
                                    [
                                        'status' => 'cancelled',
                                        'label' => 'Cancelled',
                                        'date' => $order['cancelled_date'] ?? null,
                                        'completed' => true,
                                        'description' => 'Order was cancelled'
                                    ]
                                ];
                            }
                            
                            $totalEvents = count($timelineEvents);
                            foreach ($timelineEvents as $index => $event):
                                $isLast = ($index === $totalEvents - 1);
                                $statusClass = $event['status'] === 'cancelled' ? 'cancelled' : '';
                            ?>
                            <div class="timeline-event <?= $event['completed'] ? 'completed' : 'pending' ?> <?= $statusClass ?> <?= $isLast ? 'last' : '' ?>">
                                <div class="timeline-icon <?= $statusClass ?>">
                                    <?php if ($event['completed']): ?>
                                        <?= $event['status'] === 'cancelled' ? '&#10007;' : '&#10003;' ?>
                                    <?php else: ?>
                                        &#9679;
                                    <?php endif; ?>
                                </div>
                                <?php if (!$isLast): ?>
                                <div class="timeline-connector"></div>
                                <?php endif; ?>
                                <div class="timeline-content">
                                    <span class="timeline-title"><?= $event['label'] ?></span>
                                    <?php if ($event['date']): ?>
                                    <span class="timeline-date"><?= date('M d, Y', strtotime($event['date'])) ?></span>
                                    <?php endif; ?>
                                    <span class="timeline-desc"><?= $event['description'] ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="revisions-info">
                            <span class="timeline-label">Revisions Used</span>
                            <span class="revisions-count"><?= $revisionsUsed ?> / <?= $order['revisions_included'] ?></span>
                        </div>
                    </section>
                    
                    <section class="detail-card actions-card">
                        <h2>Actions</h2>
                        
                        <?php if ($order['status'] === 'Pending' && $userRole === 'Client'): ?>
                            <div class="action-buttons">
                                <a href="cancel-order.php?id=<?= htmlspecialchars($orderId) ?>" class="btn btn-danger btn-full">Cancel Order</a>
                                <p class="action-hint">Cancel this order and receive a full refund.</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($order['status'] === 'Pending' && $userRole === 'Freelancer'): ?>
                            <form method="POST" class="action-form">
                                <input type="hidden" name="action" value="start_working">
                                <button type="submit" class="btn btn-primary btn-full">Start Working</button>
                                <p class="action-hint">Accept this order and begin working on it.</p>
                            </form>
                        <?php endif; ?>
                        
                        <?php if (in_array($order['status'], ['In Progress', 'Revision Requested']) && $userRole === 'Freelancer'): ?>
                            <div class="action-buttons">
                                <a href="upload-delivery.php?id=<?= htmlspecialchars($orderId) ?>" class="btn btn-success btn-full">
                                    <?= $order['status'] === 'Revision Requested' ? 'Upload Revised Delivery' : 'Upload Delivery' ?>
                                </a>
                                <p class="action-hint">Submit your completed work for the client to review.</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($order['status'] === 'Delivered' && $userRole === 'Client'): ?>
                            <div class="action-buttons">
                                <a href="complete-order.php?id=<?= htmlspecialchars($orderId) ?>" class="btn btn-success btn-full">Mark as Completed</a>
                                <p class="action-hint">Finalize this order if you're satisfied with the delivery.</p>
                            </div>
                            
                            <?php if ($revisionsRemaining > 0): ?>
                                <hr>
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="action" value="request_revision">
                                    <div class="form-group">
                                        <label for="revision_notes">Request Revision (<?= $revisionsRemaining ?> remaining):</label>
                                        <textarea name="revision_notes" id="revision_notes" rows="3" placeholder="Describe what changes you need..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-warning btn-full">Request Revision</button>
                                </form>
                            <?php else: ?>
                                <p class="no-revisions">No revisions remaining for this order.</p>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if ($order['status'] === 'Revision Requested' && $userRole === 'Freelancer'): ?>
                            <div class="revision-actions">
                                <p class="action-note">Client has requested a revision. You can either accept and upload revised work, or reject the request.</p>
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="action" value="reject_revision">
                                    <div class="form-group">
                                        <label for="reject_reason">Reason for rejection:</label>
                                        <textarea name="reject_reason" id="reject_reason" rows="2" placeholder="Explain why you're rejecting this revision request..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-danger btn-full">Reject Revision</button>
                                </form>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (in_array($order['status'], ['Completed', 'Cancelled'])): ?>
                            <p class="status-note">
                                <?php if ($order['status'] === 'Completed'): ?>
                                    This order has been completed. Thank you for using Freelance Marketplace!
                                <?php else: ?>
                                    This order has been cancelled.
                                    <?php if (!empty($order['cancellation_reason'])): ?>
                                        <br><strong>Reason:</strong> <?= htmlspecialchars($order['cancellation_reason']) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($order['cancelled_date'])): ?>
                                        <br><strong>Cancelled on:</strong> <?= date('F j, Y', strtotime($order['cancelled_date'])) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        
                        <a href="orders.php" class="btn btn-secondary btn-full">Back to My Orders</a>
                    </section>
                </div>
            </div>
        <?php endif; ?>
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
