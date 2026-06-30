<?php
/**
 * INLAPMS – Logout
 */
require_once __DIR__ . '/../../includes/helpers.php';

if (isLoggedIn()) {
    auditLog('logout', 'User logged out', 'auth');
}

session_unset();
session_destroy();

// Clear session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_start();
setFlash('success', 'You have been signed out successfully.');
redirect(BASE_URL . '/modules/auth/login.php');