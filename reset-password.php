<?php
/**
 * Reset Password Page
 * Set new password using reset token
 */

require_once __DIR__ . '/Backend/config/config.php';

$auth = new Auth();

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    Helpers::redirect('/browse.php');
}

// Get token from URL
$token = isset($_GET['token']) ? Helpers::sanitize($_GET['token']) : '';

if (empty($token)) {
    Helpers::setFlash('error', 'Invalid reset link.');
    Helpers::redirect('/forgot-password.php');
}

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!Helpers::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            $result = $auth->resetPassword($token, $password);
            
            if ($result['success']) {
                Helpers::setFlash('success', $result['message']);
                Helpers::redirect('/login.php');
            } else {
                $error = $result['message'];
            }
        }
    }
}

$pageTitle = 'Reset Password - ' . SITE_NAME;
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
            <h1 class="auth-title">Set new password</h1>
            <p class="auth-subtitle">Choose a strong password for your account</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="<?= BASE_PATH ?>/reset-password.php?token=<?= htmlspecialchars($token) ?>">
            <input type="hidden" name="csrf_token" value="<?= Helpers::generateCSRFToken() ?>">
            
            <div class="form-group">
                <label for="password" class="form-label required">New Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-input" 
                    required 
                    minlength="8"
                    autofocus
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
            
            <button type="submit" class="btn btn-primary btn-block btn-lg">
                Reset Password
            </button>
        </form>
        
        <div class="auth-footer">
            <a href="<?= BASE_PATH ?>/login.php">Back to sign in</a>
        </div>
    </div>
</body>
</html>

