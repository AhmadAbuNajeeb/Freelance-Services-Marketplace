<?php

session_start();
require_once 'db.php.inc';


if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user']['id'];
$userRole = $_SESSION['user']['role'];


$successMessage = $_SESSION['order_success'] ?? '';
$errorMessage = $_SESSION['order_error'] ?? '';
unset($_SESSION['order_success']);
unset($_SESSION['order_error']);


$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';
$validStatuses = ['Pending', 'In Progress', 'Delivered', 'Completed', 'Revision Requested', 'Cancelled'];
if (!empty($statusFilter) && !in_array($statusFilter, $validStatuses)) {
    $statusFilter = '';  
}




try {
    
    
    $whereClause = $userRole === 'Client' ? 'o.client_id = ?' : 'o.freelancer_id = ?';
    $params = [$userId];
    
    
    if (!empty($statusFilter)) {
        $whereClause .= ' AND o.status = ?';
        $params[] = $statusFilter;
    }
    
    
    $sql = "
        SELECT o.*, 
               s.category,
               client.first_name as client_first, client.last_name as client_last, client.profile_photo as client_photo,
               freelancer.first_name as freelancer_first, freelancer.last_name as freelancer_last, freelancer.profile_photo as freelancer_photo
        FROM orders o
        JOIN services s ON o.service_id = s.service_id
        JOIN users client ON o.client_id = client.user_id
        JOIN users freelancer ON o.freelancer_id = freelancer.user_id
        WHERE $whereClause
        ORDER BY o.order_date DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $orders = [];
    $errorMessage = 'Error loading orders.';
}


$totalOrders = count($orders);
$pendingOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Pending'));
$inProgressOrders = count(array_filter($orders, fn($o) => $o['status'] === 'In Progress'));
$completedOrders = count(array_filter($orders, fn($o) => $o['status'] === 'Completed'));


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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders - Freelance Marketplace</title>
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
        <div class="page-header">
            <div class="page-title">
                <h1>My Orders</h1>
                <p><?= $userRole === 'Client' ? 'Track your placed orders' : 'Manage orders assigned to you' ?></p>
            </div>
        </div>
        
        <?php if ($successMessage): ?>
            <div class="alert alert-success"><?= htmlspecialchars($successMessage) ?></div>
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
            <div class="alert alert-error"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>
        
        <div class="stats-row">
            <div class="stat-card">
                <span class="stat-value"><?= $totalOrders ?></span>
                <span class="stat-label">Total Orders</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= $pendingOrders ?></span>
                <span class="stat-label">Pending</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= $inProgressOrders ?></span>
                <span class="stat-label">In Progress</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?= $completedOrders ?></span>
                <span class="stat-label">Completed</span>
            </div>
        </div>
        
        <div class="filter-section">
            <form method="GET" action="orders.php" class="filter-form">
                <label for="status-filter">Filter by Status:</label>
                <select name="status" id="status-filter" onchange="this.form.submit()">
                    <option value="">All Orders</option>
                    <?php foreach ($validStatuses as $status): ?>
                        <option value="<?= $status ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                            <?= $status ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="btn btn-small">Apply</button></noscript>
            </form>
            
            <?php if (!empty($statusFilter)): ?>
                <a href="orders.php" class="clear-filter">Clear Filter</a>
            <?php endif; ?>
        </div>
        
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <h2>No Orders Found</h2>
                <?php if (!empty($statusFilter)): ?>
                    <p>No orders with status "<?= htmlspecialchars($statusFilter) ?>".</p>
                    <a href="orders.php" class="btn btn-primary">View All Orders</a>
                <?php else: ?>
                    <p><?= $userRole === 'Client' ? 'You haven\'t placed any orders yet.' : 'No orders have been assigned to you yet.' ?></p>
                    <?php if ($userRole === 'Client'): ?>
                        <a href="services.php" class="btn btn-primary">Browse Services</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="orders-table-wrapper">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Service</th>
                            <th><?= $userRole === 'Client' ? 'Freelancer' : 'Client' ?></th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Order Date</th>
                            <th>Expected Delivery</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <a href="order-details.php?id=<?= htmlspecialchars($order['order_id']) ?>" class="order-id-link">
                                        #<?= htmlspecialchars($order['order_id']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="service-info">
                                        <span class="service-title"><?= htmlspecialchars($order['service_title']) ?></span>
                                        <span class="service-category"><?= htmlspecialchars($order['category']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <?php if ($userRole === 'Client'): ?>
                                            <img src="<?= htmlspecialchars($order['freelancer_photo'] ?: 'images/default-avatar.svg') ?>" alt="Freelancer" class="user-avatar">
                                            <span><?= htmlspecialchars($order['freelancer_first'] . ' ' . $order['freelancer_last']) ?></span>
                                        <?php else: ?>
                                            <img src="<?= htmlspecialchars($order['client_photo'] ?: 'images/default-avatar.svg') ?>" alt="Client" class="user-avatar">
                                            <span><?= htmlspecialchars($order['client_first'] . ' ' . $order['client_last']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="price">$<?= number_format($order['price'], 2) ?></td>
                                <td>
                                    <span class="badge <?= getStatusBadgeClass($order['status']) ?>">
                                        <?= htmlspecialchars($order['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($order['order_date'])) ?></td>
                                <td><?= date('M d, Y', strtotime($order['expected_delivery'])) ?></td>
                                <td>
                                    <a href="order-details.php?id=<?= htmlspecialchars($order['order_id']) ?>" class="btn btn-small btn-view">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
