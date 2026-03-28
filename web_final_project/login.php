<?php



ini_set('session.gc_maxlifetime', 86400);
session_set_cookie_params(86400);
session_start();

require_once 'db.php.inc';

$error = '';
$success = $_SESSION['registration_success'] ?? '';  
$remainingAttempts = null;
unset($_SESSION['registration_success']);  


if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'Client') {
        header('Location: services.php');    
    } else {
        header('Location: index.php');       
    }
    exit;
}



if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [];
}


$currentTime = time();
$_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], function($timestamp) use ($currentTime) {
    return ($currentTime - $timestamp) < 900;  
});


$attemptCount = count($_SESSION['login_attempts']);
if ($attemptCount >= 5) {
    $oldestAttempt = min($_SESSION['login_attempts']);
    $lockTimeRemaining = 900 - ($currentTime - $oldestAttempt);  
    
    if ($lockTimeRemaining > 0) {
        $minutesRemaining = ceil($lockTimeRemaining / 60);
        $error = "Account temporarily locked. Please try again in {$minutesRemaining} minute(s).";
    } else {
        
        $_SESSION['login_attempts'] = [];
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';  
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        try {
            
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            
            if ($user && password_verify($password, $user['password'])) {
                
                
                if ($user['status'] !== 'Active') {
                    $error = "Your account is inactive. Please contact support.";
                } else {
                    
                    
                    
                    $_SESSION['login_attempts'] = [];
                    
                    
                    $_SESSION['user'] = [
                        'id' => $user['user_id'],
                        'name' => $user['first_name'] . ' ' . $user['last_name'],
                        'email' => $user['email'],
                        'role' => $user['role'],          
                        'photo' => $user['profile_photo']  
                    ];
                    
                    
                    if ($user['role'] === 'Client') {
                        $_SESSION['cart_count'] = 0;
                    }
                    
                    
                    if ($user['role'] === 'Client') {
                        header('Location: services.php');   
                    } else {
                        header('Location: index.php');      
                    }
                    exit;
                }
            } else {
                
                
                
                $_SESSION['login_attempts'][] = $currentTime;
                $attemptCount = count($_SESSION['login_attempts']);
                
                $error = "Invalid email or password.";
                
                
                if ($attemptCount >= 3) {
                    $remainingAttempts = 5 - $attemptCount;
                    if ($remainingAttempts > 0) {
                        $error .= " You have {$remainingAttempts} attempt(s) remaining before your account is temporarily locked.";
                    }
                }
            }
        } catch (PDOException $e) {
            $error = "Login failed. Please try again.";
        }
    }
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
    <title>Login - Freelance Marketplace</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/pages/login.css">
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
        <h1>Login to Your Account</h1>
        
        <?php if ($success): ?>
            <div class="success-message">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form class="login-form" method="POST" action="login.php">
            
            <div class="form-group">
                <label for="email">Email <span class="required">*</span></label>
                <input type="email" id="email" name="email" 
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                       placeholder="Enter your email address"
                       required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" id="password" name="password" 
                       placeholder="Enter your password"
                       required>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn-submit">Login</button>
            </div>
            
            <div class="form-footer">
                <a href="forgot-password.php">Forgot password?</a>
            </div>
            
            <div class="form-footer">
                Don't have an account? <a href="register.php">Sign up</a>
            </div>
            
        </form>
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
