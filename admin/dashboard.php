<?php
/**
 * INLAPMS – Admin Dashboard
 */
require_once __DIR__ . '/../../includes/helpers.php';
requireRole([ROLE_SUPER_ADMIN, ROLE_MUNICIPALITY_ADMIN, ROLE_PUBLIC_WORKS_ADMIN, ROLE_COURT_ADMIN]);

$user = currentUser();
$db   = getDB();

// Stats
$totalUsers   = $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$activeUsers  = $db->query('SELECT COUNT(*) FROM users WHERE is_active=1')->fetchColumn();
$verifiedUsers= $db->query('SELECT COUNT(*) FROM users WHERE is_verified=1')->fetchColumn();
$todayLogins  = $db->query("SELECT COUNT(*) FROM audit_logs WHERE action='login' AND DATE(created_at)=CURDATE()")->fetchColumn();

// Recent registrations
$recent = $db->query(
    'SELECT u.full_name, u.username, u.email, r.name AS role_name, u.created_at
       FROM users u JOIN roles r ON r.id=u.role_id
      ORDER BY u.created_at DESC LIMIT 6'
)->fetchAll();

// Recent logs
$logs = $db->query(
    'SELECT l.action, l.module, l.description, l.ip_address, l.created_at,
            u.username
       FROM audit_logs l
       LEFT JOIN users u ON u.id = l.user_id
      ORDER BY l.created_at DESC LIMIT 8'
)->fetchAll();

// Users per role
$roleStats = $db->query(
    'SELECT r.name, COUNT(u.id) AS cnt
       FROM roles r LEFT JOIN users u ON u.role_id=r.id
      GROUP BY r.id, r.name'
)->fetchAll();

$pageTitle = 'Dashboard';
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
      <span class="page-heading">Dashboard</span>
      <div class="ms-auto d-flex align-items-center gap-3">
        <span class="text-muted small"><?= date('D, d M Y') ?></span>
        <img src="<?= avatarUrl($user['avatar'] ?? null) ?>"
             class="rounded-circle" width="34" height="34" style="object-fit:cover"
             title="<?= htmlspecialchars($user['full_name']) ?>">
      </div>
    </div>

    <main class="inlapms-main">
      <!-- Welcome -->
      <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
          <h5 class="mb-0 fw-bold">
            Good <?= date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening') ?>,
            <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?>! 👋
          </h5>
          <p class="text-muted mb-0 small">Here's what's happening in INLAPMS today.</p>
        </div>
        <?php if ((int)$user['role_id'] === ROLE_SUPER_ADMIN): ?>
        <a href="<?= url('modules/admin/add_user.php') ?>" class="btn btn-brand btn-sm">
          <i class="bi bi-person-plus me-1"></i> Add User
        </a>
        <?php endif; ?>
      </div>

      <!-- Stats row -->
      <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon" style="background:#e8f0fe;color:#1a73e8">
              <i class="bi bi-people-fill"></i>
            </div>
            <div>
              <h3 class="mb-0 fw-bold"><?= number_format($totalUsers) ?></h3>
              <small class="text-muted">Total Users</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon" style="background:#e6f9f0;color:#28a745">
              <i class="bi bi-person-check-fill"></i>
            </div>
            <div>
              <h3 class="mb-0 fw-bold"><?= number_format($activeUsers) ?></h3>
              <small class="text-muted">Active Users</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon" style="background:#fff3e0;color:#f4a228">
              <i class="bi bi-envelope-check-fill"></i>
            </div>
            <div>
              <h3 class="mb-0 fw-bold"><?= number_format($verifiedUsers) ?></h3>
              <small class="text-muted">Verified Emails</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon" style="background:#fce4ec;color:#e91e63">
              <i class="bi bi-box-arrow-in-right"></i>
            </div>
            <div>
              <h3 class="mb-0 fw-bold"><?= number_format($todayLogins) ?></h3>
              <small class="text-muted">Logins Today</small>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4">

        <!-- Recent Users -->
        <div class="col-lg-7">
          <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="fw-bold mb-0"><i class="bi bi-person-lines-fill text-primary me-2"></i>Recent Registrations</h6>
              <?php if ((int)$user['role_id'] === ROLE_SUPER_ADMIN): ?>
              <a href="<?= url('modules/admin/users.php') ?>" class="btn btn-sm btn-outline-primary">View All</a>
              <?php endif; ?>
            </div>
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recent as $r): ?>
                  <tr>
                    <td><?= htmlspecialchars($r['full_name']) ?></td>
                    <td><small><?= htmlspecialchars($r['email']) ?></small></td>
                    <td>
                      <span class="badge"
                            style="background:var(--brand-primary);font-size:.7rem">
                        <?= htmlspecialchars($r['role_name']) ?>
                      </span>
                    </td>
                    <td><small><?= date('d M Y', strtotime($r['created_at'])) ?></small></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Role Distribution + Logs -->
        <div class="col-lg-5">
          <div class="stat-card mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill text-warning me-2"></i>Users by Role</h6>
            <?php foreach ($roleStats as $rs): ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="small"><?= htmlspecialchars($rs['name']) ?></span>
              <div class="d-flex align-items-center gap-2">
                <div class="progress flex-grow-1" style="width:120px;height:8px;border-radius:4px">
                  <?php $pct = $totalUsers ? round(($rs['cnt'] / $totalUsers) * 100) : 0; ?>
                  <div class="progress-bar bg-primary" style="width:<?= $pct ?>%"></div>
                </div>
                <span class="badge bg-light text-dark border"><?= $rs['cnt'] ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="fw-bold mb-0"><i class="bi bi-journal-text text-danger me-2"></i>Recent Activity</h6>
              <?php if ((int)$user['role_id'] === ROLE_SUPER_ADMIN): ?>
              <a href="<?= url('modules/admin/audit_logs.php') ?>" class="btn btn-sm btn-outline-danger">All Logs</a>
              <?php endif; ?>
            </div>
            <?php foreach ($logs as $log): ?>
            <div class="d-flex gap-2 mb-2 pb-2 border-bottom">
              <div class="stat-icon flex-shrink-0"
                   style="width:30px;height:30px;font-size:.75rem;
                          background:#f0f4ff;color:var(--brand-secondary);border-radius:8px">
                <i class="bi bi-activity"></i>
              </div>
              <div>
                <div class="small fw-semibold"><?= htmlspecialchars($log['action']) ?></div>
                <div class="text-muted" style="font-size:.72rem">
                  <?= htmlspecialchars($log['username'] ?? 'System') ?> ·
                  <?= date('d M H:i', strtotime($log['created_at'])) ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>