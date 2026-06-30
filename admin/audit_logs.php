<?php
/**
 * INLAPMS – Audit Logs (Super Admin)
 */
require_once __DIR__ . '/../../includes/helpers.php';
requireRole([ROLE_SUPER_ADMIN]);

$db     = getDB();
$page   = max(1, (int)get('page', '1'));
$perPage= 20;
$offset = ($page - 1) * $perPage;
$search = get('q');
$module = get('module');

$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = '(l.action LIKE ? OR l.description LIKE ? OR u.username LIKE ?)';
    $like     = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($module) {
    $where[]  = 'l.module = ?';
    $params[] = $module;
}

$whereSQL = implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM audit_logs l LEFT JOIN users u ON u.id=l.user_id WHERE $whereSQL");
$total->execute($params);
$totalCount = (int)$total->fetchColumn();
$totalPages = (int)ceil($totalCount / $perPage);

$stmt = $db->prepare(
    "SELECT l.*, u.username, u.full_name FROM audit_logs l
      LEFT JOIN users u ON u.id = l.user_id
     WHERE $whereSQL
     ORDER BY l.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$modules = $db->query('SELECT DISTINCT module FROM audit_logs ORDER BY module')->fetchAll(PDO::FETCH_COLUMN);

$actionBadge = function(string $action): string {
    $map = [
        'login'               => 'success',
        'logout'              => 'secondary',
        'login_failed'        => 'danger',
        'register'            => 'info',
        'email_verified'      => 'primary',
        'password_reset'      => 'warning',
        'user_created'        => 'success',
        'user_edited'         => 'warning',
        'user_deleted'        => 'danger',
        'user_activated'      => 'success',
        'user_deactivated'    => 'danger',
        'profile_updated'     => 'info',
        'password_changed'    => 'warning',
        'avatar_updated'      => 'info',
    ];
    $cls = $map[$action] ?? 'secondary';
    return "<span class='badge bg-$cls' style='font-size:.7rem'>$action</span>";
};

$pageTitle = 'Audit Logs';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="inlapms-wrapper">
  <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

  <div class="inlapms-content">
    <div class="inlapms-topbar">
      <button class="btn btn-sm btn-outline-secondary d-xl-none me-2" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <span class="page-heading">Audit Logs</span>
      <div class="ms-auto">
        <span class="text-muted small"><?= number_format($totalCount) ?> entries</span>
      </div>
    </div>

    <main class="inlapms-main">

      <!-- Filters -->
      <div class="stat-card mb-4">
        <form method="GET" class="row g-2 align-items-end">
          <div class="col-sm-5">
            <label class="form-label mb-1 small">Search</label>
            <input type="text" name="q" class="form-control form-control-sm"
                   value="<?= htmlspecialchars($search) ?>"
                   placeholder="Action, description, username…">
          </div>
          <div class="col-sm-3">
            <label class="form-label mb-1 small">Module</label>
            <select name="module" class="form-select form-select-sm">
              <option value="">All Modules</option>
              <?php foreach ($modules as $m): ?>
                <option value="<?= htmlspecialchars($m) ?>" <?= $module === $m ? 'selected' : '' ?>>
                  <?= htmlspecialchars($m) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-brand btn-sm">
              <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= url('modules/admin/audit_logs.php') ?>"
               class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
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
                <th>Action</th>
                <th>Module</th>
                <th>User</th>
                <th>Description</th>
                <th>IP Address</th>
                <th>Date & Time</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($logs)): ?>
              <tr><td colspan="7" class="text-center text-muted py-5">No logs found.</td></tr>
              <?php endif; ?>
              <?php foreach ($logs as $i => $log): ?>
              <tr>
                <td class="text-muted small"><?= $offset + $i + 1 ?></td>
                <td><?= $actionBadge($log['action']) ?></td>
                <td><span class="badge bg-light text-dark border" style="font-size:.7rem"><?= htmlspecialchars($log['module']) ?></span></td>
                <td class="small">
                  <?php if ($log['username']): ?>
                    <i class="bi bi-person-fill text-muted"></i>
                    <?= htmlspecialchars($log['username']) ?>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td class="small text-muted" style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                  <?= htmlspecialchars($log['description'] ?? '') ?>
                </td>
                <td class="small text-muted font-monospace"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
                <td class="small text-muted text-nowrap">
                  <?= date('d M Y H:i:s', strtotime($log['created_at'])) ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
          <ul class="pagination pagination-sm justify-content-center mb-0 flex-wrap">
            <?php
            $start = max(1, $page - 3);
            $end   = min($totalPages, $page + 3);
            if ($page > 1): ?>
              <li class="page-item">
                <a class="page-link" href="?q=<?= urlencode($search) ?>&module=<?= urlencode($module) ?>&page=<?= $page-1 ?>">‹</a>
              </li>
            <?php endif;
            for ($p = $start; $p <= $end; $p++): ?>
              <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link" href="?q=<?= urlencode($search) ?>&module=<?= urlencode($module) ?>&page=<?= $p ?>"><?= $p ?></a>
              </li>
            <?php endfor;
            if ($page < $totalPages): ?>
              <li class="page-item">
                <a class="page-link" href="?q=<?= urlencode($search) ?>&module=<?= urlencode($module) ?>&page=<?= $page+1 ?>">›</a>
              </li>
            <?php endif; ?>
          </ul>
        </nav>
        <?php endif; ?>
      </div>

    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>