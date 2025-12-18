<?php
/**
 * Login Page
 * User authentication
 */

require_once __DIR__ . '/Backend/config/config.php';

$auth = new Auth();

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    Helpers::redirect('/browse.php');
}

$error = '';
$email = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!Helpers::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = Helpers::sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        $result = $auth->login($email, $password, $remember);
        
        if ($result['success']) {
            // Redirect to intended URL or browse page
            $redirect = $_SESSION['redirect_after_login'] ?? '/browse.php';
            unset($_SESSION['redirect_after_login']);
            Helpers::redirect($redirect);
        } else {
            $error = $result['message'];
            
            // Handle unverified email
            if (isset($result['needs_verification']) && $result['needs_verification']) {
                $_SESSION['unverified_email'] = $email;
            }
        }
    }
}

$pageTitle = 'Sign In - ' . SITE_NAME;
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
            <h1 class="auth-title">Welcome back</h1>
            <p class="auth-subtitle">Sign in to your account</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
                <?php if (isset($_SESSION['unverified_email'])): ?>
                    <br><br>
                    <a href="<?= BASE_PATH ?>/resend-verification.php" class="text-accent">Resend verification email</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="<?= BASE_PATH ?>/login.php">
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
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label required">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-input" 
                    required
                >
            </div>
            
            <div class="form-group flex justify-between items-center">
                <label class="form-check">
                    <input type="checkbox" name="remember" value="1">
                    <span class="text-sm">Remember me</span>
                </label>
                <a href="<?= BASE_PATH ?>/forgot-password.php" class="text-sm text-accent">Forgot password?</a>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block btn-lg">
                Sign In
            </button>
        </form>
        
        <div class="auth-footer">
            Don't have an account? <a href="<?= BASE_PATH ?>/register.php">Create one</a>
        </div>
    </div>
</body>
</html>

