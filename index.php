<?php
/**
 * INLAPMS – Entry Point
 * Redirects to login or dashboard depending on session state.
 */
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    $roleId = (int)$_SESSION['role_id'];
    $dest   = ROLE_DASHBOARDS[$roleId] ?? '/modules/auth/login.php';
    redirect(BASE_URL . $dest);
} else {
    redirect(BASE_URL . '/modules/auth/login.php');
}
