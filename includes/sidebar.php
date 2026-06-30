<?php
/**
 * INLAPMS – Admin Sidebar
 */
$user = currentUser();
$roleId = (int)($user['role_id'] ?? 0);
?>
<nav id="sidebar" class="inlapms-sidebar d-flex flex-column">
  <!-- Brand -->
  <div class="sidebar-brand p-3 d-flex align-items-center gap-2">
    <div class="brand-icon"><i class="bi bi-map-fill fs-4"></i></div>
    <div class="brand-text">
      <div class="fw-bold lh-1"><?= APP_NAME ?></div>
      <small class="opacity-75" style="font-size:.65rem"><?= APP_ORG ?></small>
    </div>
    <button class="btn btn-sm ms-auto d-xl-none text-white" id="sidebarClose">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <!-- User pill -->
  <div class="px-3 pb-3">
    <div class="sidebar-user-card d-flex align-items-center gap-2 p-2">
      <img src="<?= avatarUrl($user['avatar'] ?? null) ?>"
           class="rounded-circle" width="36" height="36" alt="Avatar"
           style="object-fit:cover">
      <div class="overflow-hidden">
        <div class="fw-semibold small text-truncate"><?= htmlspecialchars($user['full_name'] ?? '') ?></div>
        <div class="badge bg-warning text-dark" style="font-size:.65rem">
          <?= htmlspecialchars($user['role_name'] ?? '') ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Navigation -->
  <ul class="nav nav-pills flex-column px-2 flex-grow-1">

    <li class="nav-label px-2 mb-1">MAIN</li>

    <li class="nav-item">
      <a class="nav-link <?= isActivePage('/modules/admin/dashboard.php') ? 'active' : '' ?>"
         href="<?= url('modules/admin/dashboard.php') ?>">
        <i class="bi bi-speedometer2 me-2"></i>Dashboard
      </a>
    </li>

    <!-- User Management (Super Admin only) -->
    <?php if ($roleId === ROLE_SUPER_ADMIN): ?>
    <li class="nav-label px-2 mt-3 mb-1">USER MANAGEMENT</li>
    <li class="nav-item">
      <a class="nav-link <?= isActivePage('/modules/admin/users.php') ? 'active' : '' ?>"
         href="<?= url('modules/admin/users.php') ?>">
        <i class="bi bi-people-fill me-2"></i>All Users
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= isActivePage('/modules/admin/add_user.php') ? 'active' : '' ?>"
         href="<?= url('modules/admin/add_user.php') ?>">
        <i class="bi bi-person-plus-fill me-2"></i>Add User
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= isActivePage('/modules/admin/audit_logs.php') ? 'active' : '' ?>"
         href="<?= url('modules/admin/audit_logs.php') ?>">
        <i class="bi bi-journal-text me-2"></i>Audit Logs
      </a>
    </li>
    <?php endif; ?>

    <!-- Future modules placeholder -->
    <li class="nav-label px-2 mt-3 mb-1">LAND RECORDS</li>
    <li class="nav-item">
      <a class="nav-link disabled text-muted" href="#">
        <i class="bi bi-file-earmark-text me-2"></i>Parcels
        <span class="badge bg-secondary ms-auto" style="font-size:.6rem">Phase 2</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link disabled text-muted" href="#">
        <i class="bi bi-geo-alt-fill me-2"></i>GIS Map
        <span class="badge bg-secondary ms-auto" style="font-size:.6rem">Phase 3</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link disabled text-muted" href="#">
        <i class="bi bi-cash-coin me-2"></i>Property Tax
        <span class="badge bg-secondary ms-auto" style="font-size:.6rem">Phase 4</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link disabled text-muted" href="#">
        <i class="bi bi-hammer me-2"></i>Court Cases
        <span class="badge bg-secondary ms-auto" style="font-size:.6rem">Phase 5</span>
      </a>
    </li>

  </ul>

  <!-- Bottom links -->
  <div class="px-3 py-3 border-top border-white border-opacity-25 mt-auto">
    <a href="<?= url('modules/auth/profile.php') ?>"
       class="nav-link text-white-50 d-flex align-items-center gap-2 py-1">
      <i class="bi bi-person-circle"></i> My Profile
    </a>
    <a href="<?= url('modules/auth/logout.php') ?>"
       class="nav-link text-white-50 d-flex align-items-center gap-2 py-1">
      <i class="bi bi-box-arrow-left"></i> Logout
    </a>
  </div>
</nav>
<?php

function isActivePage(string $path): bool
{
    return str_ends_with($_SERVER['PHP_SELF'], $path);
}
?>