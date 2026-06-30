<?php
/**
 * INLAPMS – Application Configuration
 */

// Base URL – XAMPP port 8080
define('BASE_URL', 'http://localhost:8080/INLAPMS');

define('APP_NAME',   'INLAPMS');
define('APP_TAGLINE','Integrated National Land Administration & Property Management System');
define('APP_ORG',    'Somaliland Innovation Zone');
define('APP_ENV',    getenv('APP_ENV') ?: 'development');

// Session
define('SESSION_NAME',     'INLAPMS_SESSION');
define('SESSION_LIFETIME', 7200);

// Security
define('CSRF_TOKEN_NAME',  '_csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_MINUTES',    15);
define('OTP_EXPIRY_MINUTES', 15);
define('RESET_TOKEN_EXPIRY', 60);

// File Upload
define('UPLOAD_PATH', __DIR__ . '/../uploads/avatars/');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);
define('ALLOWED_MIME',   ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Email
define('MAIL_FROM',      getenv('MAIL_FROM')      ?: 'noreply@inlapms.gov.so');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'INLAPMS System');
define('MAIL_SMTP_HOST', getenv('MAIL_SMTP_HOST') ?: 'localhost');
define('MAIL_SMTP_PORT', getenv('MAIL_SMTP_PORT') ?: 25);

// Roles
define('ROLE_SUPER_ADMIN',        1);
define('ROLE_MUNICIPALITY_ADMIN', 2);
define('ROLE_PUBLIC_WORKS_ADMIN', 3);
define('ROLE_COURT_ADMIN',        4);
define('ROLE_CITIZEN',            5);

define('ROLE_DASHBOARDS', [
    ROLE_SUPER_ADMIN        => '/admin/dashboard.php',
    ROLE_MUNICIPALITY_ADMIN => '/admin/dashboard.php',
    ROLE_PUBLIC_WORKS_ADMIN => '/admin/dashboard.php',
    ROLE_COURT_ADMIN        => '/admin/dashboard.php',
    ROLE_CITIZEN            => '/modules/citizen/citizen_dashboard.php',
]);
