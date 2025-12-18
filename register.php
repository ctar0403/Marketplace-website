<?php
/**
 * Registration Page
 * New user account creation
 */

require_once __DIR__ . '/Backend/config/config.php';

$auth = new Auth();

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    Helpers::redirect('/browse.php');
}

$errors = [];
$email = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!Helpers::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $email = Helpers::sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $agreeTerms = isset($_POST['agree_terms']);
        
        // Validate inputs
        if (empty($email)) {
            $errors[] = 'Email is required.';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required.';
        }
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
        
        if (!$agreeTerms) {
            $errors[] = 'You must agree to the Terms of Use.';
        }
        
        // If no validation errors, attempt registration
        if (empty($errors)) {
            $result = $auth->register($email, $password);
            
            if ($result['success']) {
                Helpers::setFlash('success', $result['message']);
                Helpers::redirect('/login.php');
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

$pageTitle = 'Create Account - ' . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0D0D0D">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_PATH ?>/Frontend/assets/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= BASE_PATH ?>/Frontend/css/main.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <a href="<?= BASE_PATH ?>/" class="auth-logo">
                <svg width="60" height="60" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="50" cy="50" r="45" fill="var(--color-accent)"/>
                    <path d="M30 45 L50 30 L70 45 L70 70 L30 70 Z" fill="var(--bg-primary)"/>
                    <rect x="42" y="52" width="16" height="18" fill="var(--color-accent)"/>
                </svg>
            </a>
            <h1 class="auth-title">Create an account</h1>
            <p class="auth-subtitle">Join our marketplace community</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul class="m-0" style="padding-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="<?= BASE_PATH ?>/register.php">
            <input type="hidden" name="csrf_token" value="<?= Helpers::generateCSRFToken() ?>">
            
            <div class="form-group">
                <label for="email" class="form-label required">Email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-input" 
                    value="<?= htmlspecialchars($email) ?>"
                    required 
                    autofocus
                >
                <p class="form-hint">We'll send you a verification email</p>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label required">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-input" 
                    required
                    minlength="8"
                >
                <p class="form-hint">At least 8 characters with uppercase, lowercase, and number</p>
            </div>
            
            <div class="form-group">
                <label for="confirm_password" class="form-label required">Confirm Password</label>
                <input 
                    type="password" 
                    id="confirm_password" 
                    name="confirm_password" 
                    class="form-input" 
                    required
                >
            </div>
            
            <div class="form-group">
                <label class="form-check">
                    <input type="checkbox" name="agree_terms" value="1" required>
                    <span class="text-sm">
                        I agree to the <a href="<?= BASE_PATH ?>/terms.php" class="text-accent">Terms of Use</a> 
                        and <a href="<?= BASE_PATH ?>/privacy.php" class="text-accent">Privacy Policy</a>
                    </span>
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block btn-lg">
                Create Account
            </button>
        </form>
        
        <div class="auth-footer">
            Already have an account? <a href="<?= BASE_PATH ?>/login.php">Sign in</a>
        </div>
    </div>
</body>
</html>

