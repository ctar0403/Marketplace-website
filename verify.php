<?php
/**
 * Email Verification Handler
 * Verifies user email with token
 */

require_once __DIR__ . '/Backend/config/config.php';

$auth = new Auth();

// Get token from URL
$token = isset($_GET['token']) ? Helpers::sanitize($_GET['token']) : '';

if (empty($token)) {
    Helpers::setFlash('error', 'Invalid verification link.');
    Helpers::redirect('/login.php');
}

// Attempt to verify email
$result = $auth->verifyEmail($token);

if ($result['success']) {
    Helpers::setFlash('success', $result['message']);
} else {
    Helpers::setFlash('error', $result['message']);
}

Helpers::redirect('/login.php');

