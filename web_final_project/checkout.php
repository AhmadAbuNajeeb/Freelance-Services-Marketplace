<?php


require_once 'classes/Service.php';
session_start();
require_once 'db.php.inc';


if (!isset($_SESSION['user'])) {
    $_SESSION['login_error'] = 'Please login to checkout.';
    header('Location: login.php?redirect=' . urlencode('checkout.php'));
    exit;
}


if ($_SESSION['user']['role'] !== 'Client') {
    $_SESSION['cart_error'] = 'Only clients can checkout.';
    header('Location: cart.php');
    exit;
}


if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['cart_error'] = 'Your cart is empty. Please add services before checkout.';
    header('Location: services.php');
    exit;
}




$validCart = [];
$removedServices = [];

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


if (!empty($removedServices)) {
    $_SESSION['cart'] = $validCart;
    $_SESSION['cart_count'] = count($_SESSION['cart']);
    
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






if (!isset($_SESSION['checkout'])) {
    $_SESSION['checkout'] = [
        'step' => 1,
        'requirements' => [],  
        'payment' => []        
    ];
}


$currentStep = isset($_GET['step']) ? (int)$_GET['step'] : ($_SESSION['checkout']['step'] ?? 1);
$currentStep = max(1, min(3, $currentStep));  


if ($currentStep > 1 && empty($_SESSION['checkout']['requirements'])) {
    $currentStep = 1;  
}
if ($currentStep > 2 && empty($_SESSION['checkout']['payment'])) {
    $currentStep = 2;  
}

$_SESSION['checkout']['step'] = $currentStep;


$errors = [];
$formData = $_SESSION['checkout']['requirements'] ?? [];
$paymentData = $_SESSION['checkout']['payment'] ?? [];


$allowedTypes = ['pdf', 'doc', 'docx', 'txt', 'zip', 'jpg', 'jpeg', 'png'];
$maxFileSize = 10 * 1024 * 1024;  


$countries = ['United States', 'Canada', 'United Kingdom', 'Australia', 'Germany', 'France', 'Palestine', 'Jordan', 'Egypt', 'Saudi Arabia', 'UAE', 'Other'];





if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    
    if ($action === 'submit_requirements') {
        $allValid = true;
        $requirementsData = [];
        
        
        foreach ($_SESSION['cart'] as $index => $cartItem) {
            $serviceId = $cartItem->getServiceId();
            $serviceErrors = [];
            
            
            $requirements = trim($_POST['requirements'][$serviceId] ?? '');
            $instructions = trim($_POST['instructions'][$serviceId] ?? '');
            $deadline = trim($_POST['deadline'][$serviceId] ?? '');
            
            
            if (empty($requirements)) {
                $serviceErrors[] = 'Service requirements are required.';
            } elseif (strlen($requirements) < 50) {
                $serviceErrors[] = 'Service requirements must be at least 50 characters.';
            } elseif (strlen($requirements) > 1000) {
                $serviceErrors[] = 'Service requirements cannot exceed 1000 characters.';
            }
            
            
            if (strlen($instructions) > 500) {
                $serviceErrors[] = 'Special instructions cannot exceed 500 characters.';
            }
            
            
            if (!empty($deadline)) {
                $deadlineDate = strtotime($deadline);
                $minDeadline = strtotime('+' . $cartItem->getDeliveryTime() . ' days');
                
                if ($deadlineDate === false) {
                    $serviceErrors[] = 'Invalid deadline date.';
                } elseif ($deadlineDate < $minDeadline) {
                    $serviceErrors[] = 'Deadline must be at least ' . $cartItem->getDeliveryTime() . ' days from today.';
                }
            }
            
            
            $uploadedFiles = [];
            if (isset($_FILES['files']['name'][$serviceId])) {
                $fileCount = 0;
                foreach ($_FILES['files']['name'][$serviceId] as $fileIndex => $fileName) {
                    if (empty($fileName)) continue;
                    
                    $fileCount++;
                    if ($fileCount > 3) {
                        $serviceErrors[] = 'Maximum 3 files allowed per service.';
                        break;
                    }
                    
                    $fileSize = $_FILES['files']['size'][$serviceId][$fileIndex];
                    $fileTmpName = $_FILES['files']['tmp_name'][$serviceId][$fileIndex];
                    $fileError = $_FILES['files']['error'][$serviceId][$fileIndex];
                    
                    
                    if ($fileError !== UPLOAD_ERR_OK) {
                        $serviceErrors[] = "Error uploading file: $fileName";
                        continue;
                    }
                    
                    
                    if ($fileSize > $maxFileSize) {
                        $serviceErrors[] = "File '$fileName' exceeds 10MB limit.";
                        continue;
                    }
                    
                    
                    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    if (!in_array($fileExt, $allowedTypes)) {
                        $serviceErrors[] = "File type '$fileExt' not allowed. Allowed: " . implode(', ', $allowedTypes);
                        continue;
                    }
                    
                    
                    $uploadedFiles[] = [
                        'name' => $fileName,
                        'tmp_name' => $fileTmpName,
                        'size' => $fileSize,
                        'ext' => $fileExt
                    ];
                }
            }
            
            
            
            $requirementsData[$serviceId] = [
                'requirements' => $requirements,
                'instructions' => $instructions,
                'deadline' => $deadline,
                'files' => $uploadedFiles
            ];
            
            
            if (!empty($serviceErrors)) {
                $errors[$serviceId] = $serviceErrors;
                $allValid = false;
            }
        }
        
        
        $_SESSION['checkout']['requirements'] = $requirementsData;
        
        if ($allValid) {
            
            
            foreach ($requirementsData as $serviceId => $data) {
                $savedFiles = [];
                foreach ($data['files'] as $file) {
                    
                    $uniqueName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
                    $uploadDir = 'uploads/temp/';
                    
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    $destPath = $uploadDir . $uniqueName;
                    if (move_uploaded_file($file['tmp_name'], $destPath)) {
                        $savedFiles[] = [
                            'original_name' => $file['name'],
                            'saved_name' => $uniqueName,
                            'path' => $destPath,
                            'size' => $file['size']
                        ];
                    }
                }
                $_SESSION['checkout']['requirements'][$serviceId]['saved_files'] = $savedFiles;
            }
            
            
            $_SESSION['checkout']['step'] = 2;
            header('Location: checkout.php?step=2');
            exit;
        }
    }
    
    
    if ($action === 'submit_payment') {
        $paymentErrors = [];
        
        
        $paymentMethod = trim($_POST['payment_method'] ?? 'credit_card');
        $cardNumber = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
        $cardholderName = trim($_POST['cardholder_name'] ?? '');
        $expiryDate = trim($_POST['expiry_date'] ?? '');
        $cvv = trim($_POST['cvv'] ?? '');
        
        
        $addressLine1 = trim($_POST['address_line1'] ?? '');
        $addressLine2 = trim($_POST['address_line2'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $postalCode = trim($_POST['postal_code'] ?? '');
        $country = trim($_POST['country'] ?? '');
        
        
        if (!in_array($paymentMethod, ['credit_card', 'paypal', 'bank_transfer'])) {
            $paymentErrors[] = 'Invalid payment method.';
        }
        
        
        if ($paymentMethod === 'credit_card') {
            
            if (empty($cardNumber)) {
                $paymentErrors[] = 'Card number is required.';
            } elseif (!preg_match('/^\d{16}$/', $cardNumber)) {
                $paymentErrors[] = 'Card number must be 16 digits.';
            }
            
            
            if (empty($cardholderName)) {
                $paymentErrors[] = 'Cardholder name is required.';
            } elseif (!preg_match('/^[a-zA-Z\s]{2,100}$/', $cardholderName)) {
                $paymentErrors[] = 'Cardholder name must be 2-100 alphabetic characters.';
            }
            
            
            if (empty($expiryDate)) {
                $paymentErrors[] = 'Expiration date is required.';
            } elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiryDate)) {
                $paymentErrors[] = 'Expiration date must be in MM/YY format.';
            } else {
                list($expMonth, $expYear) = explode('/', $expiryDate);
                $expYear = '20' . $expYear;
                $expDate = strtotime("$expYear-$expMonth-01");
                if ($expDate < strtotime(date('Y-m-01'))) {
                    $paymentErrors[] = 'Card has expired.';
                }
            }
            
            
            if (empty($cvv)) {
                $paymentErrors[] = 'CVV is required.';
            } elseif (!preg_match('/^\d{3}$/', $cvv)) {
                $paymentErrors[] = 'CVV must be 3 digits.';
            }
        }
        
        
        if (empty($addressLine1)) {
            $paymentErrors[] = 'Address Line 1 is required.';
        }
        if (empty($city)) {
            $paymentErrors[] = 'City is required.';
        }
        if (empty($state)) {
            $paymentErrors[] = 'State/Province is required.';
        }
        if (empty($postalCode)) {
            $paymentErrors[] = 'Postal code is required.';
        }
        if (empty($country)) {
            $paymentErrors[] = 'Country is required.';
        }
        
        
        $paymentDataToStore = [
            'method' => $paymentMethod,
            'card_last_four' => $paymentMethod === 'credit_card' ? substr($cardNumber, -4) : '',
            'cardholder_name' => $cardholderName,
            'expiry_date' => $expiryDate,
            'address_line1' => $addressLine1,
            'address_line2' => $addressLine2,
            'city' => $city,
            'state' => $state,
            'postal_code' => $postalCode,
            'country' => $country
        ];
        
        $_SESSION['checkout']['payment'] = $paymentDataToStore;
        
        if (empty($paymentErrors)) {
            
            $_SESSION['checkout']['step'] = 3;
            header('Location: checkout.php?step=3');
            exit;
        } else {
            $errors['payment'] = $paymentErrors;
        }
        
        $paymentData = $paymentDataToStore;
    }
    
    
    if ($action === 'place_order') {
        $orderErrors = [];
        
        
        if (!isset($_POST['terms_agreed'])) {
            $orderErrors[] = 'You must agree to the Terms of Service and Privacy Policy.';
        }
        
        
        if (empty($_SESSION['checkout']['requirements'])) {
            $orderErrors[] = 'Service requirements are missing.';
        }
        if (empty($_SESSION['checkout']['payment'])) {
            $orderErrors[] = 'Payment information is missing.';
        }
        
        if (!empty($orderErrors)) {
            $errors['order'] = $orderErrors;
        } else {
            
            
            
            try {
                $pdo->beginTransaction();
                
                
                $transactionId = 'TXN' . time() . rand(1000, 9999);
                $createdOrders = [];
                
                
                foreach ($_SESSION['cart'] as $cartItem) {
                    $serviceId = $cartItem->getServiceId();
                    $requirements = $_SESSION['checkout']['requirements'][$serviceId] ?? [];
                    
                    
                    
                    $orderId = 'O' . str_pad(rand(0, 999999999), 9, '0', STR_PAD_LEFT);
                    
                    
                    $deliveryDays = $cartItem->getDeliveryTime();
                    $expectedDelivery = date('Y-m-d', strtotime("+$deliveryDays days"));
                    
                    
                    if (!empty($requirements['deadline'])) {
                        $expectedDelivery = $requirements['deadline'];
                    }
                    
                    
                    $price = $cartItem->getPrice();
                    $serviceFeeAmount = $price * 0.05;
                    $totalAmount = $price + $serviceFeeAmount;
                    
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO orders (
                            order_id, client_id, freelancer_id, service_id, service_title,
                            price, delivery_time, revisions_included, requirements,
                            status, payment_method, expected_delivery
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?)
                    ");
                    
                    $stmt->execute([
                        $orderId,
                        $_SESSION['user']['id'],
                        $cartItem->getFreelancerId(),
                        $serviceId,
                        $cartItem->getTitle(),
                        $totalAmount,
                        $cartItem->getDeliveryTime(),
                        $cartItem->getRevisionsIncluded(),
                        $requirements['requirements'] . 
                            (!empty($requirements['instructions']) ? "\n\nSpecial Instructions: " . $requirements['instructions'] : ''),
                        $_SESSION['checkout']['payment']['method'],
                        $expectedDelivery
                    ]);
                    
                    
                    if (!empty($requirements['saved_files'])) {
                        $orderUploadDir = "uploads/orders/$orderId/requirements/";
                        if (!is_dir($orderUploadDir)) {
                            mkdir($orderUploadDir, 0777, true);
                        }
                        
                        foreach ($requirements['saved_files'] as $file) {
                            $newPath = $orderUploadDir . $file['saved_name'];
                            
                            if (file_exists($file['path'])) {
                                rename($file['path'], $newPath);
                                
                                
                                $fileStmt = $pdo->prepare("
                                    INSERT INTO file_attachments (
                                        order_id, file_path, original_filename, file_size, file_type
                                    ) VALUES (?, ?, ?, ?, 'requirement')
                                ");
                                $fileStmt->execute([
                                    $orderId,
                                    $newPath,
                                    $file['original_name'],
                                    $file['size']
                                ]);
                            }
                        }
                    }
                    
                    
                    $createdOrders[] = [
                        'order_id' => $orderId,
                        'title' => $cartItem->getTitle(),
                        'freelancer_name' => $cartItem->getFreelancerName(),
                        'freelancer_id' => $cartItem->getFreelancerId(),
                        'price' => $price,
                        'service_fee' => $serviceFeeAmount,
                        'total' => $totalAmount,
                        'expected_delivery' => $expectedDelivery
                    ];
                }
                
                $pdo->commit();  
                
                
                $_SESSION['completed_orders'] = $createdOrders;
                $_SESSION['transaction_id'] = $transactionId;
                
                
                $_SESSION['cart'] = [];
                $_SESSION['cart_count'] = 0;
                unset($_SESSION['checkout']);
                
                
                header('Location: order-success.php');
                exit;
                
            } catch (PDOException $e) {
                $pdo->rollBack();  
                $errors['order'] = ['An error occurred while processing your order. Please try again.'];
            }
        }
    }
    
    
    if ($action === 'edit_cart') {
        header('Location: cart.php');
        exit;
    }
    if ($action === 'back_to_requirements') {
        $_SESSION['checkout']['step'] = 1;
        header('Location: checkout.php?step=1');
        exit;
    }
    if ($action === 'back_to_payment') {
        $_SESSION['checkout']['step'] = 2;
        header('Location: checkout.php?step=2');
        exit;
    }
}


$subtotal = 0;
foreach ($_SESSION['cart'] as $cartItem) {
    $subtotal += $cartItem->getPrice();
}
$serviceFee = $subtotal * 0.05;
$total = $subtotal + $serviceFee;


$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}


function formatFileSize($bytes) {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' bytes';
}


function getFileType($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $types = [
        'pdf' => 'pdf',
        'doc' => 'doc',
        'docx' => 'docx',
        'jpg' => 'jpg',
        'jpeg' => 'jpeg',
        'png' => 'png',
        'gif' => 'gif',
        'zip' => 'zip',
        'rar' => 'rar',
        'txt' => 'txt'
    ];
    return $types[$ext] ?? 'file';
}


function formatFileDate($timestamp) {
    if (is_numeric($timestamp)) {
        return date('M d, Y', $timestamp);
    }
    return date('M d, Y', strtotime($timestamp));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - Step <?= $currentStep ?> - Freelance Marketplace</title>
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
        <h1>Checkout</h1>
        
        
        <nav class="checkout-progress" aria-label="Checkout Progress">
            <ol class="progress-steps">
                <li class="progress-step <?= $currentStep >= 1 ? 'active' : '' ?> <?= $currentStep > 1 ? 'completed' : '' ?>">
                    <?php if ($currentStep > 1): ?>
                        <a href="checkout.php?step=1" class="step-link" title="Go back to Service Requirements">
                            <span class="step-number"></span>
                            <span class="step-label">Service Requirements</span>
                        </a>
                    <?php else: ?>
                        <span class="step-number">1</span>
                        <span class="step-label">Service Requirements</span>
                    <?php endif; ?>
                </li>
                <li class="progress-step <?= $currentStep >= 2 ? 'active' : '' ?> <?= $currentStep > 2 ? 'completed' : '' ?>">
                    <?php if ($currentStep > 2): ?>
                        <a href="checkout.php?step=2" class="step-link" title="Go back to Payment Information">
                            <span class="step-number"></span>
                            <span class="step-label">Payment Information</span>
                        </a>
                    <?php elseif ($currentStep === 2): ?>
                        <span class="step-number">2</span>
                        <span class="step-label">Payment Information</span>
                    <?php else: ?>
                        <span class="step-number">2</span>
                        <span class="step-label">Payment Information</span>
                    <?php endif; ?>
                </li>
                <li class="progress-step <?= $currentStep >= 3 ? 'active' : '' ?>">
                    <span class="step-number">3</span>
                    <span class="step-label">Review & Confirm</span>
                </li>
            </ol>
        </nav>
        
        <?php if ($currentStep === 1): ?>
        
        <div class="checkout-step step-requirements">
            <h2>Step 1: Service Requirements</h2>
            <p class="step-description">Please provide requirements for each service. Freelancers will use this information to complete your order.</p>
            
            <form method="POST" action="checkout.php?step=1" enctype="multipart/form-data" class="checkout-form">
                <?php foreach ($_SESSION['cart'] as $index => $cartItem): ?>
                    <?php 
                    $serviceId = $cartItem->getServiceId();
                    $savedData = $formData[$serviceId] ?? [];
                    $serviceErrors = $errors[$serviceId] ?? [];
                    $minDeadline = date('Y-m-d', strtotime('+' . $cartItem->getDeliveryTime() . ' days'));
                    ?>
                    
                    <div class="service-requirements-card <?= !empty($serviceErrors) ? 'has-errors' : '' ?>">
                        
                        <div class="service-header">
                            <div class="service-info">
                                <h3 class="service-title">Service <?= $index + 1 ?>: <?= htmlspecialchars($cartItem->getTitle()) ?></h3>
                                <p class="service-meta">
                                    by <?= htmlspecialchars($cartItem->getFreelancerName()) ?> - 
                                    <?= htmlspecialchars($cartItem->getFormattedPrice()) ?>
                                </p>
                                <p class="service-delivery">Delivery: <?= htmlspecialchars($cartItem->getFormattedDelivery()) ?></p>
                            </div>
                        </div>
                        
                        
                        <?php if (!empty($serviceErrors)): ?>
                            <div class="service-errors">
                                <ul>
                                    <?php foreach ($serviceErrors as $error): ?>
                                        <li><?= htmlspecialchars($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        
                        <div class="form-group">
                            <label for="requirements_<?= $serviceId ?>" class="required">
                                Service Requirements
                            </label>
                            <textarea 
                                id="requirements_<?= $serviceId ?>" 
                                name="requirements[<?= $serviceId ?>]" 
                                rows="5" 
                                minlength="50" 
                                maxlength="1000" 
                                required
                                placeholder="Describe what you need for this service (50-1000 characters)"
                            ><?= htmlspecialchars($savedData['requirements'] ?? '') ?></textarea>
                            <span class="char-hint">50-1000 characters required</span>
                        </div>
                        
                        
                        <div class="form-group">
                            <label for="instructions_<?= $serviceId ?>">
                                Special Instructions <span class="optional">(Optional)</span>
                            </label>
                            <textarea 
                                id="instructions_<?= $serviceId ?>" 
                                name="instructions[<?= $serviceId ?>]" 
                                rows="3" 
                                maxlength="500"
                                placeholder="Additional notes or preferences"
                            ><?= htmlspecialchars($savedData['instructions'] ?? '') ?></textarea>
                            <span class="char-hint">Up to 500 characters</span>
                        </div>
                        
                        
                        <div class="form-group">
                            <label for="deadline_<?= $serviceId ?>">
                                Preferred Deadline <span class="optional">(Optional)</span>
                            </label>
                            <input 
                                type="date" 
                                id="deadline_<?= $serviceId ?>" 
                                name="deadline[<?= $serviceId ?>]" 
                                min="<?= $minDeadline ?>"
                                value="<?= htmlspecialchars($savedData['deadline'] ?? '') ?>"
                            >
                            <span class="char-hint">Minimum: <?= date('M j, Y', strtotime($minDeadline)) ?> (<?= $cartItem->getDeliveryTime() ?> days from today)</span>
                        </div>
                        
                        
                        <div class="form-group">
                            <label for="files_<?= $serviceId ?>">
                                Requirement Files <span class="optional">(Optional, max 3)</span>
                            </label>
                            <input 
                                type="file" 
                                id="files_<?= $serviceId ?>" 
                                name="files[<?= $serviceId ?>][]" 
                                multiple
                                accept=".pdf,.doc,.docx,.txt,.zip,.jpg,.jpeg,.png"
                            >
                            <span class="char-hint">Max 10MB each. Allowed: PDF, DOC, DOCX, TXT, ZIP, JPG, PNG</span>
                            
                            <?php if (!empty($savedData['saved_files'])): ?>
                                <div class="uploaded-files">
                                    <strong>Previously uploaded:</strong>
                                    <ul>
                                        <?php foreach ($savedData['saved_files'] as $file): ?>
                                            <li><?= htmlspecialchars($file['original_name']) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                
                <div class="checkout-summary">
                    <h3>Order Summary</h3>
                    <div class="summary-row">
                        <span>Services (<?= count($_SESSION['cart']) ?>):</span>
                        <span>$<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Service Fee (5%):</span>
                        <span>$<?= number_format($serviceFee, 2) ?></span>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Total:</span>
                        <span>$<?= number_format($total, 2) ?></span>
                    </div>
                </div>
                
                
                <div class="form-actions">
                    <button type="submit" name="action" value="edit_cart" class="btn-secondary">
                        Edit Cart
                    </button>
                    <button type="submit" name="action" value="submit_requirements" class="btn-primary">
                        Continue to Payment
                    </button>
                </div>
            </form>
        </div>
        
        <?php elseif ($currentStep === 2): ?>
        
        <div class="checkout-step step-payment">
            <h2>Step 2: Payment Information</h2>
            <p class="step-description">Enter your payment details. This is a simulation - no real payment will be processed.</p>
            
            <?php if (!empty($errors['payment'])): ?>
                <div class="payment-errors">
                    <ul>
                        <?php foreach ($errors['payment'] as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="checkout.php?step=2" class="checkout-form payment-form">
                <div class="payment-section">
                    <h3>Payment Method</h3>
                    
                    <div class="payment-methods">
                        <label class="payment-method-option">
                            <input type="radio" name="payment_method" value="credit_card" <?= ($paymentData['method'] ?? 'credit_card') === 'credit_card' ? 'checked' : '' ?>>
                            <span class="method-label">💳 Credit Card</span>
                        </label>
                        <label class="payment-method-option">
                            <input type="radio" name="payment_method" value="paypal" <?= ($paymentData['method'] ?? '') === 'paypal' ? 'checked' : '' ?>>
                            <span class="method-label">🅿️ PayPal</span>
                        </label>
                        <label class="payment-method-option">
                            <input type="radio" name="payment_method" value="bank_transfer" <?= ($paymentData['method'] ?? '') === 'bank_transfer' ? 'checked' : '' ?>>
                            <span class="method-label">🏦 Bank Transfer</span>
                        </label>
                    </div>
                    
                    <div class="credit-card-fields" id="creditCardFields">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="card_number" class="required">Card Number</label>
                                <input type="text" id="card_number" name="card_number" maxlength="19" placeholder="1234 5678 9012 3456" value="<?= htmlspecialchars($paymentData['card_last_four'] ?? '') ? '**** **** **** ' . $paymentData['card_last_four'] : '' ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cardholder_name" class="required">Cardholder Name</label>
                                <input type="text" id="cardholder_name" name="cardholder_name" placeholder="John Doe" value="<?= htmlspecialchars($paymentData['cardholder_name'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="form-row two-columns">
                            <div class="form-group">
                                <label for="expiry_date" class="required">Expiration Date</label>
                                <input type="text" id="expiry_date" name="expiry_date" maxlength="5" placeholder="MM/YY" value="<?= htmlspecialchars($paymentData['expiry_date'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="cvv" class="required">CVV</label>
                                <input type="text" id="cvv" name="cvv" maxlength="3" placeholder="123">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="payment-section">
                    <h3>Billing Address</h3>
                    
                    <div class="form-group">
                        <label for="address_line1" class="required">Address Line 1</label>
                        <input type="text" id="address_line1" name="address_line1" placeholder="123 Main Street" value="<?= htmlspecialchars($paymentData['address_line1'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address_line2">Address Line 2 <span class="optional">(Optional)</span></label>
                        <input type="text" id="address_line2" name="address_line2" placeholder="Apt, Suite, Building" value="<?= htmlspecialchars($paymentData['address_line2'] ?? '') ?>">
                    </div>
                    
                    <div class="form-row two-columns">
                        <div class="form-group">
                            <label for="city" class="required">City</label>
                            <input type="text" id="city" name="city" placeholder="City" value="<?= htmlspecialchars($paymentData['city'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="state" class="required">State/Province</label>
                            <input type="text" id="state" name="state" placeholder="State/Province" value="<?= htmlspecialchars($paymentData['state'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="form-row two-columns">
                        <div class="form-group">
                            <label for="postal_code" class="required">Postal Code</label>
                            <input type="text" id="postal_code" name="postal_code" placeholder="12345" value="<?= htmlspecialchars($paymentData['postal_code'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="country" class="required">Country</label>
                            <select id="country" name="country">
                                <option value="">Select Country</option>
                                <?php foreach ($countries as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>" <?= ($paymentData['country'] ?? '') === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="checkout-summary">
                    <h3>Order Summary</h3>
                    <div class="summary-row"><span>Services (<?= count($_SESSION['cart']) ?>):</span><span>$<?= number_format($subtotal, 2) ?></span></div>
                    <div class="summary-row"><span>Service Fee (5%):</span><span>$<?= number_format($serviceFee, 2) ?></span></div>
                    <div class="summary-row summary-total"><span>Total:</span><span>$<?= number_format($total, 2) ?></span></div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="action" value="back_to_requirements" class="btn-secondary">Back</button>
                    <button type="submit" name="action" value="submit_payment" class="btn-primary">Continue to Review</button>
                </div>
            </form>
        </div>
        
        <?php elseif ($currentStep === 3): ?>
        
        <div class="checkout-step step-review">
            <h2>Step 3: Review & Confirm</h2>
            <p class="step-description">Please review your order details before placing your order.</p>
            
            <?php if (!empty($errors['order'])): ?>
                <div class="order-errors">
                    <ul>
                        <?php foreach ($errors['order'] as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="checkout.php?step=3" class="checkout-form">
                <div class="review-layout">
                    
                    <div class="review-main">
                        
                        <div class="review-section">
                            <h3>Service Requirements</h3>
                            
                            <?php foreach ($_SESSION['cart'] as $index => $cartItem): ?>
                                <?php 
                                $serviceId = $cartItem->getServiceId();
                                $requirements = $_SESSION['checkout']['requirements'][$serviceId] ?? [];
                                ?>
                                
                                <details class="service-review-card" open>
                                    <summary class="service-review-header">
                                        <span class="service-review-title"><?= htmlspecialchars($cartItem->getTitle()) ?></span>
                                        <span class="service-review-meta">by <?= htmlspecialchars($cartItem->getFreelancerName()) ?> - <?= htmlspecialchars($cartItem->getFormattedPrice()) ?></span>
                                    </summary>
                                    
                                    <div class="service-review-content">
                                        <div class="review-field">
                                            <strong>Requirements:</strong>
                                            <p><?= nl2br(htmlspecialchars($requirements['requirements'] ?? '')) ?></p>
                                        </div>
                                        
                                        <?php if (!empty($requirements['instructions'])): ?>
                                            <div class="review-field">
                                                <strong>Special Instructions:</strong>
                                                <p><?= nl2br(htmlspecialchars($requirements['instructions'])) ?></p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($requirements['deadline'])): ?>
                                            <div class="review-field">
                                                <strong>Preferred Deadline:</strong>
                                                <p><?= date('F j, Y', strtotime($requirements['deadline'])) ?></p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="review-field">
                                            <strong>Uploaded Files:</strong>
                                            <?php if (!empty($requirements['saved_files'])): ?>
                                                <div class="files-list">
                                                    <?php foreach ($requirements['saved_files'] as $file): 
                                                        $fileType = getFileType($file['original_name']);
                                                        $uploadDate = isset($file['upload_time']) ? formatFileDate($file['upload_time']) : date('M d, Y');
                                                    ?>
                                                        <div class="file-item">
                                                            <span class="file-icon" data-type="<?= $fileType ?>"></span>
                                                            <div class="file-info">
                                                                <span class="file-name"><?= htmlspecialchars($file['original_name']) ?></span>
                                                                <span class="file-size"><?= formatFileSize($file['size']) ?></span>
                                                                <span class="file-date"><?= $uploadDate ?></span>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <p class="no-files">No files uploaded</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                        
                        
                        <div class="review-section">
                            <h3>Payment Information</h3>
                            
                            <div class="payment-review-card">
                                <div class="review-field">
                                    <strong>Payment Method:</strong>
                                    <p>
                                        <?php
                                        $methodLabels = [
                                            'credit_card' => '💳 Credit Card',
                                            'paypal' => '🅿️ PayPal',
                                            'bank_transfer' => '🏦 Bank Transfer'
                                        ];
                                        echo $methodLabels[$_SESSION['checkout']['payment']['method']] ?? 'Unknown';
                                        ?>
                                    </p>
                                </div>
                                
                                <?php if ($_SESSION['checkout']['payment']['method'] === 'credit_card'): ?>
                                    <div class="review-field">
                                        <strong>Card:</strong>
                                        <p>**** **** **** <?= htmlspecialchars($_SESSION['checkout']['payment']['card_last_four']) ?></p>
                                    </div>
                                    <div class="review-field">
                                        <strong>Cardholder:</strong>
                                        <p><?= htmlspecialchars($_SESSION['checkout']['payment']['cardholder_name']) ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="review-field">
                                    <strong>Billing Address:</strong>
                                    <p>
                                        <?= htmlspecialchars($_SESSION['checkout']['payment']['address_line1']) ?><br>
                                        <?php if (!empty($_SESSION['checkout']['payment']['address_line2'])): ?>
                                            <?= htmlspecialchars($_SESSION['checkout']['payment']['address_line2']) ?><br>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($_SESSION['checkout']['payment']['city']) ?>, 
                                        <?= htmlspecialchars($_SESSION['checkout']['payment']['state']) ?> 
                                        <?= htmlspecialchars($_SESSION['checkout']['payment']['postal_code']) ?><br>
                                        <?= htmlspecialchars($_SESSION['checkout']['payment']['country']) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        
                        <div class="terms-section">
                            <label class="terms-checkbox">
                                <input type="checkbox" name="terms_agreed" id="terms_agreed" value="1">
                                <span>I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and <a href="privacy.php" target="_blank">Privacy Policy</a></span>
                            </label>
                        </div>
                        
                        
                        <div class="form-actions edit-actions">
                            <button type="submit" name="action" value="back_to_requirements" class="btn-secondary">Edit Requirements</button>
                            <button type="submit" name="action" value="back_to_payment" class="btn-secondary">Edit Payment</button>
                        </div>
                    </div>
                    
                    
                    <aside class="review-sidebar">
                        <div class="order-summary-sidebar">
                            <h3>Order Summary</h3>
                            <p class="order-count">You will place <strong><?= count($_SESSION['cart']) ?></strong> order<?= count($_SESSION['cart']) > 1 ? 's' : '' ?></p>
                            <p class="order-note">Each service creates a separate order.</p>
                            
                            <div class="service-cards-list">
                                <?php foreach ($_SESSION['cart'] as $cartItem): ?>
                                    <div class="service-summary-card">
                                        <span class="checkmark">✓</span>
                                        <div class="service-summary-info">
                                            <span class="service-summary-title"><?= htmlspecialchars($cartItem->getTitle()) ?></span>
                                            <span class="service-summary-freelancer">by <?= htmlspecialchars($cartItem->getFreelancerName()) ?></span>
                                            <div class="service-summary-pricing">
                                                <span>Price: <?= htmlspecialchars($cartItem->getFormattedPrice()) ?></span>
                                                <span>Service Fee: $<?= number_format($cartItem->getPrice() * 0.05, 2) ?></span>
                                                <span class="service-summary-total">Total: $<?= number_format($cartItem->getTotalWithFee(), 2) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="summary-totals">
                                <div class="summary-row">
                                    <span>Services Subtotal:</span>
                                    <span>$<?= number_format($subtotal, 2) ?></span>
                                </div>
                                <div class="summary-row">
                                    <span>Total Service Fee (5%):</span>
                                    <span>$<?= number_format($serviceFee, 2) ?></span>
                                </div>
                                <div class="summary-row grand-total">
                                    <span>GRAND TOTAL:</span>
                                    <span>$<?= number_format($total, 2) ?></span>
                                </div>
                            </div>
                            
                            <button type="submit" name="action" value="place_order" class="btn-place-order">
                                Place Order
                            </button>
                            
                            <p class="secure-note">🔒 Secure checkout - Your information is protected</p>
                        </div>
                    </aside>
                </div>
            </form>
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
