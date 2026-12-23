<?php
/**
 * Reusable Sidebar & Top Navigation Bar Include
 * Expected optional variables:
 *   $activePage     - Filename such as 'dashboard.php', 'booking.php', etc.
 *   $breadcrumbName - Current page label shown in the top bar breadcrumb
 */
$activePage = $activePage ?? basename($_SERVER['PHP_SELF']);
$breadcrumbName = $breadcrumbName ?? 'Dashboard';
$adminProfile = $_SESSION['admin'] ?? [
    'name' => 'Roja Sri',
    'role' => 'Clinic Administrator',
    'avatar' => 'images/admin-avatar.jpg',
];

$navGroups = [
    'Overview' => [
        ['href' => 'dashboard.php', 'icon' => 'bi-grid-1x2', 'label' => 'Dashboard'],
        ['href' => 'booking.php', 'icon' => 'bi-calendar-plus', 'label' => 'Book Appointment'],
        ['href' => 'appointments.php', 'icon' => 'bi-calendar2-week', 'label' => 'Appointments'],
    ],
    'Clinic Records' => [
        ['href' => 'patients.php', 'icon' => 'bi-people', 'label' => 'Patients'],
        ['href' => 'doctors.php', 'icon' => 'bi-person-badge', 'label' => 'Doctors'],
    ],
    'Account' => [
        ['href' => 'profile.php', 'icon' => 'bi-person-circle', 'label' => 'Admin Profile'],
    ],
];
?>
    <div class="app-shell">
      <!-- Sidebar Backdrop (Mobile) -->
      <div id="sidebarBackdrop" class="sidebar-backdrop" aria-hidden="true"></div>

      <!-- Left Navigation Sidebar -->
      <aside id="appSidebar" class="app-sidebar" aria-label="Primary navigation">
        <div class="sidebar-header">
          <a href="dashboard.php" class="brand-mark">
            <span class="brand-icon-box" aria-hidden="true">
              <i class="bi bi-hospital"></i>
            </span>
            <span>ROJA Clinic</span>
          </a>
          <button
            type="button"
            id="sidebarCloseBtn"
            class="mobile-menu-btn d-lg-none"
            aria-label="Close navigation menu"
          >
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <nav class="sidebar-nav">
<?php foreach ($navGroups as $groupLabel => $links): ?>
          <span class="sidebar-section-label"><?php echo e($groupLabel); ?></span>
<?php foreach ($links as $link): ?>
<?php $isActive = ($activePage === $link['href']); ?>
          <a
            href="<?php echo e($link['href']); ?>"
            class="sidebar-link<?php echo $isActive ? ' active' : ''; ?>"
            <?php echo $isActive ? 'aria-current="page"' : ''; ?>
          >
            <i class="bi <?php echo e($link['icon']); ?>"></i>
            <span><?php echo e($link['label']); ?></span>
          </a>
<?php endforeach; ?>
<?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
          <a href="logout.php" class="sidebar-link text-danger">
            <i class="bi bi-box-arrow-left"></i>
            <span>Sign Out</span>
          </a>
        </div>
      </aside>

      <!-- Main Workspace -->
      <div class="app-main">
        <!-- Sticky Top Bar -->
        <header class="app-topbar">
          <div class="topbar-left">
            <button
              type="button"
              id="sidebarToggleBtn"
              class="mobile-menu-btn d-lg-none"
              aria-label="Open navigation menu"
              aria-controls="appSidebar"
              aria-expanded="false"
            >
              <i class="bi bi-list fs-5"></i>
            </button>
            <div class="topbar-breadcrumb">
              <span class="d-none d-sm-inline">ROJA Clinic</span>
              <span class="d-none d-sm-inline" aria-hidden="true">/</span>
              <span class="current-page"><?php echo e($breadcrumbName); ?></span>
            </div>
          </div>

          <div class="topbar-right">
            <a href="profile.php" class="topbar-profile-link">
              <img
                src="<?php echo e($adminProfile['avatar']); ?>"
                alt="<?php echo e($adminProfile['name']); ?>"
                class="avatar-sm"
                referrerpolicy="no-referrer"
              />
              <span class="d-none d-sm-inline text-start lh-sm">
                <span class="d-block small fw-semibold"><?php echo e($adminProfile['name']); ?></span>
                <span class="d-block text-secondary" style="font-size: 0.75rem">Clinic Admin</span>
              </span>
            </a>
          </div>
        </header>

        <!-- Page Content -->
        <main class="app-content">
