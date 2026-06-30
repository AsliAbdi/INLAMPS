<?php
/**
 * INLAPMS – Citizen Dashboard
 */
require_once __DIR__ . '/../../includes/helpers.php';
requireRole([ROLE_CITIZEN]);

$user      = currentUser();
$pageTitle = 'My Dashboard';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="inlapms-wrapper">
  <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

  <div class="inlapms-content">
    <div class="inlapms-topbar">
      <button class="btn btn-sm btn-outline-secondary d-xl-none me-2" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <span class="page-heading">Citizen Dashboard</span>
      <div class="ms-auto d-flex align-items-center gap-3">
        <span class="text-muted small"><?= date('D, d M Y') ?></span>
        <img src="<?= avatarUrl($user['avatar'] ?? null) ?>"
             class="rounded-circle" width="34" height="34" style="object-fit:cover">
      </div>
    </div>

    <main class="inlapms-main">
      <div class="alert alert-primary d-flex align-items-center gap-3 mb-4">
        <i class="bi bi-hand-wave fs-4"></i>
        <div>
          Welcome back, <strong><?= htmlspecialchars($user['full_name']) ?></strong>!
          This is your land records portal.
        </div>
      </div>

      <div class="row g-4">
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card text-center">
            <div class="stat-icon bg-primary bg-opacity-10 text-primary mx-auto mb-2">
              <i class="bi bi-file-earmark-text-fill"></i>
            </div>
            <h3 class="mb-0 fw-bold">0</h3>
            <small class="text-muted">My Parcels</small>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card text-center">
            <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-2">
              <i class="bi bi-receipt-cutoff"></i>
            </div>
            <h3 class="mb-0 fw-bold">0</h3>
            <small class="text-muted">Tax Records</small>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card text-center">
            <div class="stat-icon bg-warning bg-opacity-10 text-warning mx-auto mb-2">
              <i class="bi bi-arrow-left-right"></i>
            </div>
            <h3 class="mb-0 fw-bold">0</h3>
            <small class="text-muted">Transfers</small>
          </div>
        </div>
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card text-center">
            <div class="stat-icon bg-danger bg-opacity-10 text-danger mx-auto mb-2">
              <i class="bi bi-hammer"></i>
            </div>
            <h3 class="mb-0 fw-bold">0</h3>
            <small class="text-muted">Court Cases</small>
          </div>
        </div>
      </div>

      <div class="row g-4 mt-2">
        <div class="col-lg-6">
          <div class="stat-card">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Recent Activity</h6>
            <p class="text-muted text-center py-4">No recent activity. Land modules coming in Phase 2.</p>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="stat-card">
            <h6 class="fw-bold mb-3"><i class="bi bi-bell-fill text-warning me-2"></i>Notices</h6>
            <div class="alert alert-info py-2 mb-0">
              <i class="bi bi-info-circle me-1"></i>
              Land registration and GIS mapping will be available in the next system update.
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>