<?php

session_start();
require_once 'db.php.inc';


error_reporting(E_ALL);
ini_set('display_errors', 1);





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
$createdServiceId = null;





$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
if ($step < 1 || $step > 4) $step = 1; 







if (!isset($_SESSION['create_service'])) {
    $_SESSION['create_service'] = [
        'started_at' => time()
    ];
}






if (isset($_SESSION['create_service']['started_at'])) {
    $elapsed = time() - $_SESSION['create_service']['started_at'];
    if ($elapsed > 7200) { 
        
        $tempDir = 'uploads/temp/' . session_id() . '/';
        if (is_dir($tempDir)) {
            array_map('unlink', glob($tempDir . '*'));
            @rmdir($tempDir);
        }
        unset($_SESSION['create_service']);
        $_SESSION['service_error'] = "Your session expired. Please start again.";
        header('Location: create-service.php');
        exit;
    }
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







if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step1_submit'])) {
    
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $subcategory = trim($_POST['subcategory'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $deliveryTime = trim($_POST['delivery_time'] ?? '');
    $revisions = trim($_POST['revisions'] ?? '');
    $price = trim($_POST['price'] ?? '');
    
    
    
    if (empty($title)) {
        $errors[] = "Service title is required.";
        $fieldErrors['title'] = true;
    } elseif (strlen($title) < 10 || strlen($title) > 100) {
        $errors[] = "Service title must be 10-100 characters.";
        $fieldErrors['title'] = true;
    } else {
        
        $stmt = $pdo->prepare('SELECT service_id FROM services WHERE freelancer_id = ? AND title = ?');
        $stmt->execute([$userId, $title]);
        if ($stmt->fetch()) {
            $errors[] = "You already have a service with this title. Please use a different title.";
            $fieldErrors['title'] = true;
        }
    }
    
    
    $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM services WHERE freelancer_id = ? AND status = "Active"');
    $stmt->execute([$userId]);
    $activeCount = $stmt->fetch()['count'];
    if ($activeCount >= 50) {
        $errors[] = "You have reached the maximum limit of 50 active services. Please deactivate some services before creating new ones.";
    }
    
    
    if (empty($category)) {
        $errors[] = "Category is required.";
        $fieldErrors['category'] = true;
    } elseif (!array_key_exists($category, $categories)) {
        $errors[] = "Must be a valid category from predefined list.";
        $fieldErrors['category'] = true;
    }
    
    
    if (empty($subcategory)) {
        $errors[] = "Subcategory is required.";
        $fieldErrors['subcategory'] = true;
    } elseif (!empty($category) && array_key_exists($category, $categories)) {
        if (!in_array($subcategory, $categories[$category])) {
            $errors[] = "Must be a valid subcategory for selected category.";
            $fieldErrors['subcategory'] = true;
        }
    }
    
    
    if (empty($description)) {
        $errors[] = "Description is required.";
        $fieldErrors['description'] = true;
    } elseif (strlen($description) < 10 || strlen($description) > 2000) {
        $errors[] = "Description must be 10-2000 characters.";
        $fieldErrors['description'] = true;
    }
    
    
    if (empty($deliveryTime)) {
        $errors[] = "Delivery time is required.";
        $fieldErrors['delivery_time'] = true;
    } elseif (!is_numeric($deliveryTime) || $deliveryTime < 1 || $deliveryTime > 90) {
        $errors[] = "Delivery time must be 1-90 days.";
        $fieldErrors['delivery_time'] = true;
    }
    
    
    if ($revisions === '') {
        $errors[] = "Number of revisions is required.";
        $fieldErrors['revisions'] = true;
    } elseif (!is_numeric($revisions) || $revisions < 0 || $revisions > 999) {
        $errors[] = "Revisions must be 0-999.";
        $fieldErrors['revisions'] = true;
    }
    
    
    if (empty($price)) {
        $errors[] = "Price is required.";
        $fieldErrors['price'] = true;
    } elseif (!is_numeric($price) || $price < 5 || $price > 10000) {
        $errors[] = "Price must be between $5 and $10,000.";
        $fieldErrors['price'] = true;
    }
    
    
    
    $_SESSION['create_service']['step1'] = [
        'title' => $title,
        'category' => $category,
        'subcategory' => $subcategory,
        'description' => $description,
        'delivery_time' => $deliveryTime,
        'revisions' => $revisions,
        'price' => $price
    ];
    
    
    if (empty($errors)) {
        $_SESSION['create_service']['step1']['delivery_time'] = (int)$deliveryTime;
        $_SESSION['create_service']['step1']['revisions'] = (int)$revisions;
        $_SESSION['create_service']['step1']['price'] = (float)$price;
        header('Location: create-service.php?step=2');
        exit;
    }
}








if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step2_submit'])) {
    
    if (empty($_SESSION['create_service']['step1'])) {
        header('Location: create-service.php?step=1');
        exit;
    }
    
    $mainImage = $_POST['main_image'] ?? '1';
    $uploadedImages = [];
    $tempDir = 'uploads/temp/' . session_id() . '/';
    
    
    if (!is_dir($tempDir)) {
        if (!@mkdir($tempDir, 0755, true)) {
            $errors[] = "Could not create upload directory. Please check folder permissions.";
        }
    }
    
    
    if (empty($_FILES) || !isset($_FILES['image_1'])) {
        $errors[] = "No files were uploaded. Please select at least one image.";
    }
    
    
    $imageCount = 0;
    for ($i = 1; $i <= 3; $i++) {
        $fieldName = 'image_' . $i;
        if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES[$fieldName];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "Error uploading Service Image $i. Please try again.";
                $fieldErrors[$fieldName] = true;
                continue;
            }
            
            
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            
            
            
            
            
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $fileType = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
            } elseif (function_exists('mime_content_type')) {
                $fileType = mime_content_type($file['tmp_name']);
            } else {
                
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $extToMime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
                $fileType = $extToMime[$ext] ?? 'unknown';
            }
            
            if (!in_array($fileType, $allowedTypes)) {
                $errors[] = "Service Image $i must be JPG, JPEG, or PNG format.";
                $fieldErrors[$fieldName] = true;
                continue;
            }
            
            
            if ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = "Service Image $i must not exceed 5MB.";
                $fieldErrors[$fieldName] = true;
                continue;
            }
            
            
            $imageInfo = getimagesize($file['tmp_name']);
            if ($imageInfo === false) {
                $errors[] = "Service Image $i is not a valid image file.";
                $fieldErrors[$fieldName] = true;
                continue;
            }
            
            if ($imageInfo[0] < 400 || $imageInfo[1] < 300) {
                $errors[] = "Service Image $i must be at least 400x300 pixels.";
                $fieldErrors[$fieldName] = true;
                continue;
            }
            
            
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $tempFileName = 'image_' . $i . '_' . time() . '.' . strtolower($extension);
            $tempPath = $tempDir . $tempFileName;
            
            if (move_uploaded_file($file['tmp_name'], $tempPath)) {
                $uploadedImages[$i] = $tempPath;
                $imageCount++;
            } else {
                $errors[] = "Failed to upload Service Image $i.";
                $fieldErrors[$fieldName] = true;
            }
        }
    }
    
    
    if ($imageCount < 1) {
        $errors[] = "At least one image is required.";
    }
    
    
    if ($imageCount > 0 && !isset($uploadedImages[(int)$mainImage])) {
        $mainImage = array_key_first($uploadedImages);
    }
    
    
    if (empty($errors)) {
        $_SESSION['create_service']['step2'] = [
            'images' => $uploadedImages,
            'main_image' => (int)$mainImage
        ];
        header('Location: create-service.php?step=3');
        exit;
    }
}








if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step3_submit'])) {
    
    if (empty($_SESSION['create_service']['step1']) || empty($_SESSION['create_service']['step2'])) {
        header('Location: create-service.php?step=1');
        exit;
    }
    
    $step1Data = $_SESSION['create_service']['step1'];
    $step2Data = $_SESSION['create_service']['step2'];
    
    try {
        $pdo->beginTransaction();
        
        
        
        $stmt = $pdo->prepare('SELECT service_id FROM services WHERE freelancer_id = ? AND title = ?');
        if ($stmt->fetch()) {
            throw new Exception("A service with this title already exists. Please go back and change the title.");
        }
        
        
        $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM services WHERE freelancer_id = ? AND status = "Active"');
        if ($stmt->fetch()['count'] >= 50) {
            throw new Exception("Maximum service limit reached. Please deactivate some services first.");
        }
        
        
        
        do {
            $serviceId = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare('SELECT service_id FROM services WHERE service_id = ?');
            $stmt->execute([$serviceId]);
        } while ($stmt->fetch());
        
        
        $permanentDir = 'uploads/services/' . $serviceId . '/';
        if (!is_dir($permanentDir)) {
            mkdir($permanentDir, 0755, true);
        }
        
        
        
        $imagePaths = [null, null, null]; 
        $mainImageIndex = $step2Data['main_image'];
        
        
        $orderedImages = [];
        if (isset($step2Data['images'][$mainImageIndex])) {
            $orderedImages[] = $step2Data['images'][$mainImageIndex];
        }
        foreach ($step2Data['images'] as $idx => $path) {
            if ($idx !== $mainImageIndex) {
                $orderedImages[] = $path;
            }
        }
        
        
        foreach ($orderedImages as $i => $tempPath) {
            if (file_exists($tempPath)) {
                $extension = pathinfo($tempPath, PATHINFO_EXTENSION);
                
                $permanentFileName = 'image_' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '.' . strtolower($extension);
                $permanentPath = $permanentDir . $permanentFileName;
                
                if (rename($tempPath, $permanentPath)) {
                    $imagePaths[$i] = $permanentPath;
                }
            }
        }
        
        
        $tempDir = 'uploads/temp/' . session_id() . '/';
        if (is_dir($tempDir)) {
            $files = glob($tempDir . '*');
            if ($files) {
                array_map('unlink', $files);
            }
            @rmdir($tempDir);
        }
        
        
        
        $sql = "INSERT INTO services (service_id, freelancer_id, title, category, subcategory, 
                description, price, delivery_time, revisions_included, image_1, image_2, image_3, 
                status, featured_status, created_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', 'No', NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $serviceId,
            $userId,
            $step1Data['title'],
            $step1Data['category'],
            $step1Data['subcategory'],
            $step1Data['description'],
            $step1Data['price'],
            $step1Data['delivery_time'],
            $step1Data['revisions'],
            $imagePaths[0],
            $imagePaths[1],
            $imagePaths[2]
        ]);
        
        $pdo->commit();
        
        
        $_SESSION['created_service_id'] = $serviceId;
        
        
        unset($_SESSION['create_service']);
        
        
        header('Location: create-service.php?step=4');
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = $e->getMessage();
    }
}






if (isset($_GET['cancel'])) {
    
    $tempDir = 'uploads/temp/' . session_id() . '/';
    if (is_dir($tempDir)) {
        $files = glob($tempDir . '*');
        if ($files) {
            array_map('unlink', $files);
        }
        @rmdir($tempDir);
    }
    unset($_SESSION['create_service']);
    header('Location: my-services.php');
    exit;
}







if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($step === 2 && empty($_SESSION['create_service']['step1'])) {
        header('Location: create-service.php?step=1');
        exit;
    }
    if ($step === 3 && (empty($_SESSION['create_service']['step1']) || empty($_SESSION['create_service']['step2']))) {
        header('Location: create-service.php?step=1');
        exit;
    }
    if ($step === 4 && empty($_SESSION['created_service_id'])) {
        header('Location: create-service.php?step=1');
        exit;
    }
}


$formData = $_SESSION['create_service']['step1'] ?? [];


$createdServiceId = $_SESSION['created_service_id'] ?? null;
if ($step === 4 && $createdServiceId) {
    
    unset($_SESSION['created_service_id']);
}






$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($page) {
    global $currentPage;
    if ($page === 'create-service.php') return 'active';
    return $currentPage === $page ? 'active' : '';
}
?>
<!-- ==================================================================
     HTML SECTION
     Displays a 4-step wizard with a progress indicator.
     Each step shows a different form or content based on $step value.
     ================================================================== -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Service - Step <?= $step ?> - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/create-service.css">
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
            <a href="index.php">Home</a>
            <span class="separator">›</span>
            <a href="my-services.php">My Services</a>
            <span class="separator">›</span>
            <span class="current">Create New Service</span>
        </nav>
        
        <h1>Create New Service</h1>
        
        <?php if ($step !== 4): ?>
        
        <nav class="progress-steps" aria-label="Service Creation Progress">
            <div class="step <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'completed' : '' ?>">
                <?php if ($step > 1): ?>
                    <a href="create-service.php?step=1" class="step-link" title="Go back to Basic Information">
                        <div class="step-number"></div>
                        <div class="step-label">Basic Information</div>
                    </a>
                <?php else: ?>
                    <div class="step-number">1</div>
                    <div class="step-label">Basic Information</div>
                <?php endif; ?>
            </div>
            <div class="step-connector <?= $step > 1 ? 'completed' : '' ?>"></div>
            <div class="step <?= $step >= 2 ? 'active' : '' ?> <?= $step > 2 ? 'completed' : '' ?>">
                <?php if ($step > 2): ?>
                    <a href="create-service.php?step=2" class="step-link" title="Go back to Upload Images">
                        <div class="step-number"></div>
                        <div class="step-label">Upload Images</div>
                    </a>
                <?php elseif ($step === 2): ?>
                    <div class="step-number">2</div>
                    <div class="step-label">Upload Images</div>
                <?php else: ?>
                    <div class="step-number">2</div>
                    <div class="step-label">Upload Images</div>
                <?php endif; ?>
            </div>
            <div class="step-connector <?= $step > 2 ? 'completed' : '' ?>"></div>
            <div class="step <?= $step >= 3 ? 'active' : '' ?>">
                <div class="step-number">3</div>
                <div class="step-label">Review & Confirm</div>
            </div>
        </nav>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <strong>Please correct the following errors:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['service_error'])): ?>
            <div class="error-messages">
                <strong><?= htmlspecialchars($_SESSION['service_error']) ?></strong>
            </div>
            <?php unset($_SESSION['service_error']); ?>
        <?php endif; ?>
        
        
        <?php if ($step === 1): ?>
        <form class="service-form" method="POST" action="create-service.php?step=1">
            <div class="form-section">
                <h2>Basic Information</h2>
                
                <div class="form-group">
                    <label for="title">Service Title <span class="required">*</span></label>
                    <input type="text" id="title" name="title" 
                           class="<?= isset($fieldErrors['title']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($formData['title'] ?? '') ?>" 
                           placeholder="e.g., I will create a professional website for your business"
                           minlength="10" maxlength="100" required>
                    <small>10-100 characters, descriptive title for your service (must be unique among your services)</small>
                </div>
                
                <div class="form-row two-col">
                    <div class="form-group">
                        <label for="category">Category <span class="required">*</span></label>
                        <select id="category" name="category" 
                                class="<?= isset($fieldErrors['category']) ? 'error' : '' ?>" required>
                            <option value="">Select a category</option>
                            <?php foreach (array_keys($categories) as $cat): ?>
                                <option value="<?= $cat ?>" <?= ($formData['category'] ?? '') === $cat ? 'selected' : '' ?>>
                                    <?= $cat ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="subcategory">Subcategory <span class="required">*</span></label>
                        <select id="subcategory" name="subcategory" 
                                class="<?= isset($fieldErrors['subcategory']) ? 'error' : '' ?>" required>
                            <option value="">Select a subcategory</option>
                            <?php foreach ($categories as $cat => $subs): ?>
                                <optgroup label="<?= $cat ?>">
                                    <?php foreach ($subs as $sub): ?>
                                        <option value="<?= $sub ?>" <?= ($formData['subcategory'] ?? '') === $sub ? 'selected' : '' ?>>
                                            <?= $sub ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description <span class="required">*</span></label>
                    <textarea id="description" name="description" rows="6" 
                              class="<?= isset($fieldErrors['description']) ? 'error' : '' ?>"
                              placeholder="Describe your service in detail. What will you deliver? What makes your service unique?"
                              minlength="10" maxlength="2000" required><?= htmlspecialchars($formData['description'] ?? '') ?></textarea>
                    <small>10-2000 characters. Be detailed and specific about what you offer.</small>
                </div>
            </div>
            
            <div class="form-section">
                <h2>Pricing & Delivery</h2>
                
                <div class="form-row three-col">
                    <div class="form-group">
                        <label for="delivery_time">Delivery Time (days) <span class="required">*</span></label>
                        <input type="number" id="delivery_time" name="delivery_time" 
                               class="<?= isset($fieldErrors['delivery_time']) ? 'error' : '' ?>"
                               value="<?= htmlspecialchars($formData['delivery_time'] ?? '') ?>" 
                               placeholder="e.g., 7"
                               min="1" max="90" required>
                        <small>1-90 days</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="revisions">Revisions Included <span class="required">*</span></label>
                        <input type="number" id="revisions" name="revisions" 
                               class="<?= isset($fieldErrors['revisions']) ? 'error' : '' ?>"
                               value="<?= htmlspecialchars($formData['revisions'] ?? '') ?>" 
                               placeholder="e.g., 3"
                               min="0" max="999" required>
                        <small>0-999 revisions</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price ($) <span class="required">*</span></label>
                        <input type="number" id="price" name="price" step="0.01"
                               class="<?= isset($fieldErrors['price']) ? 'error' : '' ?>"
                               value="<?= htmlspecialchars($formData['price'] ?? '') ?>" 
                               placeholder="e.g., 99.99"
                               min="5" max="10000" required>
                        <small>$5 - $10,000</small>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="create-service.php?cancel=1" class="btn btn-secondary">Cancel</a>
                <button type="submit" name="step1_submit" class="btn btn-primary">Continue to Images →</button>
            </div>
        </form>
        <?php endif; ?>
        
        
        <?php if ($step === 2): ?>
        <form class="service-form" method="POST" action="create-service.php?step=2" enctype="multipart/form-data">
            <div class="form-section">
                <h2>Upload Service Images</h2>
                <p class="section-description">Upload 1-3 high-quality images that showcase your service. Select one image as the main thumbnail.</p>
                
                <div class="image-upload-grid">
                    <div class="image-upload-box">
                        <label class="image-upload-label <?= isset($fieldErrors['image_1']) ? 'error' : '' ?>">
                            <input type="file" name="image_1" accept="image/jpeg,image/jpg,image/png">
                            <div class="upload-placeholder">
                                <span class="upload-title">Service Image 1</span>
                                <span class="upload-required">(Required)</span>
                                <small>Click to upload</small>
                            </div>
                        </label>
                        <div class="main-image-selector">
                            <label>
                                <input type="radio" name="main_image" value="1" checked>
                                Set as Main Image
                            </label>
                        </div>
                    </div>
                    
                    <div class="image-upload-box">
                        <label class="image-upload-label <?= isset($fieldErrors['image_2']) ? 'error' : '' ?>">
                            <input type="file" name="image_2" accept="image/jpeg,image/jpg,image/png">
                            <div class="upload-placeholder">
                                <span class="upload-title">Service Image 2</span>
                                <span class="upload-optional">(Optional)</span>
                                <small>Click to upload</small>
                            </div>
                        </label>
                        <div class="main-image-selector">
                            <label>
                                <input type="radio" name="main_image" value="2">
                                Set as Main Image
                            </label>
                        </div>
                    </div>
                    
                    <div class="image-upload-box">
                        <label class="image-upload-label <?= isset($fieldErrors['image_3']) ? 'error' : '' ?>">
                            <input type="file" name="image_3" accept="image/jpeg,image/jpg,image/png">
                            <div class="upload-placeholder">
                                <span class="upload-title">Service Image 3</span>
                                <span class="upload-optional">(Optional)</span>
                                <small>Click to upload</small>
                            </div>
                        </label>
                        <div class="main-image-selector">
                            <label>
                                <input type="radio" name="main_image" value="3">
                                Set as Main Image
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="upload-requirements">
                    <h4>Image Requirements:</h4>
                    <ul>
                        <li><strong>Formats:</strong> JPG, JPEG, PNG only</li>
                        <li><strong>Minimum dimensions:</strong> 400 x 300 pixels</li>
                        <li><strong>Maximum file size:</strong> 5MB per image</li>
                        <li><strong>Required:</strong> At least 1 image must be uploaded</li>
                        <li><strong>Main Image:</strong> First uploaded image is default; select via radio buttons</li>
                    </ul>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="create-service.php?step=1" class="btn btn-secondary">← Back</a>
                <button type="submit" name="step2_submit" class="btn btn-primary">Continue to Review →</button>
            </div>
        </form>
        <?php endif; ?>
        
        
        <?php if ($step === 3): ?>
        <?php 
        $step1Data = $_SESSION['create_service']['step1'] ?? null;
        $step2Data = $_SESSION['create_service']['step2'] ?? null;
        
        if (!$step1Data || !$step2Data): ?>
            <div class="error-messages">
                <p>Session data missing. Please <a href="create-service.php?step=1">start over</a>.</p>
            </div>
        <?php else: ?>
        <form class="service-form" method="POST" action="create-service.php?step=3">
            <div class="form-section review-section">
                <h2>Review Your Service</h2>
                <p class="section-description">Please review all information before submitting. Once confirmed, your service will be published and visible to all users.</p>
                
                <div class="review-grid">
                    <div class="review-left">
                        <h3>Service Images</h3>
                        <div class="review-images">
                            <?php 
                            $mainIdx = $step2Data['main_image'];
                            foreach ($step2Data['images'] as $idx => $path): 
                            ?>
                                <div class="review-image <?= $idx === $mainIdx ? 'main-image' : '' ?>">
                                    <img src="<?= htmlspecialchars($path) ?>" alt="Service Image <?= $idx ?>">
                                    <?php if ($idx === $mainIdx): ?>
                                        <span class="main-badge">Main Image</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="review-right">
                        <h3>Service Details</h3>
                        
                        <div class="review-item">
                            <label>Title:</label>
                            <span><?= htmlspecialchars($step1Data['title']) ?></span>
                        </div>
                        
                        <div class="review-item">
                            <label>Category:</label>
                            <span><?= htmlspecialchars($step1Data['category']) ?></span>
                        </div>
                        
                        <div class="review-item">
                            <label>Subcategory:</label>
                            <span><?= htmlspecialchars($step1Data['subcategory']) ?></span>
                        </div>
                        
                        <div class="review-item full-width">
                            <label>Description:</label>
                            <p class="review-description"><?= nl2br(htmlspecialchars($step1Data['description'])) ?></p>
                        </div>
                        
                        <div class="review-row">
                            <div class="review-item">
                                <label>Price:</label>
                                <span class="price-value">$<?= number_format($step1Data['price'], 2) ?></span>
                            </div>
                            
                            <div class="review-item">
                                <label>Delivery Time:</label>
                                <span><?= $step1Data['delivery_time'] ?> day<?= $step1Data['delivery_time'] > 1 ? 's' : '' ?></span>
                            </div>
                            
                            <div class="review-item">
                                <label>Revisions:</label>
                                <span><?= $step1Data['revisions'] ?></span>
                            </div>
                        </div>
                        
                        <div class="review-row system-info">
                            <div class="review-item">
                                <label>Status:</label>
                                <span class="status-badge active">Active</span>
                            </div>
                            
                            <div class="review-item">
                                <label>Featured:</label>
                                <span>No</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="confirm-notice">
                <p>⚠️ By clicking "Confirm & Publish", your service will be publicly visible to all users and you can start receiving orders.</p>
            </div>
            
            <div class="form-actions">
                <a href="create-service.php?step=2" class="btn btn-secondary">← Back to Images</a>
                <button type="submit" name="step3_submit" class="btn btn-primary">Publish Service</button>
            </div>
        </form>
        <?php endif; ?>
        <?php endif; ?>
        
        
        <?php if ($step === 4 && $createdServiceId): ?>
        <div class="success-container">
            <div class="success-icon">✓</div>
            <h2>Service Created Successfully!</h2>
            <p class="success-message">Your service has been published and is now visible to clients.</p>
            
            <div class="service-id-display">
                <label>Service ID:</label>
                <span class="service-id"><?= htmlspecialchars($createdServiceId) ?></span>
            </div>
            
            <div class="success-actions">
                <a href="view-service.php?id=<?= htmlspecialchars($createdServiceId) ?>" class="btn btn-primary">View Service</a>
                <a href="create-service.php" class="btn btn-secondary">Create Another Service</a>
                <a href="my-services.php" class="btn btn-outline">Go to My Services</a>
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
