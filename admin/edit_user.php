<?php
/**
 * INLAPMS – Edit User (Super Admin)
 */
require_once __DIR__ . '/../../includes/helpers.php';
requireRole([ROLE_SUPER_ADMIN]);

$db     = getDB();
$uid    = (int)get('id');
$errors = [];

if (!$uid) {
    setFlash('error', 'Invalid user ID.');
    redirect(BASE_URL . '/modules/admin/users.php');
}

$st = $db->prepare('SELECT * FROM users WHERE id=?');
$st->execute([$uid]);
$editUser = $st->fetch();

if (!$editUser) {
    setFlash('error', 'User not found.');
    redirect(BASE_URL . '/modules/admin/users.php');
}

$roles = $db->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $fullName   = post('full_name');
    $phone      = post('phone');
    $nationalId = post('national_id');
    $roleId     = (int)post('role_id');
    $isActive   = isset($_POST['is_active']) ? 1 : 0;
    $isVerified = isset($_POST['is_verified']) ? 1 : 0;

    if (strlen($fullName) < 3) $errors[] = 'Full name must be at least 3 characters.';
    if (!$roleId)               $errors[] = 'Please select a role.';

    // Optional password reset
    $newPw  = $_POST['new_password']     ?? '';
    $confirm= $_POST['confirm_password'] ?? '';
    if ($newPw) {
        if (!validatePassword($newPw))    $errors[] = 'Password: 8+ chars with upper, lower, digit, symbol.';
        elseif ($newPw !== $confirm)      $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        if ($newPw) {
            $db->prepare(
                'UPDATE users SET full_name=?, phone=?, national_id=?, role_id=?,
                 is_active=?, is_verified=?, password_hash=? WHERE id=?'
            )->execute([$fullName, $phone ?: null, $nationalId ?: null, $roleId,
                        $isActive, $isVerified, hashPassword($newPw), $uid]);
        } else {
            $db->prepare(
                'UPDATE users SET full_name=?, phone=?, national_id=?, role_id=?,
                 is_active=?, is_verified=? WHERE id=?'
            )->execute([$fullName, $phone ?: null, $nationalId ?: null, $roleId,
                        $isActive, $isVerified, $uid]);
        }
        auditLog('user_edited', "User ID $uid edited by admin", 'admin');
        setFlash('success', 'User updated successfully.');
        redirect(BASE_URL . '/modules/admin/users.php');
    }
}

$pageTitle = 'Edit User';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="inlapms-wrapper">
  <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

  <div class="inlapms-content">
    <div class="inlapms-topbar">
      <button class="btn btn-sm btn-outline-secondary d-xl-none me-2" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <span class="page-heading">Edit User</span>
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
            <div class="d-flex align-items-center gap-3 mb-4">
              <img src="<?= avatarUrl($editUser['avatar'] ?? null) ?>"
                   class="rounded-circle" width="56" height="56" style="object-fit:cover">
              <div>
                <h6 class="fw-bold mb-0"><?= htmlspecialchars($editUser['full_name']) ?></h6>
                <small class="text-muted">@<?= htmlspecialchars($editUser['username']) ?> · <?= htmlspecialchars($editUser['email']) ?></small>
              </div>
            </div>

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
                         value="<?= htmlspecialchars($editUser['full_name']) ?>" required>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Role *</label>
                  <select name="role_id" class="form-select" required>
                    <?php foreach ($roles as $r): ?>
                      <option value="<?= $r['id'] ?>" <?= $editUser['role_id'] == $r['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($r['name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Phone</label>
                  <input type="tel" name="phone" class="form-control"
                         value="<?= htmlspecialchars($editUser['phone'] ?? '') ?>">
                </div>

                <div class="col-sm-6">
                  <label class="form-label">National ID</label>
                  <input type="text" name="national_id" class="form-control"
                         value="<?= htmlspecialchars($editUser['national_id'] ?? '') ?>">
                </div>

                <div class="col-sm-6">
                  <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" name="is_active"
                           id="isActive" <?= $editUser['is_active'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isActive">Account Active</label>
                  </div>
                </div>

                <div class="col-sm-6">
                  <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" name="is_verified"
                           id="isVerified" <?= $editUser['is_verified'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isVerified">Email Verified</label>
                  </div>
                </div>

                <!-- Optional password reset -->
                <div class="col-12">
                  <hr>
                  <p class="text-muted small mb-2">
                    <i class="bi bi-info-circle me-1"></i>
                    Leave password fields blank to keep existing password.
                  </p>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">New Password</label>
                  <div class="input-group">
                    <input type="password" id="password" name="new_password" class="form-control">
                    <span class="input-group-text" data-pw-toggle="password">
                      <i class="bi bi-eye"></i>
                    </span>
                  </div>
                </div>

                <div class="col-sm-6">
                  <label class="form-label">Confirm New Password</label>
                  <div class="input-group">
                    <input type="password" id="confirm_password" name="confirm_password"
                           class="form-control">
                    <span class="input-group-text" data-pw-toggle="confirm_password">
                      <i class="bi bi-eye"></i>
                    </span>
                  </div>
                  <div class="invalid-feedback">Passwords do not match.</div>
                </div>

                <div class="col-12 d-flex gap-2">
                  <button type="submit" class="btn btn-brand">
                    <i class="bi bi-save me-1"></i> Save Changes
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