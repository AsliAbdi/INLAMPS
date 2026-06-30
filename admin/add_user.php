<?php
/**
 * INLAPMS – Add New User (Super Admin)
 */
require_once __DIR__ . '/../../includes/helpers.php';
requireRole([ROLE_SUPER_ADMIN]);

$errors = [];
$db     = getDB();
$roles  = $db->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $fullName   = post('full_name');
    $username   = post('username');
    $email      = strtolower(trim($_POST['email'] ?? ''));
    $phone      = post('phone');
    $nationalId = post('national_id');
    $roleId     = (int)post('role_id');
    $password   = $_POST['password']         ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';
    $sendEmail  = !empty($_POST['send_credentials']);

    if (strlen($fullName) < 3)          $errors[] = 'Full name must be at least 3 characters.';
    if (!preg_match('/^[a-z0-9_]{4,30}$/i', $username)) $errors[] = 'Username: 4-30 chars, letters/numbers/underscore.';
    if (!validateEmail($email))         $errors[] = 'Invalid email address.';
    if (!$roleId)                       $errors[] = 'Please select a role.';
    if (!validatePassword($password))   $errors[] = 'Password: 8+ chars with upper, lower, digit, symbol.';
    if ($password !== $confirm)         $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $st = $db->prepare('SELECT id FROM users WHERE email=? OR username=?');
        $st->execute([$email, $username]);
        if ($st->fetch()) {
            $errors[] = 'Email or username already exists.';
        } else {
            $st = $db->prepare(
                'INSERT INTO users
                 (role_id, full_name, username, email, phone, national_id,
                  password_hash, is_verified, is_active)
                 VALUES (?,?,?,?,?,?,?,1,1)'
            );
            $st->execute([
                $roleId, $fullName, $username, $email,
                $phone ?: null, $nationalId ?: null,
                hashPassword($password),
            ]);
            $newId = (int)$db->lastInsertId();

            if ($sendEmail) {
                $subject = APP_NAME . ' – Account Created';
                $body    = emailTemplate('Account Created', "
                    <p>Dear <strong>" . htmlspecialchars($fullName) . "</strong>,</p>
                    <p>An account has been created for you on the " . APP_NAME . " system.</p>
                    <table style='width:100%;border-collapse:collapse'>
                      <tr><td style='padding:6px;color:#666'>Login URL:</td>
                          <td><a href='" . BASE_URL . "/modules/auth/login.php'>" . BASE_URL . "/modules/auth/login.php</a></td></tr>
                      <tr><td style='padding:6px;color:#666'>Username:</td><td>$username</td></tr>
                      <tr><td style='padding:6px;color:#666'>Password:</td><td>$password</td></tr>
                    </table>
                    <p style='color:#c0392b;margin-top:16px'>
                      Please change your password after first login.
                    </p>
                ");
                sendMail($email, $subject, $body);
            }

            auditLog('user_created', "Admin created user: $username (role $roleId)", 'admin', $newId);
            setFlash('success', "User \"$fullName\" created successfully.");
            redirect(BASE_URL . '/modules/admin/users.php');
        }
    }
}

$pageTitle = 'Add User';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="inlapms-wrapper">
  <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

  <div class="inlapms-content">
    <div class="inlapms-topbar">
      <button class="btn btn-sm btn-outline-secondary d-xl-none me-2" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <span class="page-heading">Add New User</span>
      <div class="ms-auto">
        <a href="<?= url('modules/admin/users.php') ?>" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-left me-1"></i> Back
        </a>
      </div>
    </div>

    <main class="inlapms-main">
      <div class="row justify-content-center">
        <div class="col-lg-8">
          <div class="stat-card">
            <h6 class="fw-bold mb-4 d-flex align-items-center gap-2">
              <i class="bi bi-person-plus-fill text-primary"></i> New User Details
            </h6>

            <?php if ($errors): ?>
              <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form method="POST" novalidate>
              <?= csrfField() ?>

              <div class="row g-3">
                <div class="col-sm-6">
                  <label class="form-label">Full Name *</label>
                  <input type="text" name="full_name" class="form-control"
                         value="<?= htmlspecialchars(post('full_name')) ?>" required>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Username *</label>
                  <input type="text" name="username" class="form-control"
                         value="<?= htmlspecialchars(post('username')) ?>" required>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Email Address *</label>
                  <input type="email" name="email" class="form-control"
                         value="<?= htmlspecialchars(post('email')) ?>" required>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Role *</label>
                  <select name="role_id" class="form-select" required>
                    <option value="">— Select Role —</option>
                    <?php foreach ($roles as $r): ?>
                      <option value="<?= $r['id'] ?>"
                              <?= post('role_id') == $r['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($r['name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Phone</label>
                  <input type="tel" name="phone" class="form-control"
                         value="<?= htmlspecialchars(post('phone')) ?>">
                </div>

                <div class="col-sm-6">
                  <label class="form-label">National ID</label>
                  <input type="text" name="national_id" class="form-control"
                         value="<?= htmlspecialchars(post('national_id')) ?>">
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Password *</label>
                  <div class="input-group">
                    <input type="password" id="password" name="password"
                           class="form-control" required>
                    <span class="input-group-text" data-pw-toggle="password">
                      <i class="bi bi-eye"></i>
                    </span>
                  </div>
                  <div class="mt-1">
                    <div class="progress" style="height:4px;border-radius:4px">
                      <div id="strengthBar" class="strength-bar" style="width:0"></div>
                    </div>
                    <small id="strengthLabel" class="text-muted"></small>
                  </div>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Confirm Password *</label>
                  <div class="input-group">
                    <input type="password" id="confirm_password" name="confirm_password"
                           class="form-control" required>
                    <span class="input-group-text" data-pw-toggle="confirm_password">
                      <i class="bi bi-eye"></i>
                    </span>
                  </div>
                  <div class="invalid-feedback">Passwords do not match.</div>
                </div>

                <div class="col-12">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox"
                           name="send_credentials" id="sendCred" checked>
                    <label class="form-check-label" for="sendCred">
                      Send login credentials to user's email
                    </label>
                  </div>
                </div>

                <div class="col-12 d-flex gap-2">
                  <button type="submit" class="btn btn-brand">
                    <i class="bi bi-person-check-fill me-1"></i> Create User
                  </button>
                  <a href="<?= url('modules/admin/users.php') ?>"
                     class="btn btn-outline-secondary">Cancel</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>