<?php

session_start();
require_once 'db.php.inc';


if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user']['id'];
$errors = [];        
$fieldErrors = [];   
$success = '';
$formData = [];      




try {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    
    if (!$user) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    
    
    $formData = [
        'email' => $user['email'],
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'phone' => $user['phone'],
        'country' => $user['country'],
        'city' => $user['city'],
        'professional_title' => $user['professional_title'] ?? '',
        'bio' => $user['bio'] ?? '',
        'skills' => $user['skills'] ?? '',
        'years_experience' => $user['years_experience'] ?? ''
    ];
    
} catch (PDOException $e) {
    die('Error fetching user data: ' . $e->getMessage());
}




$stats = [];
if ($user['role'] === 'Freelancer') {
    try {
        
        $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM services WHERE freelancer_id = ?');
        $stmt->execute([$userId]);
        $stats['total_services'] = $stmt->fetch()['total'];
        
        
        $stmt = $pdo->prepare('SELECT COUNT(*) as active FROM services WHERE freelancer_id = ? AND status = "Active"');
        $stmt->execute([$userId]);
        $stats['active_services'] = $stmt->fetch()['active'];
        
        
        $stmt = $pdo->prepare('SELECT COUNT(*) as featured FROM services WHERE freelancer_id = ? AND featured_status = "Yes"');
        $stmt->execute([$userId]);
        $stats['featured_services'] = $stmt->fetch()['featured'];
        
        
        $stmt = $pdo->prepare('SELECT COUNT(*) as completed FROM orders WHERE freelancer_id = ? AND status = "Completed"');
        $stmt->execute([$userId]);
        $stats['completed_orders'] = $stmt->fetch()['completed'];
        
    } catch (PDOException $e) {
        
        $stats = [
            'total_services' => 0,
            'active_services' => 0,
            'featured_services' => 0,
            'completed_orders' => 0
        ];
    }
}




if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    
    $email = trim($_POST['email'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    
    $professionalTitle = trim($_POST['professional_title'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $yearsExperience = trim($_POST['years_experience'] ?? '');
    
    
    $formData = [
        'email' => $email,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'phone' => $phone,
        'country' => $country,
        'city' => $city,
        'professional_title' => $professionalTitle,
        'bio' => $bio,
        'skills' => $skills,
        'years_experience' => $yearsExperience
    ];
    
    
    
    
    
    
    if (empty($email)) {
        $errors[] = "Email is required.";
        $fieldErrors['email'] = true;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
        $fieldErrors['email'] = true;
    } else {
        
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ?');
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            $errors[] = "Email already exists in the system.";
            $fieldErrors['email'] = true;
        }
    }
    
    
    
    if (empty($firstName)) {
        $errors[] = "First name is required.";
        $fieldErrors['first_name'] = true;
    } elseif (!preg_match('/^[a-zA-Z\s]{2,50}$/', $firstName)) {
        $errors[] = "First name must be 2-50 characters, letters only.";
        $fieldErrors['first_name'] = true;
    }
    
    
    if (empty($lastName)) {
        $errors[] = "Last name is required.";
        $fieldErrors['last_name'] = true;
    } elseif (!preg_match('/^[a-zA-Z\s]{2,50}$/', $lastName)) {
        $errors[] = "Last name must be 2-50 characters, letters only.";
        $fieldErrors['last_name'] = true;
    }
    
    
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
        $fieldErrors['phone'] = true;
    } elseif (!preg_match('/^\d{10}$/', $phone)) {
        $errors[] = "Phone number must be exactly 10 digits.";
        $fieldErrors['phone'] = true;
    }
    
    
    if (empty($country)) {
        $errors[] = "Country is required.";
        $fieldErrors['country'] = true;
    }
    
    
    if (empty($city)) {
        $errors[] = "City is required.";
        $fieldErrors['city'] = true;
    } elseif (strlen($city) < 2 || strlen($city) > 50) {
        $errors[] = "City must be 2-50 characters.";
        $fieldErrors['city'] = true;
    }
    
    
    
    
    $updatePassword = false;
    if (!empty($newPassword) || !empty($confirmPassword)) {
        
        if (empty($currentPassword)) {
            $errors[] = "Current password is required to change password.";
            $fieldErrors['current_password'] = true;
        } else {
            
            if (!password_verify($currentPassword, $user['password'])) {
                $errors[] = "Current password is incorrect.";
                $fieldErrors['current_password'] = true;
            }
        }
        
        
        if (empty($newPassword)) {
            $errors[] = "New password is required.";
            $fieldErrors['new_password'] = true;
        } elseif (strlen($newPassword) < 8) {
            $errors[] = "New password must be at least 8 characters.";
            $fieldErrors['new_password'] = true;
        } elseif (!preg_match('/[A-Z]/', $newPassword)) {
            $errors[] = "New password must contain at least one uppercase letter.";
            $fieldErrors['new_password'] = true;
        } elseif (!preg_match('/[a-z]/', $newPassword)) {
            $errors[] = "New password must contain at least one lowercase letter.";
            $fieldErrors['new_password'] = true;
        } elseif (!preg_match('/[0-9]/', $newPassword)) {
            $errors[] = "New password must contain at least one number.";
            $fieldErrors['new_password'] = true;
        } elseif (!preg_match('/[^a-zA-Z0-9]/', $newPassword)) {
            $errors[] = "New password must contain at least one special character.";
            $fieldErrors['new_password'] = true;
        }
        
        
        if ($newPassword !== $confirmPassword) {
            $errors[] = "New passwords do not match.";
            $fieldErrors['confirm_password'] = true;
        }
        
        
        if (empty($fieldErrors['current_password']) && empty($fieldErrors['new_password']) && empty($fieldErrors['confirm_password'])) {
            $updatePassword = true;
        }
    }
    
    
    
    
    if ($user['role'] === 'Freelancer') {
        
        if (empty($professionalTitle)) {
            $errors[] = "Professional title is required.";
            $fieldErrors['professional_title'] = true;
        } elseif (strlen($professionalTitle) < 10 || strlen($professionalTitle) > 100) {
            $errors[] = "Professional title must be 10-100 characters.";
            $fieldErrors['professional_title'] = true;
        }
        
        
        if (empty($bio)) {
            $errors[] = "Bio/Description is required.";
            $fieldErrors['bio'] = true;
        } elseif (strlen($bio) < 50 || strlen($bio) > 500) {
            $errors[] = "Bio/Description must be 50-500 characters.";
            $fieldErrors['bio'] = true;
        }
        
        
        if (!empty($skills) && strlen($skills) > 200) {
            $errors[] = "Skills must not exceed 200 characters.";
            $fieldErrors['skills'] = true;
        }
        
        
        if (!empty($yearsExperience)) {
            if (!is_numeric($yearsExperience) || $yearsExperience < 0 || $yearsExperience > 50) {
                $errors[] = "Years of experience must be a number between 0 and 50.";
                $fieldErrors['years_experience'] = true;
            }
        }
    }
    
    
    
    
    $updatePhoto = false;
    $newPhotoPath = null;
    
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profile_photo'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error uploading file. Please try again.";
            $fieldErrors['profile_photo'] = true;
        } else {
            
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            $fileType = mime_content_type($file['tmp_name']);
            
            if (!in_array($fileType, $allowedTypes)) {
                $errors[] = "Profile photo must be JPG, JPEG, or PNG format.";
                $fieldErrors['profile_photo'] = true;
            }
            
            
            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = "Profile photo must not exceed 2MB.";
                $fieldErrors['profile_photo'] = true;
            }
            
            
            $imageInfo = getimagesize($file['tmp_name']);
            if ($imageInfo === false) {
                $errors[] = "Invalid image file.";
                $fieldErrors['profile_photo'] = true;
            } elseif ($imageInfo[0] < 300 || $imageInfo[1] < 300) {
                $errors[] = "Profile photo must be at least 300x300 pixels.";
                $fieldErrors['profile_photo'] = true;
            }
            
            if (!isset($fieldErrors['profile_photo'])) {
                $updatePhoto = true;
            }
        }
    }
    
    
    
    
    if (empty($errors)) {
        try {
            
            $pdo->beginTransaction();
            
            
            if ($updatePhoto) {
                
                $uploadDir = 'uploads/profiles/' . $userId . '/';
                
                
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                
                $oldPhoto = $user['profile_photo'];
                if ($oldPhoto && file_exists($oldPhoto) && strpos($oldPhoto, 'uploads/profiles/') !== false) {
                    unlink($oldPhoto);
                }
                
                
                $extension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
                $newPhotoPath = $uploadDir . 'profile_photo.' . strtolower($extension);
                
                if (!move_uploaded_file($_FILES['profile_photo']['tmp_name'], $newPhotoPath)) {
                    throw new Exception("Failed to upload profile photo.");
                }
            }
            
            
            $updateFields = [
                'email' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone' => $phone,
                'country' => $country,
                'city' => $city
            ];
            
            
            if ($user['role'] === 'Freelancer') {
                $updateFields['professional_title'] = $professionalTitle;
                $updateFields['bio'] = $bio;
                $updateFields['skills'] = $skills ?: null;
                $updateFields['years_experience'] = $yearsExperience !== '' ? (int)$yearsExperience : null;
            }
            
            
            if ($updatePhoto && $newPhotoPath) {
                $updateFields['profile_photo'] = $newPhotoPath;
            }
            
            
            if ($updatePassword) {
                $updateFields['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            
            
            $setParts = [];
            $values = [];
            foreach ($updateFields as $field => $value) {
                $setParts[] = "$field = ?";
                $values[] = $value;
            }
            $values[] = $userId;  
            
            $sql = "UPDATE users SET " . implode(', ', $setParts) . " WHERE user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
            
            $pdo->commit();  
            
            
            $_SESSION['user']['name'] = $firstName . ' ' . $lastName;
            $_SESSION['user']['email'] = $email;
            if ($updatePhoto && $newPhotoPath) {
                $_SESSION['user']['photo'] = $newPhotoPath;
            }
            
            
            $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            
            $formData = [
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'phone' => $user['phone'],
                'country' => $user['country'],
                'city' => $user['city'],
                'professional_title' => $user['professional_title'] ?? '',
                'bio' => $user['bio'] ?? '',
                'skills' => $user['skills'] ?? '',
                'years_experience' => $user['years_experience'] ?? ''
            ];
            
            $success = "Profile updated successfully!";
            
        } catch (Exception $e) {
            $pdo->rollBack();  
            $errors[] = "Failed to update profile: " . $e->getMessage();
        }
    }
}


$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}


$countries = ['Jordan', 'Palestine', 'Lebanon', 'Syria', 'Egypt', 'Saudi Arabia', 'UAE', 'Kuwait', 'Qatar', 'Bahrain', 'Oman', 'Yemen', 'Iraq', 'Turkey', 'United States', 'United Kingdom', 'Canada', 'Australia'];


$memberSince = date('F Y', strtotime($user['registration_date']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/profile.css">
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
            <img src="<?= htmlspecialchars($user['profile_photo'] ?: 'images/default-avatar.svg'); ?>" alt="User Photo">
            <span><?= htmlspecialchars($_SESSION['user']['name']); ?></span>
        </a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</header>

<div class="container">
    <nav class="sidebar">
        <ul>
            <?php if ($_SESSION['user']['role'] === 'Client'): ?>
                <li><a class="<?= isActive('index.php') ?>" href="index.php">Home</a></li>
                <li><a class="<?= isActive('services.php') ?>" href="services.php">Browse Services</a></li>
                <li><a class="<?= isActive('cart.php') ?>" href="cart.php">🛒 Cart</a></li>
                <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
                <li><a class="<?= isActive('profile.php') ?>" href="profile.php">My Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            <?php else: ?>
                <li><a class="<?= isActive('index.php') ?>" href="index.php">Home</a></li>
                <li><a class="<?= isActive('services.php') ?>" href="services.php">Browse Services</a></li>
                <li><a class="<?= isActive('my-services.php') ?>" href="my-services.php">My Services</a></li>
                <li><a class="<?= isActive('orders.php') ?>" href="orders.php">My Orders</a></li>
                <li><a class="<?= isActive('profile.php') ?>" href="profile.php">My Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <main id="main-content" class="content profile-content">
        <h1>My Profile</h1>
        
        <div class="profile-layout">
            
            <div class="profile-left">
                
                <div class="profile-card-section">
                    <div class="profile-photo-container">
                        <img src="<?= htmlspecialchars($user['profile_photo'] ?: 'images/default-avatar.svg'); ?>" 
                             alt="Profile Photo" class="profile-photo">
                    </div>
                    <div class="profile-info">
                        <h2 class="profile-name"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h2>
                        <span class="role-badge <?= strtolower($user['role']); ?>"><?= $user['role']; ?></span>
                        <p class="profile-email"><?= htmlspecialchars($user['email']); ?></p>
                        <p class="member-since">Member since <?= $memberSince; ?></p>
                    </div>
                </div>
                
                <?php if ($user['role'] === 'Freelancer'): ?>
                
                <div class="stats-card">
                    <h3>Statistics</h3>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-number"><?= $stats['total_services']; ?></span>
                            <span class="stat-label">Total Services</span>
                        </div>
                        <div class="stat-item active">
                            <span class="stat-number"><?= $stats['active_services']; ?></span>
                            <span class="stat-label">Active Services</span>
                        </div>
                        <div class="stat-item featured <?= $stats['featured_services'] >= 3 ? 'at-limit' : ''; ?>">
                            <span class="stat-number"><?= $stats['featured_services']; ?>/3</span>
                            <span class="stat-label">Featured</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?= $stats['completed_orders']; ?></span>
                            <span class="stat-label">Completed Orders</span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            
            <div class="profile-right">
                <?php if ($success): ?>
                    <div class="success-message">
                        <strong>✓ <?= htmlspecialchars($success) ?></strong>
                    </div>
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
                
                <form class="edit-profile-form" method="POST" action="profile.php" enctype="multipart/form-data">
                    
                    
                    <div class="form-section">
                        <h2>Account Information</h2>
                        
                        <div class="form-group">
                            <label for="email">Email <span class="required">*</span></label>
                            <input type="email" id="email" name="email" 
                                   class="<?= isset($fieldErrors['email']) ? 'error' : '' ?>"
                                   value="<?= htmlspecialchars($formData['email']) ?>" 
                                   placeholder="example@email.com"
                                   required>
                            <small>Valid email format required</small>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="current_password">Current Password <span class="optional">(optional)</span></label>
                                <input type="password" id="current_password" name="current_password" 
                                       class="<?= isset($fieldErrors['current_password']) ? 'error' : '' ?>"
                                       placeholder="Enter current password to change it">
                                <small>Required only if changing password</small>
                            </div>
                        </div>
                        
                        <div class="form-row two-col">
                            <div class="form-group">
                                <label for="new_password">New Password <span class="optional">(optional)</span></label>
                                <input type="password" id="new_password" name="new_password" 
                                       class="<?= isset($fieldErrors['new_password']) ? 'error' : '' ?>"
                                       placeholder="Enter new password">
                                <small>Min 8 chars, 1 upper, 1 lower, 1 number, 1 special</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password <span class="optional">(optional)</span></label>
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       class="<?= isset($fieldErrors['confirm_password']) ? 'error' : '' ?>"
                                       placeholder="Re-enter new password">
                                <small>Must match new password</small>
                            </div>
                        </div>
                    </div>
                    
                    
                    <div class="form-section">
                        <h2>Personal Information</h2>
                        
                        <div class="form-row two-col">
                            <div class="form-group">
                                <label for="first_name">First Name <span class="required">*</span></label>
                                <input type="text" id="first_name" name="first_name" 
                                       class="<?= isset($fieldErrors['first_name']) ? 'error' : '' ?>"
                                       value="<?= htmlspecialchars($formData['first_name']) ?>" 
                                       placeholder="Enter your first name"
                                       required>
                                <small>2-50 characters, letters only</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name <span class="required">*</span></label>
                                <input type="text" id="last_name" name="last_name" 
                                       class="<?= isset($fieldErrors['last_name']) ? 'error' : '' ?>"
                                       value="<?= htmlspecialchars($formData['last_name']) ?>" 
                                       placeholder="Enter your last name"
                                       required>
                                <small>2-50 characters, letters only</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number <span class="required">*</span></label>
                            <input type="tel" id="phone" name="phone" 
                                   class="<?= isset($fieldErrors['phone']) ? 'error' : '' ?>"
                                   value="<?= htmlspecialchars($formData['phone']) ?>" 
                                   placeholder="1234567890"
                                   maxlength="10" required>
                            <small>Exactly 10 digits</small>
                        </div>
                        
                        <div class="form-row two-col">
                            <div class="form-group">
                                <label for="country">Country <span class="required">*</span></label>
                                <select id="country" name="country" class="<?= isset($fieldErrors['country']) ? 'error' : '' ?>" required>
                                    <option value="">Select a country</option>
                                    <?php foreach ($countries as $countryOption): ?>
                                        <option value="<?= $countryOption ?>" <?= $formData['country'] === $countryOption ? 'selected' : '' ?>>
                                            <?= $countryOption ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="city">City <span class="required">*</span></label>
                                <input type="text" id="city" name="city" 
                                       class="<?= isset($fieldErrors['city']) ? 'error' : '' ?>"
                                       value="<?= htmlspecialchars($formData['city']) ?>" 
                                       placeholder="Enter your city"
                                       required>
                                <small>2-50 characters</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="profile_photo">Profile Photo <span class="optional">(optional)</span></label>
                            <div class="photo-upload-container">
                                <div class="current-photo">
                                    <img src="<?= htmlspecialchars($user['profile_photo'] ?: 'images/default-avatar.svg'); ?>" 
                                         alt="Current Photo" id="photo-preview">
                                </div>
                                <div class="photo-upload-info">
                                    <input type="file" name="profile_photo" id="profile_photo" accept="image/jpeg,image/jpg,image/png"
                                           class="<?= isset($fieldErrors['profile_photo']) ? 'error' : '' ?>">
                                    <small>JPG, JPEG, or PNG. Max 2MB. Min 300x300px.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($user['role'] === 'Freelancer'): ?>
                    
                    <div class="form-section">
                        <h2>Professional Information</h2>
                        
                        <div class="form-group">
                            <label for="professional_title">Professional Title <span class="required">*</span></label>
                            <input type="text" id="professional_title" name="professional_title" 
                                   class="<?= isset($fieldErrors['professional_title']) ? 'error' : '' ?>"
                                   value="<?= htmlspecialchars($formData['professional_title']) ?>" 
                                   placeholder="e.g., Full Stack Web Developer"
                                   required>
                            <small>10-100 characters (e.g., "Full Stack Web Developer")</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="bio">Bio/Description <span class="required">*</span></label>
                            <textarea id="bio" name="bio" rows="4" 
                                      class="<?= isset($fieldErrors['bio']) ? 'error' : '' ?>" 
                                      placeholder="Describe your expertise, experience, and what makes you unique..."
                                      required><?= htmlspecialchars($formData['bio']) ?></textarea>
                            <small>50-500 characters. Describe your expertise and experience.</small>
                        </div>
                        
                        <div class="form-row two-col">
                            <div class="form-group">
                                <label for="skills">Skills <span class="optional">(optional)</span></label>
                                <input type="text" id="skills" name="skills" 
                                       class="<?= isset($fieldErrors['skills']) ? 'error' : '' ?>"
                                       value="<?= htmlspecialchars($formData['skills']) ?>"
                                       placeholder="PHP, JavaScript, MySQL, etc.">
                                <small>Comma-separated, max 200 chars (e.g., "PHP, JavaScript, MySQL")</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="years_experience">Years of Experience <span class="optional">(optional)</span></label>
                                <input type="number" id="years_experience" name="years_experience" min="0" max="50"
                                       class="<?= isset($fieldErrors['years_experience']) ? 'error' : '' ?>"
                                       value="<?= htmlspecialchars($formData['years_experience']) ?>"
                                       placeholder="e.g., 5">
                                <small>0-50 years</small>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-actions">
                        <a href="profile.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn-submit">Save Changes</button>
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
            <a href="contact.php">Contact Us</a>
        </div>
    </div>
</footer>

</body>
</html>
