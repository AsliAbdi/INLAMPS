<?php
/**
 * INLAPMS – Core Helper Functions
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// ─── Session ────────────────────────────────────────────────
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => (APP_ENV === 'production'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    // Chrome-compatible security headers (only send if headers not yet sent)
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

function isLoggedIn(): bool
{
    startSession();
    return isset($_SESSION['user_id'], $_SESSION['role_id']);
}

function requireAuth(): void
{
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/modules/auth/login.php');
    }
}

function requireRole(array $allowedRoles): void
{
    requireAuth();
    if (!in_array($_SESSION['role_id'], $allowedRoles, true)) {
        http_response_code(403);
        die(renderError(403, 'You do not have permission to access this page.'));
    }
}

function currentUser(): ?array
{
    if (!isLoggedIn()) return null;
    static $u = null;
    if ($u === null) {
        $db = getDB();
        $st = $db->prepare(
            'SELECT u.*, r.name AS role_name, r.slug AS role_slug
               FROM users u
               JOIN roles r ON r.id = u.role_id
              WHERE u.id = ? AND u.is_active = 1'
        );
        $st->execute([$_SESSION['user_id']]);
        $u = $st->fetch() ?: null;
    }
    return $u;
}

// ─── CSRF ────────────────────────────────────────────────────
function csrfToken(): string
{
    startSession();
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrfField(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    startSession();
    $token = $_POST[CSRF_TOKEN_NAME] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION[CSRF_TOKEN_NAME] ?? '', $token)) {
        http_response_code(403);
        jsonResponse(['success' => false, 'message' => 'Invalid CSRF token.']);
    }
}

// ─── Redirect ────────────────────────────────────────────────
function redirect(string $url, int $code = 302): never
{
    header("Location: $url", true, $code);
    exit;
}

// ─── Response helpers ────────────────────────────────────────
function jsonResponse(array $data, int $status = 200): never
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function setFlash(string $type, string $message): void
{
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    startSession();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ─── Input sanitization ─────────────────────────────────────
function sanitize(mixed $value): string
{
    return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8');
}

function post(string $key, string $default = ''): string
{
    return sanitize($_POST[$key] ?? $default);
}

function get(string $key, string $default = ''): string
{
    return sanitize($_GET[$key] ?? $default);
}

// ─── Validation helpers ──────────────────────────────────────
function validateEmail(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePassword(string $pw): bool
{
    // Min 8 chars, 1 uppercase, 1 lowercase, 1 digit, 1 special
    return (bool)preg_match(
        '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/',
        $pw
    );
}

// ─── Password ────────────────────────────────────────────────
function hashPassword(string $pw): string
{
    return password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword(string $pw, string $hash): bool
{
    return password_verify($pw, $hash);
}

// ─── OTP ─────────────────────────────────────────────────────
function generateOtp(int $digits = 6): string
{
    return str_pad((string)random_int(0, (int)(10 ** $digits) - 1), $digits, '0', STR_PAD_LEFT);
}

// ─── Token ───────────────────────────────────────────────────
function generateToken(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

// ─── Audit Log ───────────────────────────────────────────────
function auditLog(string $action, string $description = '', string $module = 'auth', ?int $userId = null): void
{
    try {
        $db = getDB();
        $uid = $userId ?? ($_SESSION['user_id'] ?? null);
        $st  = $db->prepare(
            'INSERT INTO audit_logs (user_id, action, module, description, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $uid,
            $action,
            $module,
            $description,
            $_SERVER['REMOTE_ADDR']      ?? null,
            $_SERVER['HTTP_USER_AGENT']  ?? null,
        ]);
    } catch (Throwable) {
        // Non-fatal
    }
}

// ─── Email (simple mail() wrapper; replace with PHPMailer for SMTP) ──
function sendMail(string $to, string $subject, string $htmlBody): bool
{
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=utf-8\r\n";
    $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
    $headers .= "X-Mailer: INLAPMS/1.0\r\n";
    return @mail($to, $subject, $htmlBody, $headers);
}

function sendOtpEmail(string $to, string $name, string $otp): bool
{
    $subject = APP_NAME . ' – Email Verification OTP';
    $body    = emailTemplate('Email Verification', "
        <p>Dear <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>Your one-time verification code is:</p>
        <div style='font-size:2rem;font-weight:bold;letter-spacing:8px;color:#1a73e8;
                    text-align:center;padding:20px;background:#f0f4ff;border-radius:8px;
                    margin:20px 0'>$otp</div>
        <p>This code expires in <strong>" . OTP_EXPIRY_MINUTES . " minutes</strong>.</p>
        <p>If you did not request this, please ignore this email.</p>
    ");
    return sendMail($to, $subject, $body);
}

function sendResetEmail(string $to, string $name, string $token): bool
{
    $link    = BASE_URL . '/modules/auth/reset_password.php?token=' . urlencode($token);
    $subject = APP_NAME . ' – Password Reset';
    $body    = emailTemplate('Password Reset', "
        <p>Dear <strong>" . htmlspecialchars($name) . "</strong>,</p>
        <p>Click the button below to reset your password. This link expires in
           <strong>" . RESET_TOKEN_EXPIRY . " minutes</strong>.</p>
        <div style='text-align:center;margin:30px 0'>
          <a href='$link'
             style='background:#1a73e8;color:#fff;padding:14px 32px;border-radius:6px;
                    text-decoration:none;font-weight:bold;font-size:1rem'>
            Reset Password
          </a>
        </div>
        <p style='word-break:break-all;color:#666;font-size:.85rem'>Or copy this link: $link</p>
        <p>If you did not request a password reset, you can safely ignore this email.</p>
    ");
    return sendMail($to, $subject, $body);
}

function emailTemplate(string $title, string $content): string
{
    return "<!DOCTYPE html><html><head><meta charset='utf-8'>
<style>body{font-family:Arial,sans-serif;background:#f5f5f5;margin:0;padding:0}
.wrap{max-width:560px;margin:40px auto;background:#fff;border-radius:10px;overflow:hidden;
      box-shadow:0 2px 8px rgba(0,0,0,.1)}
.header{background:#1a3a5c;color:#fff;padding:24px;text-align:center}
.header h1{margin:0;font-size:1.4rem}
.body{padding:32px}.footer{background:#f9f9f9;padding:16px;text-align:center;
color:#888;font-size:.8rem;border-top:1px solid #eee}</style></head>
<body><div class='wrap'>
  <div class='header'><h1>" . APP_NAME . "</h1><p style='margin:4px 0 0;opacity:.8'>" . APP_TAGLINE . "</p></div>
  <div class='body'>$content</div>
  <div class='footer'>&copy; " . date('Y') . " " . APP_ORG . " &bull; This is an automated message.</div>
</div></body></html>";
}

// ─── Error page ──────────────────────────────────────────────
function renderError(int $code, string $msg): string
{
    http_response_code($code);
    ob_start();
    ?>
    <!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
    <title><?= $code ?> – <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh">
    <div class="text-center p-5">
      <h1 class="display-1 fw-bold text-danger"><?= $code ?></h1>
      <p class="lead"><?= htmlspecialchars($msg) ?></p>
      <a href="<?= BASE_URL ?>" class="btn btn-primary">Return Home</a>
    </div></body></html>
    <?php
    return ob_get_clean();
}

// ─── Asset URL helper ────────────────────────────────────────
function asset(string $path): string
{
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

function url(string $path): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// ─── Avatar URL ──────────────────────────────────────────────
function avatarUrl(?string $filename): string
{
    if ($filename && file_exists(UPLOAD_PATH . $filename)) {
        return BASE_URL . '/uploads/avatars/' . rawurlencode($filename);
    }
    return asset('images/default_avatar.png');
}

startSession();