<?php

session_start();
require_once 'db.php.inc';


if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}


if ($_SESSION['user']['role'] !== 'Freelancer') {
    header('Location: services.php');
    exit;
}

$userId = $_SESSION['user']['id'];


$successMessage = $_SESSION['service_success'] ?? '';
$errorMessage = $_SESSION['service_error'] ?? '';
unset($_SESSION['service_success']);
unset($_SESSION['service_error']);




if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $serviceId = $_POST['service_id'] ?? '';
    $action = $_POST['action'];
    
    
    $stmt = $pdo->prepare('SELECT * FROM services WHERE service_id = ? AND freelancer_id = ?');
    $stmt->execute([$serviceId, $userId]);
    $service = $stmt->fetch();
    
    if ($service) {
        if ($action === 'activate') {
            
            $stmt = $pdo->prepare('UPDATE services SET status = "Active" WHERE service_id = ?');
            $stmt->execute([$serviceId]);
            $_SESSION['service_success'] = 'Service activated successfully!';
            
        } elseif ($action === 'deactivate') {
            
            $stmt = $pdo->prepare('UPDATE services SET status = "Inactive", featured_status = "No" WHERE service_id = ?');
            $stmt->execute([$serviceId]);
            $_SESSION['service_success'] = 'Service deactivated successfully!';
            
        } elseif ($action === 'toggle_featured') {
            $newFeatured = $_POST['featured'] ?? 'No';
            
            if ($newFeatured === 'Yes') {
                
                if ($service['status'] !== 'Active') {
                    $_SESSION['service_error'] = 'Only active services can be featured.';
                } else {
                    
                    $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM services WHERE freelancer_id = ? AND featured_status = "Yes"');
                    $stmt->execute([$userId]);
                    $featuredCount = $stmt->fetch()['count'];
                    
                    if ($featuredCount >= 3) {
                        $_SESSION['service_error'] = 'Maximum of 3 featured services allowed. Please unfeature another service first.';
                    } else {
                        $stmt = $pdo->prepare('UPDATE services SET featured_status = "Yes" WHERE service_id = ?');
                        $stmt->execute([$serviceId]);
                        $_SESSION['service_success'] = 'Service marked as featured!';
                    }
                }
            } else {
                
                $stmt = $pdo->prepare('UPDATE services SET featured_status = "No" WHERE service_id = ?');
                $stmt->execute([$serviceId]);
                $_SESSION['service_success'] = 'Service unfeatured successfully!';
            }
        }
    } else {
        $_SESSION['service_error'] = 'Service not found or access denied.';
    }
    
    
    header('Location: my-services.php');
    exit;
}




try {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE freelancer_id = ? ORDER BY created_date DESC');
    $stmt->execute([$userId]);
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    die('Error fetching services: ' . $e->getMessage());
}




$totalServices = count($services);
$activeServices = count(array_filter($services, fn($s) => $s['status'] === 'Active'));
$inactiveServices = count(array_filter($services, fn($s) => $s['status'] === 'Inactive'));
$featuredServices = count(array_filter($services, fn($s) => $s['featured_status'] === 'Yes'));


try {
    $stmt = $pdo->prepare('SELECT SUM(price) as total FROM orders WHERE freelancer_id = ? AND status = "Completed"');
    $stmt->execute([$userId]);
    $totalEarnings = $stmt->fetch()['total'] ?? 0;
} catch (PDOException $e) {
    $totalEarnings = 0;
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
    <title>My Services - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/my-services.css">
</head>
<body>


<a href="#main-content" class="skip-link">Skip to main content</a>

<header class="header">
    <div class="logo">
        <a href="index.php">Freelance Marketplace</a>
    </div>
    <div class="user-controls">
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
            <li><a class="<?= isActive('my-services.php') ?>" href="my-services.php">My Services</a></li>
            <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
            <li><a class="<?= isActive('profile.php') ?>" href="profile.php">My Profile</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>
    
    <main id="main-content" class="content">
        <div class="page-header">
            <div class="page-title">
                <h1>My Services</h1>
                <p>Manage your service listings</p>
            </div>
            <a href="create-service.php" class="btn btn-primary">+ Create New Service</a>
        </div>
        
        <?php if ($successMessage): ?>
            <div class="success-message">
                ✓ <?= htmlspecialchars($successMessage) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
            <div class="error-message">
                ✗ <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>
        
        
        <div class="stats-row">
            <div class="stat-card">
                <span class="stat-number"><?= $totalServices ?></span>
                <span class="stat-label">Total Services</span>
            </div>
            <div class="stat-card active">
                <span class="stat-number"><?= $activeServices ?></span>
                <span class="stat-label">Active</span>
            </div>
            <div class="stat-card inactive">
                <span class="stat-number"><?= $inactiveServices ?></span>
                <span class="stat-label">Inactive</span>
            </div>
            <div class="stat-card featured">
                <span class="stat-number"><?= $featuredServices ?>/3</span>
                <span class="stat-label">Featured</span>
            </div>
            <div class="stat-card earnings">
                <span class="stat-number">$<?= number_format($totalEarnings, 0) ?></span>
                <span class="stat-label">Total Earnings</span>
            </div>
        </div>
        
        
        <?php if (empty($services)): ?>
            <div class="empty-state">
                <h3>No Services Yet</h3>
                <p>You haven't created any services yet. Start offering your skills to clients!</p>
                <a href="create-service.php" class="btn btn-primary">Create Your First Service</a>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="services-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Service Title</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Featured</th>
                            <th>Created Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $service): ?>
                            <tr class="<?= $service['status'] === 'Inactive' ? 'row-inactive' : '' ?>">
                                <td class="td-image">
                                    <img src="<?= htmlspecialchars($service['image_1'] ?: 'images/default-service.jpg') ?>" 
                                         alt="<?= htmlspecialchars($service['title']) ?>"
                                         class="service-thumbnail">
                                </td>
                                <td class="td-title">
                                    <a href="view-service.php?id=<?= htmlspecialchars($service['service_id']) ?>" 
                                       class="service-link">
                                        <?= htmlspecialchars($service['title']) ?>
                                    </a>
                                </td>
                                <td class="td-category">
                                    <span class="category-badge"><?= htmlspecialchars($service['category']) ?></span>
                                    <span class="subcategory"><?= htmlspecialchars($service['subcategory']) ?></span>
                                </td>
                                <td class="td-price">
                                    $<?= number_format($service['price'], 2) ?>
                                </td>
                                <td class="td-status">
                                    <span class="status-badge <?= strtolower($service['status']) ?>">
                                        <?= $service['status'] ?>
                                    </span>
                                </td>
                                <td class="td-featured">
                                    <?php if ($service['featured_status'] === 'Yes'): ?>
                                        <span class="featured-star">Featured</span>
                                    <?php else: ?>
                                        <span class="not-featured">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="td-date">
                                    <?= date('M d, Y', strtotime($service['created_date'])) ?>
                                </td>
                                <td class="td-actions">
                                    <div class="action-buttons">
                                        <a href="edit-service.php?id=<?= htmlspecialchars($service['service_id']) ?>" 
                                           class="btn-action btn-edit" title="Edit Service">
                                            Edit
                                        </a>
                                        
                                        <?php if ($service['status'] === 'Active'): ?>
                                            <form method="POST" action="my-services.php" class="action-form">
                                                <input type="hidden" name="service_id" value="<?= htmlspecialchars($service['service_id']) ?>">
                                                <input type="hidden" name="action" value="deactivate">
                                                <button type="submit" class="btn-action btn-deactivate" title="Deactivate Service">
                                                    Deactivate
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" action="my-services.php" class="action-form">
                                                <input type="hidden" name="service_id" value="<?= htmlspecialchars($service['service_id']) ?>">
                                                <input type="hidden" name="action" value="activate">
                                                <button type="submit" class="btn-action btn-activate" title="Activate Service">
                                                    Activate
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($service['status'] === 'Active'): ?>
                                            <?php if ($service['featured_status'] === 'Yes'): ?>
                                                <form method="POST" action="my-services.php" class="action-form">
                                                    <input type="hidden" name="service_id" value="<?= htmlspecialchars($service['service_id']) ?>">
                                                    <input type="hidden" name="action" value="toggle_featured">
                                                    <input type="hidden" name="featured" value="No">
                                                    <button type="submit" class="btn-action btn-unfeature" title="Remove Featured">
                                                        Unfeature
                                                    </button>
                                                </form>
                                            <?php elseif ($featuredServices < 3): ?>
                                                <form method="POST" action="my-services.php" class="action-form">
                                                    <input type="hidden" name="service_id" value="<?= htmlspecialchars($service['service_id']) ?>">
                                                    <input type="hidden" name="action" value="toggle_featured">
                                                    <input type="hidden" name="featured" value="Yes">
                                                    <button type="submit" class="btn-action btn-feature" title="Mark as Featured">
                                                        Feature
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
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
