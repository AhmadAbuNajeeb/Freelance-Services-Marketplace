<?php

session_start();
require_once 'db.php.inc';


$categories = [
    'Web Development',
    'Graphic Design',
    'Writing & Translation',
    'Digital Marketing',
    'Video & Animation',
    'Music & Audio',
    'Business Consulting',
    'Tutoring & Education'
];


$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));  
$perPage = 12;  


$validSorts = ['newest', 'oldest', 'price_low', 'price_high'];
if (!in_array($sort, $validSorts)) {
    $sort = 'newest';
}


if (!empty($category) && !in_array($category, $categories)) {
    $category = '';
}





$whereClauses = ["s.status = 'Active'"];
$params = [];  


if (!empty($search)) {
    $whereClauses[] = "(s.title LIKE ? OR s.description LIKE ?)";
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
}


if (!empty($category)) {
    $whereClauses[] = "s.category = ?";
    $params[] = $category;
}


$whereSQL = implode(' AND ', $whereClauses);


$orderSQL = match($sort) {
    'oldest' => 's.created_date ASC',
    'price_low' => 's.price ASC',
    'price_high' => 's.price DESC',
    default => 's.created_date DESC'  
};




try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM services s WHERE $whereSQL");
    $countStmt->execute($params);
    $totalServices = $countStmt->fetch()['total'];
} catch (PDOException $e) {
    die('Error counting services: ' . $e->getMessage());
}


$totalPages = max(1, ceil($totalServices / $perPage));
$page = min($page, $totalPages);  
$offset = ($page - 1) * $perPage;  




try {
    $sql = "
        SELECT s.*, u.first_name, u.last_name, u.profile_photo
        FROM services s
        JOIN users u ON s.freelancer_id = u.user_id
        WHERE $whereSQL
        ORDER BY $orderSQL
        LIMIT $perPage OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    die('Error fetching services: ' . $e->getMessage());
}






$featuredServices = [];
if (empty($search) && empty($category)) {
    try {
        $featuredStmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.profile_photo
            FROM services s
            JOIN users u ON s.freelancer_id = u.user_id
            WHERE s.status = 'Active' AND s.featured_status = 'Yes'
            ORDER BY s.created_date DESC
            LIMIT 6
        ");
        $featuredStmt->execute();
        $featuredServices = $featuredStmt->fetchAll();
    } catch (PDOException $e) {
        
        $featuredServices = [];
    }
}


function buildUrl($params) {
    $base = 'services.php';
    $query = array_filter($params, fn($v) => $v !== '' && $v !== null);
    if (empty($query)) return $base;
    return $base . '?' . http_build_query($query);
}


$currentParams = [
    'q' => $search,
    'category' => $category,
    'sort' => $sort !== 'newest' ? $sort : ''
];


$currentPage_nav = basename($_SERVER['PHP_SELF']);
function isActive($page) {
    global $currentPage_nav;
    return $currentPage_nav === $page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Browse Services - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/services-browse.css">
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
        <h1>Browse Services</h1>
        
        
        <form method="GET" action="services.php" class="filter-bar">
            <div class="filter-row">
                <div class="search-input">
                    <input type="text" name="q" placeholder="Search services..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="category-select">
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" 
                                <?= $category === $cat ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="sort-select">
                    <select name="sort">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                        <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-filter">Search</button>
            </div>
        </form>
        
        
        <?php if (!empty($search) || !empty($category)): ?>
            <div class="active-filters">
                <?php if (!empty($search)): ?>
                    <span class="filter-tag">
                        Search: "<?= htmlspecialchars($search) ?>"
                        <a href="<?= buildUrl(array_merge($currentParams, ['q' => '', 'page' => ''])) ?>" class="remove-filter">×</a>
                    </span>
                <?php endif; ?>
                
                <?php if (!empty($category)): ?>
                    <span class="filter-tag">
                        Category: <?= htmlspecialchars($category) ?>
                        <a href="<?= buildUrl(array_merge($currentParams, ['category' => '', 'page' => ''])) ?>" class="remove-filter">×</a>
                    </span>
                <?php endif; ?>
                
                <a href="services.php" class="clear-all">Clear All Filters</a>
            </div>
        <?php endif; ?>
        
        
        <div class="results-summary">
            <?php if (!empty($search)): ?>
                <p>Search results for "<strong><?= htmlspecialchars($search) ?></strong>"</p>
            <?php endif; ?>
            <span class="result-count"><?= $totalServices ?> service<?= $totalServices !== 1 ? 's' : '' ?> found</span>
        </div>
        
        
        <?php if (!empty($featuredServices)): ?>
            <section class="featured-section">
                <h2 class="section-heading">★ Featured Services</h2>
                <div class="featured-grid">
                    <?php foreach ($featuredServices as $featured): ?>
                        <article class="service-card featured">
                            <a href="view-service.php?id=<?= htmlspecialchars($featured['service_id']) ?>" class="card-image">
                                <img src="<?= htmlspecialchars($featured['image_1'] ?: 'images/default-service.jpg') ?>" 
                                     alt="<?= htmlspecialchars($featured['title']) ?>">
                                <span class="featured-badge">★ Featured</span>
                            </a>
                            <div class="card-body">
                                <span class="card-category"><?= htmlspecialchars($featured['category']) ?></span>
                                <h3 class="card-title">
                                    <a href="view-service.php?id=<?= htmlspecialchars($featured['service_id']) ?>">
                                        <?= htmlspecialchars($featured['title']) ?>
                                    </a>
                                </h3>
                                <div class="card-freelancer">
                                    <img src="<?= htmlspecialchars($featured['profile_photo'] ?: 'images/default-avatar.svg') ?>" 
                                         alt="<?= htmlspecialchars($featured['first_name']) ?>" class="freelancer-photo">
                                    <span class="freelancer-name"><?= htmlspecialchars($featured['first_name'] . ' ' . $featured['last_name']) ?></span>
                                </div>
                            </div>
                            <div class="card-footer">
                                <span class="card-price">Starting at $<?= number_format($featured['price'], 0) ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
        
        
        <section class="services-section">
            <?php if (!empty($featuredServices)): ?>
                <h2 class="section-heading">All Services</h2>
            <?php endif; ?>
            
            <?php if (empty($services)): ?>
                <div class="no-results">
                    <h3>No Services Found</h3>
                    <p>We couldn't find any services matching your criteria.</p>
                    <a href="services.php" class="btn-primary">Show All Services</a>
                </div>
            <?php else: ?>
                <div class="services-grid">
                    <?php foreach ($services as $service): ?>
                        <article class="service-card <?= $service['featured_status'] === 'Yes' ? 'featured' : '' ?>">
                            <a href="view-service.php?id=<?= htmlspecialchars($service['service_id']) ?>" class="card-image">
                                <img src="<?= htmlspecialchars($service['image_1'] ?: 'images/default-service.jpg') ?>" 
                                     alt="<?= htmlspecialchars($service['title']) ?>">
                                <?php if ($service['featured_status'] === 'Yes'): ?>
                                    <span class="featured-badge">★ Featured</span>
                                <?php endif; ?>
                            </a>
                            <div class="card-body">
                                <span class="card-category"><?= htmlspecialchars($service['category']) ?></span>
                                <h3 class="card-title">
                                    <a href="view-service.php?id=<?= htmlspecialchars($service['service_id']) ?>">
                                        <?= htmlspecialchars($service['title']) ?>
                                    </a>
                                </h3>
                                <div class="card-freelancer">
                                    <img src="<?= htmlspecialchars($service['profile_photo'] ?: 'images/default-avatar.svg') ?>" 
                                         alt="<?= htmlspecialchars($service['first_name']) ?>" class="freelancer-photo">
                                    <span class="freelancer-name"><?= htmlspecialchars($service['first_name'] . ' ' . $service['last_name']) ?></span>
                                </div>
                            </div>
                            <div class="card-footer">
                                <span class="card-price">Starting at $<?= number_format($service['price'], 0) ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                
                
                <?php if ($totalPages > 1): ?>
                    <nav class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?= buildUrl(array_merge($currentParams, ['page' => $page - 1])) ?>" class="page-link prev">← Previous</a>
                        <?php else: ?>
                            <span class="page-link prev disabled">← Previous</span>
                        <?php endif; ?>
                        
                        <div class="page-numbers">
                            <?php
                            
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            if ($startPage > 1): ?>
                                <a href="<?= buildUrl(array_merge($currentParams, ['page' => 1])) ?>" class="page-link">1</a>
                                <?php if ($startPage > 2): ?>
                                    <span class="page-ellipsis">...</span>
                                <?php endif; ?>
                            <?php endif;
                            
                            for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <?php if ($i == $page): ?>
                                    <span class="page-link current"><?= $i ?></span>
                                <?php else: ?>
                                    <a href="<?= buildUrl(array_merge($currentParams, ['page' => $i])) ?>" class="page-link"><?= $i ?></a>
                                <?php endif; ?>
                            <?php endfor;
                            
                            if ($endPage < $totalPages): ?>
                                <?php if ($endPage < $totalPages - 1): ?>
                                    <span class="page-ellipsis">...</span>
                                <?php endif; ?>
                                <a href="<?= buildUrl(array_merge($currentParams, ['page' => $totalPages])) ?>" class="page-link"><?= $totalPages ?></a>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= buildUrl(array_merge($currentParams, ['page' => $page + 1])) ?>" class="page-link next">Next →</a>
                        <?php else: ?>
                            <span class="page-link next disabled">Next →</span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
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
