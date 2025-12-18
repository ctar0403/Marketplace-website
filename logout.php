<?php
/**
 * Logout Handler
 * Destroys user session and redirects to home
 */

require_once __DIR__ . '/Backend/config/config.php';

$auth = new Auth();
$auth->logout();

Helpers::setFlash('success', 'You have been signed out.');
Helpers::redirect('/');

