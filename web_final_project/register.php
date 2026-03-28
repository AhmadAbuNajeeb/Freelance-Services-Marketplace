<?php

session_start();
require_once 'db.php.inc';

$errors = [];        
$fieldErrors = [];   
$success = '';
$formData = [];      


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';              
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $role = $_POST['role'] ?? '';                      
    $bio = trim($_POST['bio'] ?? '');
    $ageVerification = isset($_POST['age_verification']);
    
    
    $formData = [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'phone' => $phone,
        'country' => $country,
        'city' => $city,
        'role' => $role,
        'bio' => $bio,
        'age_verification' => $ageVerification
    ];
    
    
    
    
    
    
    if (empty($firstName)) {
        $errors[] = "First name is required.";
        $fieldErrors['first_name'] = true;
    } elseif (!preg_match('/^[a-zA-Z\s]{2,50}$/', $firstName)) {
        $errors[] = "First name must be 2-50 characters, letters and spaces only.";
        $fieldErrors['first_name'] = true;
    }
    
    
    if (empty($lastName)) {
        $errors[] = "Last name is required.";
        $fieldErrors['last_name'] = true;
    } elseif (!preg_match('/^[a-zA-Z\s]{2,50}$/', $lastName)) {
        $errors[] = "Last name must be 2-50 characters, letters and spaces only.";
        $fieldErrors['last_name'] = true;
    }
    
    
    if (empty($email)) {
        $errors[] = "Email is required.";
        $fieldErrors['email'] = true;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
        $fieldErrors['email'] = true;
    } else {
        
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Email already exists in the system.";
            $fieldErrors['email'] = true;
        }
    }
    
    
    if (empty($password)) {
        $errors[] = "Password is required.";
        $fieldErrors['password'] = true;
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
        $fieldErrors['password'] = true;
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
        $fieldErrors['password'] = true;
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter.";
        $fieldErrors['password'] = true;
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
        $fieldErrors['password'] = true;
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character.";
        $fieldErrors['password'] = true;
    }
    
    
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
        $fieldErrors['confirm_password'] = true;
    }
    
    
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
        $fieldErrors['phone'] = true;
    } elseif (!preg_match('/^\d{10}$/', $phone)) {
        $errors[] = "Phone number must be exactly 10 digits.";
        $fieldErrors['phone'] = true;
    }
    
    
    if (empty($role) || !in_array($role, ['Client', 'Freelancer'])) {
        $errors[] = "Please select a valid account type.";
        $fieldErrors['role'] = true;
    }
    
    
    if (empty($country)) {
        $errors[] = "Country is required.";
        $fieldErrors['country'] = true;
    }
    
    
    if (empty($city)) {
        $errors[] = "City is required.";
        $fieldErrors['city'] = true;
    }
    
    
    if ($role === 'Freelancer') {
        if (empty($bio)) {
            $errors[] = "Bio/About is required for Freelancers.";
            $fieldErrors['bio'] = true;
        } elseif (strlen($bio) > 500) {
            $errors[] = "Bio/About must not exceed 500 characters.";
            $fieldErrors['bio'] = true;
        }
    }
    
    
    if (!$ageVerification) {
        $errors[] = "You must confirm that you are 18+ years old.";
        $fieldErrors['age_verification'] = true;
    }
    
    
    
    
    if (empty($errors)) {
        try {
            
            
            do {
                $userId = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
                $stmt = $pdo->prepare('SELECT user_id FROM users WHERE user_id = ?');
                $stmt->execute([$userId]);
            } while ($stmt->fetch());
            
            
            
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            
            $defaultPhoto = 'images/default-avatar.svg';
            
            
            $sql = "INSERT INTO users (user_id, first_name, last_name, email, password, phone, country, city, role, status, profile_photo) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $firstName, $lastName, $email, $hashedPassword, $phone, $country, $city, $role, $defaultPhoto]);
            
            
            $success = true;
            
        } catch (PDOException $e) {
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
}


$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}


$countries = ['Jordan', 'Palestine', 'Lebanon', 'Syria', 'Egypt', 'Saudi Arabia', 'UAE', 'Kuwait', 'Qatar', 'Bahrain', 'Oman', 'Yemen', 'Iraq', 'Turkey', 'United States', 'United Kingdom', 'Canada', 'Australia'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?php if ($success): ?>
    <meta http-equiv="refresh" content="3;url=login.php">
    <?php endif; ?>
    <title>User Registration - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/register.css">
</head>
<body>


<a href="#main-content" class="skip-link">Skip to main content</a>

<header class="header">
    <div class="logo">
        <a href="index.php">Freelance Marketplace</a>
    </div>
    <div class="user-controls">
        <a href="login.php" class="btn">Login</a>
        <a href="register.php" class="btn outline">Sign Up</a>
    </div>
</header>

<div class="container">
    <nav class="sidebar">
        <ul>
            <li><a class="<?= isActive('index.php') ?>" href="index.php">Home</a></li>
            <li><a class="<?= isActive('services.php') ?>" href="services.php">Browse Services</a></li>
            <li><a class="<?= isActive('login.php') ?>" href="login.php">Login</a></li>
            <li><a class="<?= isActive('register.php') ?>" href="register.php">Sign Up</a></li>
        </ul>
    </nav>
    
    <main id="main-content" class="content">
        <h1>Create Your Account</h1>
        
        <?php if ($success): ?>
            <div class="success-message">
                <h2>✓ Account created successfully!</h2>
                <p>Redirecting to login page in 3 seconds...</p>
                <p>Or <a href="login.php">click here to login now</a>.</p>
            </div>
        <?php else: ?>
        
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
        
        <form class="registration-form" method="POST" action="register.php">
            
            
            <div class="form-section">
                <h2>Personal Information</h2>
                
                <div class="form-group">
                    <label for="first_name">First Name <span class="required">*</span></label>
                    <input type="text" id="first_name" name="first_name" 
                           class="<?= isset($fieldErrors['first_name']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($formData['first_name'] ?? '') ?>" 
                           placeholder="Enter your first name"
                           required>
                    <small>2-50 characters, letters and spaces only</small>
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name <span class="required">*</span></label>
                    <input type="text" id="last_name" name="last_name" 
                           class="<?= isset($fieldErrors['last_name']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($formData['last_name'] ?? '') ?>" 
                           placeholder="Enter your last name"
                           required>
                    <small>2-50 characters, letters and spaces only</small>
                </div>
                
                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" 
                           class="<?= isset($fieldErrors['email']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($formData['email'] ?? '') ?>" 
                           placeholder="example@email.com"
                           required>
                    <small>Valid email format (with @ and domain)</small>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" 
                           class="<?= isset($fieldErrors['phone']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($formData['phone'] ?? '') ?>" 
                           placeholder="1234567890"
                           maxlength="10" required>
                    <small>Exactly 10 digits, numbers only</small>
                </div>
                
                <div class="form-group">
                    <label for="country">Country <span class="required">*</span></label>
                    <select id="country" name="country" class="<?= isset($fieldErrors['country']) ? 'error' : '' ?>" required>
                        <option value="">Select a country</option>
                        <?php foreach ($countries as $country): ?>
                            <option value="<?= $country ?>" <?= ($formData['country'] ?? '') === $country ? 'selected' : '' ?>>
                                <?= $country ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="city">City <span class="required">*</span></label>
                    <input type="text" id="city" name="city" 
                           class="<?= isset($fieldErrors['city']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($formData['city'] ?? '') ?>" 
                           placeholder="Enter your city"
                           required>
                </div>
            </div>
            
            
            <div class="form-section">
                <h2>Account Security</h2>
                
                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <input type="password" id="password" name="password" 
                           class="<?= isset($fieldErrors['password']) ? 'error' : '' ?>" 
                           placeholder="Create a strong password"
                           required>
                    <small>Min 8 chars: 1 upper, 1 lower, 1 number, 1 special char</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           class="<?= isset($fieldErrors['confirm_password']) ? 'error' : '' ?>" 
                           placeholder="Re-enter your password"
                           required>
                    <small>Must match Password</small>
                </div>
            </div>
            
            
            <div class="form-section">
                <h2>Account Type</h2>
                
                <div class="form-group">
                    <label>Account Type <span class="required">*</span></label>
                    <div class="radio-group <?= isset($fieldErrors['role']) ? 'error' : '' ?>">
                        <label>
                            <input type="radio" name="role" value="Client" 
                                   <?= ($formData['role'] ?? '') === 'Client' ? 'checked' : '' ?> required>
                            Client
                        </label>
                        <label>
                            <input type="radio" name="role" value="Freelancer" 
                                   <?= ($formData['role'] ?? '') === 'Freelancer' ? 'checked' : '' ?> required>
                            Freelancer
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="bio">Bio/About <span class="required-freelancer">*</span></label>
                    <textarea id="bio" name="bio" 
                              class="<?= isset($fieldErrors['bio']) ? 'error' : '' ?>" 
                              maxlength="500"
                              placeholder="Tell us about yourself (required for Freelancers)"><?= htmlspecialchars($formData['bio'] ?? '') ?></textarea>
                    <small>Optional for Client, <strong>Required for Freelancer</strong> (max 500 chars)</small>
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group <?= isset($fieldErrors['age_verification']) ? 'error' : '' ?>">
                        <label>
                            <input type="checkbox" name="age_verification" 
                                   <?= ($formData['age_verification'] ?? false) ? 'checked' : '' ?> required>
                            I am 18+ years old <span class="required">*</span>
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="login.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn-submit">Create Account</button>
            </div>
            
            <div class="form-footer">
                Already have an account? <a href="login.php">Login here</a>
            </div>
            
        </form>
        
        <?php endif; ?>
    </main>
</div>

<footer class="footer">
    <div class="footer-content">
        <p>© 2024 Freelance Marketplace. All rights reserved.</p>
        <div class="footer-links">
            <a href="terms.php">Terms of Service</a>
            <a href="privacy.php">Privacy Policy</a>
            <a href="contact.php">Contact Us</a>
        </div>
    </div>
</footer>

</body>
</html>
