<?php
/**
 * Landing Page
 * Marketplace - Kijiji-style Classifieds Platform
 * 
 * Displays a minimal landing page with logo only.
 * Clicking anywhere navigates to the main browse page.
 */

require_once __DIR__ . '/Backend/config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Marketplace - Your local classifieds for buying and selling">
    <meta name="theme-color" content="#E07850">
    <title>Marketplace - Local Classifieds</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= BASE_PATH ?>/Frontend/assets/favicon.svg">
    <link rel="apple-touch-icon" href="<?= BASE_PATH ?>/Frontend/assets/favicon.svg">
    
    <!-- Preconnect for Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?= BASE_PATH ?>/Frontend/css/main.css">
    
    <style>
        /* Landing page specific overrides */
        html, body {
            height: 100%;
            overflow: hidden;
        }
    </style>
</head>
<body>
    <a href="<?= BASE_PATH ?>/browse.php" class="landing-page" aria-label="Enter Marketplace">
        <div class="landing-container">
            <!-- Logo -->
            <div class="landing-logo">
                <svg width="160" height="160" viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- Outer Circle - Dark background -->
                    <circle cx="80" cy="80" r="75" fill="#0D0D0D"/>
                    
                    <!-- House Base -->
                    <path d="M40 72 L80 40 L120 72 L120 120 L40 120 Z" fill="#F0F0F0"/>
                    
                    <!-- Door -->
                    <rect x="68" y="88" width="24" height="32" rx="2" fill="#0D0D0D"/>
                    
                    <!-- Door Handle -->
                    <circle cx="86" cy="104" r="3" fill="#E07850"/>
                    
                    <!-- Window Left -->
                    <rect x="50" y="80" width="12" height="12" rx="1" fill="#0D0D0D"/>
                    
                    <!-- Window Right -->
                    <rect x="98" y="80" width="12" height="12" rx="1" fill="#0D0D0D"/>
                    
                    <!-- Chimney -->
                    <rect x="98" y="52" width="12" height="20" fill="#F0F0F0"/>
                </svg>
            </div>
            
            <!-- Site Name -->
            <h1 class="landing-title">Marketplace</h1>
            
            <!-- Tagline -->
            <p class="landing-subtitle">Your local classifieds</p>
        </div>
        
        <!-- Enter Hint -->
        <div class="landing-hint">
            <span class="landing-hint-text">Click anywhere to enter</span>
            <span class="landing-hint-arrow">→</span>
        </div>
    </a>
</body>
</html>

