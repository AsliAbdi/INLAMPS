<?php
/**
 * INLAPMS – Login
 */
require_once __DIR__ . '/../../includes/helpers.php';

if (isLoggedIn()) redirect(BASE_URL . ROLE_DASHBOARDS[$_SESSION['role_id']]);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $identifier = strtolower(trim($_POST['identifier'] ?? ''));
    $password   = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $errors[] = 'Please enter your username/email and password.';
    } else {
        $db = getDB();
        $st = $db->prepare(
            'SELECT u.*, r.slug AS role_slug
               FROM users u
               JOIN roles r ON r.id = u.role_id
              WHERE (LOWER(u.email) = ? OR LOWER(u.username) = ?)
              LIMIT 1'
        );
        $st->execute([$identifier, $identifier]);
        $user = $st->fetch();

        if (!$user) {
            $errors[] = 'Invalid credentials.';
        } elseif (!$user['is_active']) {
            $errors[] = 'Your account has been deactivated. Contact the administrator.';
        } elseif (!$user['is_verified']) {
            $_SESSION['pending_verify_email'] = $user['email'];
            setFlash('warning', 'Please verify your email before logging in.');
            redirect(BASE_URL . '/modules/auth/verify_otp.php');
        } elseif ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $mins = ceil((strtotime($user['locked_until']) - time()) / 60);
            $errors[] = "Account locked. Try again in $mins minute(s).";
        } elseif (!verifyPassword($password, $user['password_hash'])) {
            // Increment attempts
            $attempts = $user['login_attempts'] + 1;
            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                $locked = date('Y-m-d H:i:s', time() + LOCKOUT_MINUTES * 60);
                $db->prepare('UPDATE users SET login_attempts=?, locked_until=? WHERE id=?')
                   ->execute([$attempts, $locked, $user['id']]);
                $errors[] = 'Too many failed attempts. Account locked for ' . LOCKOUT_MINUTES . ' minutes.';
            } else {
                $db->prepare('UPDATE users SET login_attempts=? WHERE id=?')
                   ->execute([$attempts, $user['id']]);
                $errors[] = 'Invalid credentials. ' . (MAX_LOGIN_ATTEMPTS - $attempts) . ' attempt(s) remaining.';
            }
            auditLog('login_failed', "Failed login for: $identifier", 'auth', $user['id']);
        } else {
            // ✅ Successful login
            session_regenerate_id(true);
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['role_id']    = $user['role_id'];
            $_SESSION['role_slug']  = $user['role_slug'];
            $_SESSION['full_name']  = $user['full_name'];

            // Reset attempts
            $db->prepare('UPDATE users SET login_attempts=0, locked_until=NULL, last_login=NOW() WHERE id=?')
               ->execute([$user['id']]);

            auditLog('login', "User logged in: {$user['username']}", 'auth', $user['id']);

            redirect(BASE_URL . ROLE_DASHBOARDS[$_SESSION['role_id']]);
        }
    }
}

$pageTitle = 'Sign In';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo"><i class="bi bi-map-fill"></i></div>
    <h1 class="auth-title">Welcome Back</h1>
    <p class="auth-subtitle"><?= APP_TAGLINE ?></p>

    <?php if ($errors): ?>
      <div class="alert alert-danger py-2">
        <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>

      <div class="mb-3">
        <label class="form-label">Username or Email</label>
        <div class="input-group">
          <span class="input-group-text" style="border-right:0;border-radius:8px 0 0 8px">
            <i class="bi bi-person-fill text-muted"></i>
          </span>
          <input type="text" name="identifier" class="form-control"
                 style="border-left:0"
                 value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>"
                 placeholder="username or email@domain.com"
                 autocomplete="username" required>
        </div>
      </div>

      <div class="mb-2">
        <label class="form-label d-flex justify-content-between">
          <span>Password</span>
          <a href="<?= url('modules/auth/forgot_password.php') ?>"
             style="font-size:.82rem">Forgot password?</a>
        </label>
        <div class="input-group">
          <span class="input-group-text" style="border-right:0;border-radius:8px 0 0 8px">
            <i class="bi bi-lock-fill text-muted"></i>
          </span>
          <input type="password" id="password" name="password"
                 class="form-control" style="border-left:0;border-right:0"
                 placeholder="Your password"
                 autocomplete="current-password" required>
          <span class="input-group-text" data-pw-toggle="password"
                style="cursor:pointer;border-radius:0 8px 8px 0">
            <i class="bi bi-eye"></i>
          </span>
        </div>
      </div>

      <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="remember" id="remember">
        <label class="form-check-label" for="remember" style="font-size:.85rem">
          Keep me signed in
        </label>
      </div>

      <button type="submit" class="btn btn-brand w-100">
        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
      </button>
    </form>

    <hr>
    <p class="text-center mb-0 text-muted" style="font-size:.88rem">
      Don't have an account?
      <a href="<?= url('modules/auth/register.php') ?>" class="fw-semibold">Register</a>
    </p>

    <!-- Demo credentials hint (remove in production) -->
    <?php if (APP_ENV === 'development'): ?>
    <div class="alert alert-light mt-3 py-2 border" style="font-size:.78rem">
      <i class="bi bi-info-circle me-1"></i>
      <strong>Dev credentials:</strong><br>
      Email: <code>admin@inlapms.gov.so</code> &nbsp;|&nbsp;
      Password: <code>Admin@1234</code>
    </div>
    <?php endif; ?>
  </div>
</div>


<?php require_once __DIR__ . '/../../includes/footer.php'; ?>