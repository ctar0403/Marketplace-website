<?php
/**
 * Resend Verification Email
 * Allows users to request a new verification email
 */

require_once __DIR__ . '/Backend/config/config.php';

$auth = new Auth();

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    Helpers::redirect('/browse.php');
}

$message = '';
$messageType = '';
$email = $_SESSION['unverified_email'] ?? '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!Helpers::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid request. Please try again.';
        $messageType = 'error';
    } else {
        $email = Helpers::sanitize($_POST['email'] ?? '');
        
        if (empty($email)) {
            $message = 'Please enter your email address.';
            $messageType = 'error';
        } else {
            $result = $auth->resendVerification($email);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'error';
            
            // Clear stored email on success
            if ($result['success']) {
                unset($_SESSION['unverified_email']);
            }
        }
    }
}

$pageTitle = 'Resend Verification - ' . SITE_NAME;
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
            <h1 class="auth-title">Verify your email</h1>
            <p class="auth-subtitle">We'll send you a new verification link</p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="<?= BASE_PATH ?>/resend-verification.php">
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
            
            <button type="submit" class="btn btn-primary btn-block btn-lg">
                Resend Verification Email
            </button>
        </form>
        
        <div class="auth-footer">
            <a href="<?= BASE_PATH ?>/login.php">Back to sign in</a>
        </div>
    </div>
</body>
</html>

