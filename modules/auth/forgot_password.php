<?php
/**
 * INLAPMS – Forgot Password
 */
require_once __DIR__ . '/../../includes/helpers.php';

if (isLoggedIn()) redirect(BASE_URL . ROLE_DASHBOARDS[$_SESSION['role_id']]);

$success = false;
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!validateEmail($email)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $db = getDB();
        $st = $db->prepare('SELECT id, full_name, is_active FROM users WHERE email = ?');
        $st->execute([$email]);
        $user = $st->fetch();

        // Always show success to prevent email enumeration
        if ($user && $user['is_active']) {
            $token   = generateToken(40);
            $expires = date('Y-m-d H:i:s', time() + RESET_TOKEN_EXPIRY * 60);
            $db->prepare('UPDATE users SET reset_token=?, reset_token_expires=? WHERE id=?')
               ->execute([$token, $expires, $user['id']]);
            sendResetEmail($email, $user['full_name'], $token);
            auditLog('password_reset_request', "Reset requested for: $email", 'auth', $user['id']);
        }
        $success = true;
    }
}

$pageTitle = 'Forgot Password';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo"><i class="bi bi-key-fill"></i></div>
    <h1 class="auth-title">Forgot Password</h1>
    <p class="auth-subtitle">Enter your email and we'll send you a reset link.</p>

    <?php if ($success): ?>
      <div class="alert alert-success text-center">
        <i class="bi bi-envelope-check-fill fs-3 d-block mb-2"></i>
        <strong>Reset link sent!</strong><br>
        If that email is registered, you'll receive a reset link within a few minutes.
        Check your spam folder too.
      </div>
      <a href="<?= url('modules/auth/login.php') ?>" class="btn btn-brand w-100 mt-2">
        Back to Login
      </a>
    <?php else: ?>

      <?php if ($errors): ?>
        <div class="alert alert-danger py-2">
          <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?= csrfField() ?>

        <div class="mb-4">
          <label class="form-label">Registered Email Address</label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                 placeholder="you@example.com" required autofocus>
        </div>

        <button type="submit" class="btn btn-brand w-100">
          <i class="bi bi-send me-1"></i> Send Reset Link
        </button>
      </form>

      <hr>
      <p class="text-center mb-0 text-muted" style="font-size:.88rem">
        Remembered your password?
        <a href="<?= url('modules/auth/login.php') ?>" class="fw-semibold">Sign In</a>
      </p>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>