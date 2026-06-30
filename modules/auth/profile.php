<?php
/**
 * INLAPMS – My Profile
 */
require_once __DIR__ . '/../../includes/helpers.php';
requireAuth();

$user   = currentUser();
$errors = [];
$db     = getDB();

// ── Avatar Upload ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_avatar'])) {
    verifyCsrf();
    if (!empty($_FILES['avatar']['name'])) {
        $file = $_FILES['avatar'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload error. Please try again.';
        } elseif ($file['size'] > MAX_UPLOAD_SIZE) {
            $errors[] = 'Image must be smaller than 2MB.';
        } elseif (!in_array(mime_content_type($file['tmp_name']), ALLOWED_MIME)) {
            $errors[] = 'Only JPEG, PNG, GIF, or WEBP images are allowed.';
        } else {
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user['id'] . '_' . time() . '.' . $ext;
            if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
            if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
                // Delete old avatar
                if ($user['avatar'] && file_exists(UPLOAD_PATH . $user['avatar'])) {
                    @unlink(UPLOAD_PATH . $user['avatar']);
                }
                $db->prepare('UPDATE users SET avatar=? WHERE id=?')->execute([$filename, $user['id']]);
                auditLog('avatar_updated', 'Profile avatar updated', 'auth');
                setFlash('success', 'Profile picture updated successfully.');
                redirect(BASE_URL . '/modules/auth/profile.php');
            } else {
                $errors[] = 'Could not save the uploaded file.';
            }
        }
    }
}

// ── Update Profile ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    verifyCsrf();
    $fullName  = post('full_name');
    $phone     = post('phone');
    $nationalId= post('national_id');

    if (strlen($fullName) < 3) $errors[] = 'Full name must be at least 3 characters.';

    if (empty($errors)) {
        $db->prepare(
            'UPDATE users SET full_name=?, phone=?, national_id=? WHERE id=?'
        )->execute([$fullName, $phone ?: null, $nationalId ?: null, $user['id']]);
        auditLog('profile_updated', 'Profile details updated', 'auth');
        setFlash('success', 'Profile updated successfully.');
        redirect(BASE_URL . '/modules/auth/profile.php');
    }
}

// ── Change Password ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    verifyCsrf();
    $current  = $_POST['current_password'] ?? '';
    $newPw    = $_POST['new_password']     ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!verifyPassword($current, $user['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    } elseif (!validatePassword($newPw)) {
        $errors[] = 'New password must be 8+ chars with uppercase, lowercase, digit, and symbol.';
    } elseif ($newPw !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } else {
        $db->prepare('UPDATE users SET password_hash=? WHERE id=?')
           ->execute([hashPassword($newPw), $user['id']]);
        auditLog('password_changed', 'Password changed from profile', 'auth');
        setFlash('success', 'Password changed successfully.');
        redirect(BASE_URL . '/modules/auth/profile.php');
    }
}

// Refresh user data
$user = currentUser();

$pageTitle = 'My Profile';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="inlapms-wrapper">
  <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

  <div class="inlapms-content">
    <!-- Topbar -->
    <div class="inlapms-topbar">
      <button class="btn btn-sm btn-outline-secondary d-xl-none me-2" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <span class="page-heading">My Profile</span>
      <div class="ms-auto d-flex align-items-center gap-3">
        <span class="text-muted small"><?= date('D, d M Y') ?></span>
      </div>
    </div>

    <main class="inlapms-main">
      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="row g-4">

        <!-- Profile Card -->
        <div class="col-lg-4">
          <div class="stat-card text-center">
            <div class="position-relative d-inline-block mb-3">
              <img id="avatarPreview"
                   src="<?= avatarUrl($user['avatar']) ?>"
                   class="rounded-circle shadow"
                   width="110" height="110"
                   style="object-fit:cover;border:4px solid var(--brand-light)"
                   alt="Avatar">
              <label class="position-absolute bottom-0 end-0 btn btn-sm btn-brand rounded-circle p-1"
                     for="avatarFileInput" style="width:32px;height:32px;cursor:pointer">
                <i class="bi bi-camera-fill" style="font-size:.75rem"></i>
              </label>
            </div>

            <form method="POST" enctype="multipart/form-data" class="d-none" id="avatarForm">
              <?= csrfField() ?>
              <input type="file" id="avatarFileInput" name="avatar"
                     accept="image/*" onchange="previewAvatar(this);document.getElementById('avatarForm').submit()">
              <button type="submit" name="update_avatar">Upload</button>
            </form>

            <h5 class="mb-1"><?= htmlspecialchars($user['full_name']) ?></h5>
            <p class="text-muted small mb-2">@<?= htmlspecialchars($user['username']) ?></p>
            <span class="badge"
                  style="background:var(--brand-primary);font-size:.75rem">
              <?= htmlspecialchars($user['role_name']) ?>
            </span>

            <hr>
            <div class="text-start small">
              <div class="d-flex justify-content-between py-1 border-bottom">
                <span class="text-muted">Email</span>
                <span><?= htmlspecialchars($user['email']) ?></span>
              </div>
              <div class="d-flex justify-content-between py-1 border-bottom">
                <span class="text-muted">Phone</span>
                <span><?= htmlspecialchars($user['phone'] ?? '—') ?></span>
              </div>
              <div class="d-flex justify-content-between py-1 border-bottom">
                <span class="text-muted">National ID</span>
                <span><?= htmlspecialchars($user['national_id'] ?? '—') ?></span>
              </div>
              <div class="d-flex justify-content-between py-1 border-bottom">
                <span class="text-muted">Verified</span>
                <span>
                  <?php if ($user['is_verified']): ?>
                    <span class="badge bg-success">Yes</span>
                  <?php else: ?>
                    <span class="badge bg-danger">No</span>
                  <?php endif; ?>
                </span>
              </div>
              <div class="d-flex justify-content-between py-1">
                <span class="text-muted">Last Login</span>
                <span><?= $user['last_login'] ? date('d M Y H:i', strtotime($user['last_login'])) : '—' ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Edit Forms -->
        <div class="col-lg-8">

          <!-- Update Profile -->
          <div class="stat-card mb-4">
            <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
              <i class="bi bi-person-fill text-primary"></i> Personal Information
            </h6>
            <form method="POST" novalidate>
              <?= csrfField() ?>
              <div class="row g-3">
                <div class="col-sm-6">
                  <label class="form-label">Full Name</label>
                  <input type="text" name="full_name" class="form-control"
                         value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>
                <div class="col-sm-6">
                  <label class="form-label">Email <small class="text-muted">(read-only)</small></label>
                  <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                </div>
                <div class="col-sm-6">
                  <label class="form-label">Phone</label>
                  <input type="tel" name="phone" class="form-control"
                         value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>
                <div class="col-sm-6">
                  <label class="form-label">National ID</label>
                  <input type="text" name="national_id" class="form-control"
                         value="<?= htmlspecialchars($user['national_id'] ?? '') ?>">
                </div>
                <div class="col-12">
                  <button type="submit" name="update_profile" class="btn btn-brand">
                    <i class="bi bi-save me-1"></i> Save Changes
                  </button>
                </div>
              </div>
            </form>
          </div>

          <!-- Change Password -->
          <div class="stat-card">
            <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
              <i class="bi bi-lock-fill text-warning"></i> Change Password
            </h6>
            <form method="POST" novalidate>
              <?= csrfField() ?>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Current Password</label>
                  <div class="input-group">
                    <input type="password" id="current_pw" name="current_password"
                           class="form-control" required>
                    <span class="input-group-text" data-pw-toggle="current_pw">
                      <i class="bi bi-eye"></i>
                    </span>
                  </div>
                </div>
                <div class="col-sm-6">
                  <label class="form-label">New Password</label>
                  <div class="input-group">
                    <input type="password" id="password" name="new_password"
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
                  <label class="form-label">Confirm New Password</label>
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
                  <button type="submit" name="change_password" class="btn btn-warning">
                    <i class="bi bi-shield-lock me-1"></i> Update Password
                  </button>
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