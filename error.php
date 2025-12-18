<?php
/**
 * Error Page
 * Handles HTTP error codes
 */

require_once __DIR__ . '/Backend/config/config.php';

// Get error code
$errorCode = isset($_GET['code']) ? (int)$_GET['code'] : 404;

// Define error messages
$errors = [
    400 => [
        'title' => 'Bad Request',
        'message' => 'The request could not be understood by the server.'
    ],
    401 => [
        'title' => 'Unauthorized',
        'message' => 'You need to be logged in to access this page.'
    ],
    403 => [
        'title' => 'Forbidden',
        'message' => 'You don\'t have permission to access this resource.'
    ],
    404 => [
        'title' => 'Page Not Found',
        'message' => 'The page you\'re looking for doesn\'t exist or has been moved.'
    ],
    500 => [
        'title' => 'Server Error',
        'message' => 'Something went wrong on our end. Please try again later.'
    ]
];

// Get error details or use 404 as default
$error = $errors[$errorCode] ?? $errors[404];

// Set HTTP response code
http_response_code($errorCode);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0D0D0D">
    <title><?= $error['title'] ?> - Marketplace</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_PATH ?>/Frontend/assets/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= BASE_PATH ?>/Frontend/css/main.css">
</head>
<body class="auth-page">
    <div class="auth-card" style="text-align: center;">
        <div style="font-size: 72px; color: var(--color-accent); margin-bottom: var(--space-4);">
            <?= $errorCode ?>
        </div>
        <h1 class="auth-title"><?= $error['title'] ?></h1>
        <p class="auth-subtitle" style="margin-bottom: var(--space-8);">
            <?= $error['message'] ?>
        </p>
        
        <div class="flex gap-4 justify-center" style="flex-wrap: wrap;">
            <a href="<?= BASE_PATH ?>/" class="btn btn-primary">Go Home</a>
            <a href="<?= BASE_PATH ?>/browse.php" class="btn btn-secondary">Browse Listings</a>
        </div>
        
        <div class="auth-footer" style="margin-top: var(--space-8);">
            <a href="javascript:history.back()">← Go Back</a>
        </div>
    </div>
</body>
</html>

