<?php
/**
 * INLAPMS – User Management (Super Admin)
 */
require_once __DIR__ . '/../../includes/helpers.php';
requireRole([ROLE_SUPER_ADMIN]);

$db = getDB();

// ── Toggle active status ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    verifyCsrf();
    $uid     = (int)$_POST['user_id'];
    $current = (int)$db->query("SELECT is_active FROM users WHERE id=$uid")->fetchColumn();
    if ($uid !== (int)$_SESSION['user_id']) { // Cannot deactivate self
        $db->prepare('UPDATE users SET is_active=? WHERE id=?')->execute([!$current, $uid]);
        $action = $current ? 'user_deactivated' : 'user_activated';
        auditLog($action, "User ID $uid status toggled", 'admin');
        setFlash('success', 'User status updated.');
    }
    redirect(BASE_URL . '/modules/admin/users.php');
}

// ── Delete user ──────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    if ($uid && $uid !== (int)$_SESSION['user_id']) {
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
        auditLog('user_deleted', "User ID $uid deleted", 'admin');
        setFlash('success', 'User deleted.');
    }
    redirect(BASE_URL . '/modules/admin/users.php');
}

// ── Search & Filter ──────────────────────────────────────────
$search   = get('q');
$roleFilter = (int)get('role');
$page     = max(1, (int)get('page', '1'));
$perPage  = 15;
$offset   = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = '(u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)';
    $like     = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($roleFilter) {
    $where[]  = 'u.role_id = ?';
    $params[] = $roleFilter;
}

$whereSQL = implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM users u WHERE $whereSQL");
$total->execute($params);
$totalCount = (int)$total->fetchColumn();
$totalPages = (int)ceil($totalCount / $perPage);

$stmt = $db->prepare(
    "SELECT u.id, u.full_name, u.username, u.email, u.phone,
            u.is_active, u.is_verified, u.last_login, u.created_at,
            r.name AS role_name, r.id AS role_id
       FROM users u
       JOIN roles r ON r.id = u.role_id
      WHERE $whereSQL
      ORDER BY u.created_at DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$roles = $db->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();

$pageTitle = 'User Management';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="inlapms-wrapper">
  <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

  <div class="inlapms-content">
    <div class="inlapms-topbar">
      <button class="btn btn-sm btn-outline-secondary d-xl-none me-2" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <span class="page-heading">User Management</span>
      <div class="ms-auto">
        <a href="<?= url('modules/admin/add_user.php') ?>" class="btn btn-brand btn-sm">
          <i class="bi bi-person-plus me-1"></i> Add User
        </a>
      </div>
    </div>

    <main class="inlapms-main">

      <!-- Search / Filter -->
      <div class="stat-card mb-4">
        <form method="GET" class="row g-2 align-items-end">
          <div class="col-sm-5">
            <label class="form-label mb-1 small">Search</label>
            <input type="text" name="q" class="form-control form-control-sm"
                   value="<?= htmlspecialchars($search) ?>"
                   placeholder="Name, email, or username…">
          </div>
          <div class="col-sm-3">
            <label class="form-label mb-1 small">Role</label>
            <select name="role" class="form-select form-select-sm">
              <option value="">All Roles</option>
              <?php foreach ($roles as $r): ?>
                <option value="<?= $r['id'] ?>" <?= $roleFilter == $r['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($r['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-brand btn-sm">
              <i class="bi bi-search me-1"></i> Filter
            </button>
            <a href="<?= url('modules/admin/users.php') ?>"
               class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
          </div>
          <div class="col-auto ms-auto">
            <span class="text-muted small">
              <?= number_format($totalCount) ?> user<?= $totalCount !== 1 ? 's' : '' ?> found
            </span>
          </div>
        </form>
      </div>

      <!-- Table -->
      <div class="stat-card">
        <div class="table-responsive">
          <table class="table table-inlapms mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>User</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Verified</th>
                <th>Last Login</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($users)): ?>
              <tr>
                <td colspan="9" class="text-center text-muted py-5">
                  No users found.
                </td>
              </tr>
              <?php endif; ?>
              <?php foreach ($users as $i => $u): ?>
              <tr>
                <td class="text-muted small"><?= $offset + $i + 1 ?></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <img src="<?= avatarUrl($u['avatar'] ?? null) ?>"
                         class="rounded-circle" width="32" height="32"
                         style="object-fit:cover">
                    <div>
                      <div class="fw-semibold small"><?= htmlspecialchars($u['full_name']) ?></div>
                      <div class="text-muted" style="font-size:.72rem">@<?= htmlspecialchars($u['username']) ?></div>
                    </div>
                  </div>
                </td>
                <td class="small"><?= htmlspecialchars($u['email']) ?></td>
                <td>
                  <?php
                    $roleColors = [1=>'#dc3545',2=>'#0d6efd',3=>'#198754',4=>'#6f42c1',5=>'#6c757d'];
                    $rc = $roleColors[$u['role_id']] ?? '#6c757d';
                  ?>
                  <span class="badge role-badge" style="background:<?= $rc ?>">
                    <?= htmlspecialchars($u['role_name']) ?>
                  </span>
                </td>
                <td>
                  <?php if ($u['is_active']): ?>
                    <span class="badge bg-success">Active</span>
                  <?php else: ?>
                    <span class="badge bg-danger">Inactive</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($u['is_verified']): ?>
                    <i class="bi bi-check-circle-fill text-success"></i>
                  <?php else: ?>
                    <i class="bi bi-x-circle-fill text-danger"></i>
                  <?php endif; ?>
                </td>
                <td class="small text-muted">
                  <?= $u['last_login'] ? date('d M Y', strtotime($u['last_login'])) : '—' ?>
                </td>
                <td class="small text-muted">
                  <?= date('d M Y', strtotime($u['created_at'])) ?>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="<?= url('modules/admin/edit_user.php?id=' . $u['id']) ?>"
                       class="btn btn-sm btn-outline-primary" title="Edit">
                      <i class="bi bi-pencil-fill"></i>
                    </a>
                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                    <form method="POST" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button type="submit" name="toggle_status"
                              class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                              title="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>">
                        <i class="bi bi-<?= $u['is_active'] ? 'pause-circle' : 'play-circle' ?>-fill"></i>
                      </button>
                    </form>
                    <button class="btn btn-sm btn-outline-danger"
                            onclick="confirmDelete('<?= url('modules/admin/users.php?delete=' . $u['id']) ?>',
                                     '<?= htmlspecialchars(addslashes($u['full_name'])) ?>')"
                            title="Delete">
                      <i class="bi bi-trash3-fill"></i>
                    </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
          <ul class="pagination pagination-sm justify-content-center mb-0">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link"
                 href="?q=<?= urlencode($search) ?>&role=<?= $roleFilter ?>&page=<?= $p ?>">
                <?= $p ?>
              </a>
            </li>
            <?php endfor; ?>
          </ul>
        </nav>
        <?php endif; ?>
      </div>

    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>