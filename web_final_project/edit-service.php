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
$errors = [];       
$fieldErrors = [];   
$successMessage = '';





if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['service_error'] = 'No service specified.';
    header('Location: my-services.php');
    exit;
}

$serviceId = $_GET['id'];






try {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE service_id = ? AND freelancer_id = ?');
    $stmt->execute([$serviceId, $userId]);
    $service = $stmt->fetch();
    
    if (!$service) {
        
        $_SESSION['service_error'] = 'Service not found or you do not have permission to edit it.';
        header('Location: my-services.php');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['service_error'] = 'Error loading service: ' . $e->getMessage();
    header('Location: my-services.php');
    exit;
}






$categories = [
    'Web Development' => [
        'Frontend Development',
        'Backend Development', 
        'Full Stack Development',
        'WordPress Development',
        'E-commerce Development',
        'Mobile App Development',
        'Bug Fixes'
    ],
    'Graphic Design' => [
        'Logo Design',
        'Brand Identity',
        'Web Design',
        'Print Design',
        'Illustration',
        'UI/UX Design'
    ],
    'Writing & Translation' => [
        'Article Writing',
        'Blog Writing',
        'Copywriting',
        'Proofreading',
        'Translation',
        'Technical Writing'
    ],
    'Digital Marketing' => [
        'SEO',
        'Social Media Marketing',
        'Email Marketing',
        'Content Marketing',
        'PPC Advertising'
    ],
    'Video & Animation' => [
        'Video Editing',
        'Animation',
        'Whiteboard Animation',
        'Video Production',
        'Motion Graphics'
    ],
    'Music & Audio' => [
        'Voice Over',
        'Music Production',
        'Audio Editing',
        'Podcast Editing',
        'Sound Design'
    ],
    'Business Consulting' => [
        'Business Planning',
        'Financial Consulting',
        'Legal Consulting',
        'HR Consulting',
        'Market Research'
    ],
    'Tutoring & Education' => [
        'Online Tutoring',
        'Course Creation',
        'Language Teaching',
        'Academic Writing',
        'Test Preparation'
    ]
];








$stmt = $pdo->prepare('SELECT COUNT(*) as count FROM services WHERE freelancer_id = ? AND featured_status = "Yes" AND service_id != ?');
$stmt->execute([$userId, $serviceId]);
$otherFeaturedCount = $stmt->fetch()['count'];




if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_service'])) {
    
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $subcategory = trim($_POST['subcategory'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $deliveryTime = trim($_POST['delivery_time'] ?? '');
    $revisions = trim($_POST['revisions'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $status = trim($_POST['status'] ?? 'Active');
    $featured = isset($_POST['featured']) ? 'Yes' : 'No'; 
    
    
    $deleteImages = $_POST['delete_image'] ?? [];
    
    
    
    

    
    
    if (empty($title)) {
        $errors[] = "Service title is required.";
        $fieldErrors['title'] = true;
    } elseif (strlen($title) < 10 || strlen($title) > 100) {
        $errors[] = "Service title must be 10-100 characters.";
        $fieldErrors['title'] = true;
    } else {
        
        $stmt = $pdo->prepare('SELECT service_id FROM services WHERE freelancer_id = ? AND title = ? AND service_id != ?');
        $stmt->execute([$userId, $title, $serviceId]);
        if ($stmt->fetch()) {
            $errors[] = "You already have another service with this title. Please use a different title.";
            $fieldErrors['title'] = true;
        }
    }
    
    
    if (empty($category)) {
        $errors[] = "Category is required.";
        $fieldErrors['category'] = true;
    } elseif (!array_key_exists($category, $categories)) {
        $errors[] = "Invalid category selected.";
        $fieldErrors['category'] = true;
    }
    
    
    if (empty($subcategory)) {
        $errors[] = "Subcategory is required.";
        $fieldErrors['subcategory'] = true;
    } elseif (!empty($category) && array_key_exists($category, $categories)) {
        if (!in_array($subcategory, $categories[$category])) {
            $errors[] = "Invalid subcategory for selected category.";
            $fieldErrors['subcategory'] = true;
        }
    }
    
    
    if (empty($description)) {
        $errors[] = "Description is required.";
        $fieldErrors['description'] = true;
    } elseif (strlen($description) < 50 || strlen($description) > 2000) {
        $errors[] = "Description must be 50-2000 characters. Current: " . strlen($description);
        $fieldErrors['description'] = true;
    }
    
    
    if (empty($deliveryTime)) {
        $errors[] = "Delivery time is required.";
        $fieldErrors['delivery_time'] = true;
    } elseif (!is_numeric($deliveryTime) || (int)$deliveryTime < 1 || (int)$deliveryTime > 90) {
        $errors[] = "Delivery time must be 1-90 days.";
        $fieldErrors['delivery_time'] = true;
    }
    
    
    if ($revisions === '') {
        $errors[] = "Number of revisions is required.";
        $fieldErrors['revisions'] = true;
    } elseif (!is_numeric($revisions) || (int)$revisions < 0 || (int)$revisions > 10) {
        $errors[] = "Revisions must be 0-10.";
        $fieldErrors['revisions'] = true;
    }
    
    
    if (empty($price)) {
        $errors[] = "Price is required.";
        $fieldErrors['price'] = true;
    } elseif (!is_numeric($price) || (float)$price < 5 || (float)$price > 10000) {
        $errors[] = "Price must be $5 - $10,000.";
        $fieldErrors['price'] = true;
    }
    
    
    if (!in_array($status, ['Active', 'Inactive'])) {
        $errors[] = "Invalid status.";
        $fieldErrors['status'] = true;
    }
    
    
    
    
    
    
    if ($featured === 'Yes') {
        
        if ($status === 'Inactive') {
            $errors[] = "Inactive services cannot be featured. Please set status to Active first.";
            $featured = 'No';
        } else {
            
            if ($service['featured_status'] !== 'Yes' && $otherFeaturedCount >= 3) {
                $errors[] = "Maximum of 3 featured services allowed. Please unfeature another service first.";
                $featured = 'No';
            }
        }
    }
    
    
    if ($status === 'Inactive') {
        $featured = 'No';
    }
    
    
    
    
    
    
    $image1 = $service['image_1'];
    $image2 = $service['image_2'];
    $image3 = $service['image_3'];
    
    
    if (in_array('1', $deleteImages) && $image1) {
        if (file_exists($image1)) @unlink($image1);
        $image1 = null;
    }
    if (in_array('2', $deleteImages) && $image2) {
        if (file_exists($image2)) @unlink($image2);
        $image2 = null;
    }
    if (in_array('3', $deleteImages) && $image3) {
        if (file_exists($image3)) @unlink($image3);
        $image3 = null;
    }
    
    
    $uploadDir = 'uploads/services/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $maxSize = 5 * 1024 * 1024; 
    
    for ($i = 1; $i <= 3; $i++) {
        $inputName = 'image_' . $i;
        if (isset($_FILES[$inputName]) && $_FILES[$inputName]['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES[$inputName];
            
            
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, $allowedTypes)) {
                $errors[] = "Image $i: Only JPG, PNG, GIF allowed.";
                continue;
            }
            
            
            if ($file['size'] > $maxSize) {
                $errors[] = "Image $i: Maximum file size is 5MB.";
                continue;
            }
            
            
            $oldImage = ${'image' . $i};
            if ($oldImage && file_exists($oldImage)) {
                @unlink($oldImage);
            }
            
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $serviceId . '_img' . $i . '_' . time() . '.' . $ext;
            $destination = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                ${'image' . $i} = $destination;
            } else {
                $errors[] = "Image $i: Failed to upload file.";
            }
        }
    }
    
    
    if (!$image1 && !$image2 && !$image3) {
        $errors[] = "At least one service image is required.";
    }
    
    
    
    
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('
                UPDATE services 
                SET title = ?, category = ?, subcategory = ?, description = ?, 
                    price = ?, delivery_time = ?, revisions_included = ?,
                    image_1 = ?, image_2 = ?, image_3 = ?,
                    status = ?, featured_status = ?
                WHERE service_id = ? AND freelancer_id = ?
            ');
            
            $stmt->execute([
                $title, $category, $subcategory, $description,
                $price, $deliveryTime, $revisions,
                $image1, $image2, $image3,
                $status, $featured,
                $serviceId, $userId
            ]);
            
            
            $_SESSION['service_success'] = "Service \"$title\" updated successfully!";
            header('Location: my-services.php');
            exit;
            
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
    
    
    
    $service['title'] = $title;
    $service['category'] = $category;
    $service['subcategory'] = $subcategory;
    $service['description'] = $description;
    $service['delivery_time'] = $deliveryTime;
    $service['revisions_included'] = $revisions;
    $service['price'] = $price;
    $service['status'] = $status;
    $service['featured_status'] = $featured;
    $service['image_1'] = $image1;
    $service['image_2'] = $image2;
    $service['image_3'] = $image3;
}






$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}
?>
<!-- ================================================================
     HTML SECTION
     Edit service form with: Basic Info, Pricing, Images, Status sections.
     Each field shows current value from $service (either DB or resubmitted).
     ================================================================ -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Service - <?= htmlspecialchars($service['title']) ?></title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/edit-service.css">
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
        
        <nav class="breadcrumb">
            <a href="index.php">Home</a> &raquo;
            <a href="my-services.php">My Services</a> &raquo;
            <span>Edit Service</span>
        </nav>
        
        <div class="page-header">
            <div class="page-title">
                <h1>Edit Service</h1>
                <p>Update your service details</p>
            </div>
            <a href="my-services.php" class="btn btn-secondary">← Back to My Services</a>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <strong>Please fix the following errors:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="edit-service.php?id=<?= htmlspecialchars($serviceId) ?>" 
              enctype="multipart/form-data" class="edit-service-form">
            
            
            <section class="form-section">
                <h2 class="section-title">Basic Information</h2>
                
                <div class="form-group <?= isset($fieldErrors['title']) ? 'has-error' : '' ?>">
                    <label for="title">Service Title <span class="required">*</span></label>
                    <input type="text" id="title" name="title" 
                           value="<?= htmlspecialchars($service['title']) ?>"
                           minlength="10" maxlength="100" required
                           placeholder="e.g., I will create a responsive WordPress website">
                    <span class="help-text">10-100 characters. Make it clear and descriptive.</span>
                </div>
                
                <div class="form-row">
                    <div class="form-group <?= isset($fieldErrors['category']) ? 'has-error' : '' ?>">
                        <label for="category">Category <span class="required">*</span></label>
                        <select id="category" name="category" required>
                            <option value="">Select Category</option>
                            <?php foreach (array_keys($categories) as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" 
                                    <?= $service['category'] === $cat ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group <?= isset($fieldErrors['subcategory']) ? 'has-error' : '' ?>">
                        <label for="subcategory">Subcategory <span class="required">*</span></label>
                        <select id="subcategory" name="subcategory" required>
                            <option value="">Select Subcategory</option>
                            <?php if (!empty($service['category']) && isset($categories[$service['category']])): ?>
                                <?php foreach ($categories[$service['category']] as $subcat): ?>
                                    <option value="<?= htmlspecialchars($subcat) ?>"
                                        <?= $service['subcategory'] === $subcat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($subcat) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <span class="help-text">Note: To change category, save and re-edit to update subcategories.</span>
                    </div>
                </div>
                
                <div class="form-group <?= isset($fieldErrors['description']) ? 'has-error' : '' ?>">
                    <label for="description">Description <span class="required">*</span></label>
                    <textarea id="description" name="description" rows="8"
                              minlength="50" maxlength="2000" required
                              placeholder="Describe your service in detail..."><?= htmlspecialchars($service['description']) ?></textarea>
                    <span class="help-text">50-2000 characters. Explain what you offer, your process, and what clients can expect.</span>
                </div>
            </section>
            
            
            <section class="form-section">
                <h2 class="section-title">Pricing & Delivery</h2>
                
                <div class="form-row form-row-3">
                    <div class="form-group <?= isset($fieldErrors['price']) ? 'has-error' : '' ?>">
                        <label for="price">Price ($) <span class="required">*</span></label>
                        <input type="number" id="price" name="price" 
                               value="<?= htmlspecialchars($service['price']) ?>"
                               min="5" max="10000" step="0.01" required>
                        <span class="help-text">$5 - $10,000</span>
                    </div>
                    
                    <div class="form-group <?= isset($fieldErrors['delivery_time']) ? 'has-error' : '' ?>">
                        <label for="delivery_time">Delivery Time (days) <span class="required">*</span></label>
                        <input type="number" id="delivery_time" name="delivery_time" 
                               value="<?= htmlspecialchars($service['delivery_time']) ?>"
                               min="1" max="90" required>
                        <span class="help-text">1-90 days</span>
                    </div>
                    
                    <div class="form-group <?= isset($fieldErrors['revisions']) ? 'has-error' : '' ?>">
                        <label for="revisions">Revisions Included <span class="required">*</span></label>
                        <input type="number" id="revisions" name="revisions" 
                               value="<?= htmlspecialchars($service['revisions_included']) ?>"
                               min="0" max="10" required>
                        <span class="help-text">0-10 revisions</span>
                    </div>
                </div>
            </section>
            
            
            <section class="form-section">
                <h2 class="section-title">Service Images</h2>
                <p class="section-description">Upload images that showcase your service. At least one image is required. Max 5MB each (JPG, PNG, GIF).</p>
                
                <div class="images-grid">
                    
                    <div class="image-upload-card">
                        <label class="image-label">Image 1 (Primary) <span class="required">*</span></label>
                        <?php if ($service['image_1']): ?>
                            <div class="current-image">
                                <img src="<?= htmlspecialchars($service['image_1']) ?>" alt="Current Image 1">
                                <label class="delete-checkbox">
                                    <input type="checkbox" name="delete_image[]" value="1">
                                    Delete this image
                                </label>
                            </div>
                        <?php endif; ?>
                        <div class="upload-input">
                            <input type="file" id="image_1" name="image_1" accept="image/jpeg,image/png,image/gif">
                            <span class="upload-hint"><?= $service['image_1'] ? 'Replace with new image' : 'Upload image' ?></span>
                        </div>
                    </div>
                    
                    
                    <div class="image-upload-card">
                        <label class="image-label">Image 2 (Optional)</label>
                        <?php if ($service['image_2']): ?>
                            <div class="current-image">
                                <img src="<?= htmlspecialchars($service['image_2']) ?>" alt="Current Image 2">
                                <label class="delete-checkbox">
                                    <input type="checkbox" name="delete_image[]" value="2">
                                    Delete this image
                                </label>
                            </div>
                        <?php endif; ?>
                        <div class="upload-input">
                            <input type="file" id="image_2" name="image_2" accept="image/jpeg,image/png,image/gif">
                            <span class="upload-hint"><?= $service['image_2'] ? 'Replace with new image' : 'Upload image' ?></span>
                        </div>
                    </div>
                    
                    
                    <div class="image-upload-card">
                        <label class="image-label">Image 3 (Optional)</label>
                        <?php if ($service['image_3']): ?>
                            <div class="current-image">
                                <img src="<?= htmlspecialchars($service['image_3']) ?>" alt="Current Image 3">
                                <label class="delete-checkbox">
                                    <input type="checkbox" name="delete_image[]" value="3">
                                    Delete this image
                                </label>
                            </div>
                        <?php endif; ?>
                        <div class="upload-input">
                            <input type="file" id="image_3" name="image_3" accept="image/jpeg,image/png,image/gif">
                            <span class="upload-hint"><?= $service['image_3'] ? 'Replace with new image' : 'Upload image' ?></span>
                        </div>
                    </div>
                </div>
            </section>
            
            
            <section class="form-section">
                <h2 class="section-title">Service Status</h2>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Status <span class="required">*</span></label>
                        <div class="radio-group">
                            <label class="radio-label">
                                <input type="radio" name="status" value="Active" 
                                       <?= $service['status'] === 'Active' ? 'checked' : '' ?>>
                                <span class="radio-text active-status">Active</span>
                                <span class="radio-desc">Service is visible and available for orders</span>
                            </label>
                            <label class="radio-label">
                                <input type="radio" name="status" value="Inactive"
                                       <?= $service['status'] === 'Inactive' ? 'checked' : '' ?>>
                                <span class="radio-text inactive-status">Inactive</span>
                                <span class="radio-desc">Service is hidden from listings</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Featured Status</label>
                        <div class="featured-toggle">
                            <label class="checkbox-label <?= $service['status'] === 'Inactive' ? 'disabled' : '' ?>">
                                <input type="checkbox" name="featured" value="1"
                                       <?= $service['featured_status'] === 'Yes' ? 'checked' : '' ?>
                                       <?= $service['status'] === 'Inactive' ? 'disabled' : '' ?>>
                                <span class="checkbox-text">★ Mark as Featured</span>
                            </label>
                            <span class="help-text">
                                Featured services appear prominently in search results.
                                <?php if ($service['featured_status'] !== 'Yes'): ?>
                                    (<?= $otherFeaturedCount ?>/3 slots used)
                                <?php else: ?>
                                    (Currently featured)
                                <?php endif; ?>
                            </span>
                            <?php if ($service['status'] === 'Inactive'): ?>
                                <span class="warning-text">Note: Inactive services cannot be featured.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
            
            
            <div class="form-actions">
                <a href="my-services.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" name="update_service" class="btn btn-primary">
                    Update Service
                </button>
            </div>
        </form>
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
