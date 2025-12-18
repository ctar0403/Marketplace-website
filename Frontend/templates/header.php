<?php
/**
 * Header Template
 * Main navigation header
 */

// Get current user if logged in
$auth = new Auth();
$currentUser = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($pageDescription ?? 'Find great deals on local classifieds') ?>">
    <meta name="theme-color" content="#0D0D0D">
    <meta name="csrf-token" content="<?= Helpers::generateCSRFToken() ?>">
    <title><?= htmlspecialchars($pageTitle ?? SITE_NAME) ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= BASE_PATH ?>/Frontend/assets/favicon.svg">
    <link rel="apple-touch-icon" href="<?= BASE_PATH ?>/Frontend/assets/favicon.svg">
    
    <!-- Preconnect for Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?= BASE_PATH ?>/Frontend/css/main.css">
    <?php if (isset($extraStyles)): ?>
        <?php foreach ($extraStyles as $style): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($style) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="<?= htmlspecialchars($bodyClass ?? '') ?>">
    
    <header class="header">
        <div class="header-inner">
            <!-- Logo -->
            <a href="<?= BASE_PATH ?>/browse.php" class="header-logo">
                <svg width="36" height="36" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="50" cy="50" r="45" fill="var(--color-accent)"/>
                    <path d="M30 45 L50 30 L70 45 L70 70 L30 70 Z" fill="var(--bg-primary)"/>
                    <rect x="42" y="52" width="16" height="18" fill="var(--color-accent)"/>
                </svg>
                <span class="header-logo-text"><?= SITE_NAME ?></span>
            </a>
            
            <!-- Mobile Menu Toggle -->
            <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
            
            <!-- Navigation -->
            <nav class="header-nav" id="headerNav">
                <a href="<?= BASE_PATH ?>/browse.php" class="header-nav-link">Browse</a>
                <a href="<?= BASE_PATH ?>/categories.php" class="header-nav-link">Categories</a>
                <?php if ($currentUser): ?>
                    <a href="<?= BASE_PATH ?>/messages.php" class="header-nav-link">Messages</a>
                    <a href="<?= BASE_PATH ?>/my-listings.php" class="header-nav-link">My Listings</a>
                <?php endif; ?>
            </nav>
            
            <!-- Actions -->
            <div class="header-actions">
                <?php if ($currentUser): ?>
                    <a href="<?= BASE_PATH ?>/post-listing.php" class="btn btn-primary btn-sm">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Post Ad
                    </a>
                    
                    <div class="dropdown">
                        <button class="btn btn-ghost btn-icon" id="userDropdown">
                            <div class="avatar avatar-sm">
                                <?php if ($currentUser['profile_picture']): ?>
                                    <img src="<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="">
                                <?php else: ?>
                                    <?= strtoupper(substr($currentUser['full_name'] ?? $currentUser['email'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                        </button>
                        <div class="dropdown-menu">
                            <a href="<?= BASE_PATH ?>/profile.php" class="dropdown-item">My Profile</a>
                            <a href="<?= BASE_PATH ?>/my-listings.php" class="dropdown-item">My Listings</a>
                            <a href="<?= BASE_PATH ?>/messages.php" class="dropdown-item">Messages</a>
                            <a href="<?= BASE_PATH ?>/saved.php" class="dropdown-item">Saved Items</a>
                            <div class="dropdown-divider"></div>
                            <a href="<?= BASE_PATH ?>/settings.php" class="dropdown-item">Settings</a>
                            <a href="<?= BASE_PATH ?>/logout.php" class="dropdown-item">Sign Out</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_PATH ?>/login.php" class="btn btn-ghost btn-sm">Sign In</a>
                    <a href="<?= BASE_PATH ?>/register.php" class="btn btn-primary btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    
    <!-- Flash Messages -->
    <?php if (Helpers::hasFlash()): ?>
        <?php $flash = Helpers::getFlash(); ?>
        <div class="container">
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" style="margin-top: var(--space-4);">
                <?= htmlspecialchars($flash['message']) ?>
                <button class="alert-close" onclick="this.parentElement.remove();">&times;</button>
            </div>
        </div>
    <?php endif; ?>
    
    <main class="main-content">

