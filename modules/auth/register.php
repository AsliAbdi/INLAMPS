<?php
/**
 * INLAPMS – User Registration
 */
require_once __DIR__ . '/../../includes/helpers.php';

if (isLoggedIn()) redirect(BASE_URL . ROLE_DASHBOARDS[$_SESSION['role_id']]);

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $fullName  = post('full_name');
    $username  = post('username');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $phone     = post('phone');
    $nationalId= post('national_id');
    $password  = $_POST['password']         ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    // Validation
    if (strlen($fullName) < 3)          $errors[] = 'Full name must be at least 3 characters.';
    if (!preg_match('/^[a-z0-9_]{4,30}$/i', $username)) $errors[] = 'Username: 4-30 chars, letters/numbers/underscore only.';
    if (!validateEmail($email))         $errors[] = 'Invalid email address.';
    if (!validatePassword($password))   $errors[] = 'Password must be 8+ chars with upper, lower, digit, and symbol.';
    if ($password !== $confirm)         $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $db = getDB();

        // Check uniqueness
        $st = $db->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
        $st->execute([$email, $username]);
        if ($st->fetch()) {
            $errors[] = 'Email or username already registered.';
        } else {
            $otp     = generateOtp();
            $expires = date('Y-m-d H:i:s', time() + OTP_EXPIRY_MINUTES * 60);

            $st = $db->prepare(
                'INSERT INTO users
                 (role_id, full_name, username, email, phone, national_id,
                  password_hash, otp_code, otp_expires_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                ROLE_CITIZEN,
                $fullName, $username, $email,
                $phone ?: null,
                $nationalId ?: null,
                hashPassword($password),
                $otp, $expires,
            ]);
            $newId = (int)$db->lastInsertId();

            sendOtpEmail($email, $fullName, $otp);
            auditLog('register', "New citizen registered: $username", 'auth', $newId);

            // Store email in session for OTP page
            $_SESSION['pending_verify_email'] = $email;
            setFlash('info', 'Registration successful! Please check your email for the OTP.');
            redirect(BASE_URL . '/modules/auth/verify_otp.php');
        }
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="auth-page">
  <div class="auth-card" style="max-width:520px">
    <div class="auth-logo"><i class="bi bi-person-plus-fill"></i></div>
    <h1 class="auth-title">Create Account</h1>
    <p class="auth-subtitle"><?= APP_TAGLINE ?></p>

    <?php if ($errors): ?>
      <div class="alert alert-danger py-2">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrfField() ?>

      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" class="form-control"
                 value="<?= htmlspecialchars(post('full_name')) ?>"
                 placeholder="e.g. Ahmed Hassan Warsame" required>
        </div>

        <div class="col-sm-6">
          <label class="form-label">Username *</label>
          <input type="text" name="username" class="form-control"
                 value="<?= htmlspecialchars(post('username')) ?>"
                 placeholder="unique_username" required>
        </div>

        <div class="col-sm-6">
          <label class="form-label">Email Address *</label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars(post('email')) ?>"
                 placeholder="you@example.com" required>
        </div>

        <div class="col-sm-6">
          <label class="form-label">Phone Number</label>
          <input type="tel" name="phone" class="form-control"
                 value="<?= htmlspecialchars(post('phone')) ?>"
                 placeholder="+252-63-XXXXXXX">
        </div>

        <div class="col-sm-6">
          <label class="form-label">National ID</label>
          <input type="text" name="national_id" class="form-control"
                 value="<?= htmlspecialchars(post('national_id')) ?>"
                 placeholder="Optional">
        </div>

        <div class="col-sm-6">
          <label class="form-label">Password *</label>
          <div class="input-group">
            <input type="password" id="password" name="password"
                   class="form-control" placeholder="Min 8 chars" required>
            <span class="input-group-text" data-pw-toggle="password">
              <i class="bi bi-eye"></i>
            </span>
          </div>
          <div class="mt-1 px-1">
            <div class="progress" style="height:5px;border-radius:4px">
              <div id="strengthBar" class="strength-bar" style="width:0"></div>
            </div>
            <small id="strengthLabel" class="text-muted"></small>
          </div>
        </div>

        <div class="col-sm-6">
          <label class="form-label">Confirm Password *</label>
          <div class="input-group">
            <input type="password" id="confirm_password" name="confirm_password"
                   class="form-control" placeholder="Re-enter password" required>
            <span class="input-group-text" data-pw-toggle="confirm_password">
              <i class="bi bi-eye"></i>
            </span>
          </div>
          <div class="invalid-feedback">Passwords do not match.</div>
        </div>

        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="agreeTerms" required>
            <label class="form-check-label" for="agreeTerms">
              I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
            </label>
          </div>
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-brand w-100">
            <i class="bi bi-person-check-fill me-1"></i> Create Account
          </button>
        </div>
      </div>
    </form>

    <hr>
    <p class="text-center mb-0 text-muted" style="font-size:.88rem">
      Already have an account?
      <a href="<?= url('modules/auth/login.php') ?>" class="fw-semibold">Sign In</a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>