<?php
/**
 * INLAPMS – Email OTP Verification
 */
require_once __DIR__ . '/../../includes/helpers.php';

if (isLoggedIn()) redirect(BASE_URL . ROLE_DASHBOARDS[$_SESSION['role_id']]);

$email  = $_SESSION['pending_verify_email'] ?? get('email');
$errors = [];

if (empty($email)) {
    setFlash('error', 'No pending verification. Please register first.');
    redirect(BASE_URL . '/modules/auth/register.php');
}

$db   = getDB();

// ── Handle OTP submission ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify'])) {
    verifyCsrf();
    $otpCode = trim($_POST['otp_code'] ?? '');

    if (strlen($otpCode) !== 6 || !ctype_digit($otpCode)) {
        $errors[] = 'Please enter a valid 6-digit code.';
    } else {
        $st = $db->prepare(
            'SELECT id, full_name, otp_code, otp_expires_at, is_verified
               FROM users WHERE email = ?'
        );
        $st->execute([$email]);
        $user = $st->fetch();

        if (!$user) {
            $errors[] = 'User not found.';
        } elseif ($user['is_verified']) {
            setFlash('info', 'Your email is already verified. Please log in.');
            redirect(BASE_URL . '/modules/auth/login.php');
        } elseif ($user['otp_code'] !== $otpCode) {
            $errors[] = 'Incorrect OTP code. Please try again.';
            auditLog('otp_failed', "OTP failed for email: $email", 'auth', $user['id']);
        } elseif (strtotime($user['otp_expires_at']) < time()) {
            $errors[] = 'OTP has expired. Please request a new one.';
        } else {
            // Mark verified
            $db->prepare('UPDATE users SET is_verified=1, otp_code=NULL, otp_expires_at=NULL WHERE id=?')
               ->execute([$user['id']]);
            auditLog('email_verified', "Email verified for: $email", 'auth', $user['id']);
            unset($_SESSION['pending_verify_email']);
            setFlash('success', 'Email verified successfully! You can now log in.');
            redirect(BASE_URL . '/modules/auth/login.php');
        }
    }
}

// ── Handle Resend ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend'])) {
    verifyCsrf();
    $st = $db->prepare('SELECT id, full_name, is_verified FROM users WHERE email = ?');
    $st->execute([$email]);
    $user = $st->fetch();

    if ($user && !$user['is_verified']) {
        $otp     = generateOtp();
        $expires = date('Y-m-d H:i:s', time() + OTP_EXPIRY_MINUTES * 60);
        $db->prepare('UPDATE users SET otp_code=?, otp_expires_at=? WHERE id=?')
           ->execute([$otp, $expires, $user['id']]);
        sendOtpEmail($email, $user['full_name'], $otp);
        auditLog('otp_resent', "OTP resent to: $email", 'auth', $user['id']);
        setFlash('success', 'A new OTP has been sent to your email.');
        redirect(BASE_URL . '/modules/auth/verify_otp.php');
    }
}

// Fetch expiry for countdown
$st = $db->prepare('SELECT otp_expires_at FROM users WHERE email = ?');
$st->execute([$email]);
$row     = $st->fetch();
$expSecs = $row ? max(0, strtotime($row['otp_expires_at']) - time()) : 0;

$pageTitle = 'Verify Email';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo"><i class="bi bi-envelope-check-fill"></i></div>
    <h1 class="auth-title">Verify Your Email</h1>
    <p class="auth-subtitle">
      We sent a 6-digit code to<br>
      <strong class="text-dark"><?= htmlspecialchars($email) ?></strong>
    </p>

    <?php if ($errors): ?>
      <div class="alert alert-danger py-2">
        <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>

      <div class="otp-inputs mb-3">
        <?php for ($i = 0; $i < 6; $i++): ?>
          <input type="text" inputmode="numeric" maxlength="1" autocomplete="off">
        <?php endfor; ?>
        <input type="hidden" id="otp_code" name="otp_code">
      </div>

      <div class="text-center text-muted mb-3" style="font-size:.85rem">
        Code expires in:
        <strong id="otpTimer" data-seconds="<?= $expSecs ?>"><?= gmdate('i:s', $expSecs) ?></strong>
      </div>

      <button type="submit" name="verify" class="btn btn-brand w-100">
        <i class="bi bi-check-circle me-1"></i> Verify Email
      </button>
    </form>

    <form method="POST" class="mt-3 text-center">
      <?= csrfField() ?>
      <small class="text-muted">Didn't receive the code?</small>
      <button type="submit" name="resend" class="btn btn-link btn-sm p-0 ms-1">
        Resend OTP
      </button>
    </form>

    <hr>
    <p class="text-center mb-0 text-muted" style="font-size:.88rem">
      <a href="<?= url('modules/auth/login.php') ?>">← Back to Login</a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>