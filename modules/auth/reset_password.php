<?php
/**
 * INLAPMS – Reset Password
 */
require_once __DIR__ . '/../../includes/helpers.php';

if (isLoggedIn()) redirect(BASE_URL . ROLE_DASHBOARDS[$_SESSION['role_id']]);

$token  = get('token');
$errors = [];
$db     = getDB();

// Validate token
$st = $db->prepare(
    'SELECT id, full_name, reset_token_expires FROM users
      WHERE reset_token = ? AND reset_token_expires > NOW() AND is_active = 1'
);
$st->execute([$token]);
$user = $st->fetch();

if (!$token || !$user) {
    setFlash('error', 'This reset link is invalid or has expired. Please request a new one.');
    redirect(BASE_URL . '/modules/auth/forgot_password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $password = $_POST['password']         ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!validatePassword($password)) {
        $errors[] = 'Password must be 8+ chars with uppercase, lowercase, digit, and symbol.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        $db->prepare(
            'UPDATE users SET password_hash=?, reset_token=NULL, reset_token_expires=NULL,
             login_attempts=0, locked_until=NULL WHERE id=?'
        )->execute([hashPassword($password), $user['id']]);

        auditLog('password_reset', 'Password was reset successfully', 'auth', $user['id']);
        setFlash('success', 'Password reset successfully! You can now log in.');
        redirect(BASE_URL . '/modules/auth/login.php');
    }
}

$pageTitle = 'Reset Password';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo"><i class="bi bi-shield-lock-fill"></i></div>
    <h1 class="auth-title">Reset Password</h1>
    <p class="auth-subtitle">
      Creating a new password for<br>
      <strong class="text-dark"><?= htmlspecialchars($user['full_name']) ?></strong>
    </p>

    <?php if ($errors): ?>
      <div class="alert alert-danger py-2">
        <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

      <div class="mb-3">
        <label class="form-label">New Password</label>
        <div class="input-group">
          <input type="password" id="password" name="password"
                 class="form-control" placeholder="Min 8 characters" required>
          <span class="input-group-text" data-pw-toggle="password">
            <i class="bi bi-eye"></i>
          </span>
        </div>
        <div class="mt-1">
          <div class="progress" style="height:5px;border-radius:4px">
            <div id="strengthBar" class="strength-bar" style="width:0"></div>
          </div>
          <small id="strengthLabel" class="text-muted"></small>
        </div>
        <div class="form-text">
          Must include: uppercase, lowercase, number, and special character.
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label">Confirm New Password</label>
        <div class="input-group">
          <input type="password" id="confirm_password" name="confirm_password"
                 class="form-control" placeholder="Re-enter password" required>
          <span class="input-group-text" data-pw-toggle="confirm_password">
            <i class="bi bi-eye"></i>
          </span>
        </div>
        <div class="invalid-feedback">Passwords do not match.</div>
      </div>

      <button type="submit" class="btn btn-brand w-100">
        <i class="bi bi-check-circle me-1"></i> Reset Password
      </button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>