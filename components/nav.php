<?php
/**
 * Shared Navigation: Desktop Sidebar + Mobile Top Header
 * Expects: $activeNav ('home'|'apply'|'post'|'search'|'interview'|'profile'|'notifications'|'plans')
 */
$navUser = current_user();
$navRole = active_role();
$activeNav = $activeNav ?? 'home';
$unreadCount = ($navUser && $navRole) ? unread_notification_count((int)$navUser['id'], $navRole) : 0;

if ($navRole === 'employer') {
    $prof = current_employer_profile((int)$navUser['id']);
    $navName = $prof['company_name'] ?? ($navUser['first_name'] ?? 'Employer');
    $navPic = media_url($prof['logo_path'] ?? null, 'logo');
    $homeUrl = url('employer/home.php');
    $items = [
        ['key' => 'home',      'label' => 'Home',      'icon' => 'bi-house-door-fill',  'url' => url('employer/home.php')],
        ['key' => 'post',      'label' => 'Post Job',  'icon' => 'bi-plus-square-fill', 'url' => url('employer/post-job.php')],
        ['key' => 'interview', 'label' => 'Interview', 'icon' => 'bi-camera-video-fill','url' => url('shared/interviews.php')],
        ['key' => 'profile',   'label' => 'Profile',   'icon' => 'bi-person-circle',    'url' => url('shared/profile.php')],
    ];
    $searchUrl = url('employer/search.php');
    $switchLabel = 'Switch to Job Seeker';
} else {
    $prof = current_seeker_profile((int)$navUser['id']);
    $navName = $prof['full_name'] ?? ($navUser['first_name'] ?? 'Job Seeker');
    $navPic = media_url($prof['profile_picture_path'] ?? null, 'avatar');
    $homeUrl = url('job-seeker/home.php');
    $items = [
        ['key' => 'home',      'label' => 'Home',      'icon' => 'bi-house-door-fill',  'url' => url('job-seeker/home.php')],
        ['key' => 'apply',     'label' => 'Apply',     'icon' => 'bi-briefcase-fill',   'url' => url('job-seeker/apply.php')],
        ['key' => 'interview', 'label' => 'Interview', 'icon' => 'bi-camera-video-fill','url' => url('shared/interviews.php')],
        ['key' => 'profile',   'label' => 'Profile',   'icon' => 'bi-person-circle',    'url' => url('shared/profile.php')],
    ];
    $searchUrl = url('job-seeker/apply.php?tab=more');
    $switchLabel = 'Switch to Employer';
}

$subInfo = $navUser ? get_user_subscription((int)$navUser['id']) : null;
?>
<div class="hs-app">
  <!-- Desktop Sidebar -->
  <aside class="hs-sidebar">
    <div class="d-flex align-items-center justify-content-between mb-3 px-2">
      <a href="<?= e($homeUrl) ?>" class="d-flex align-items-center">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="34">
      </a>
    </div>

    <div class="px-2 mb-3">
      <span class="hs-role-pill <?= e($navRole) ?>">
        <i class="bi <?= $navRole === 'employer' ? 'bi-building' : 'bi-person-badge' ?>"></i>
        <?= $navRole === 'employer' ? 'Employer' : 'Job Seeker' ?>
      </span>
    </div>

    <nav class="flex-grow-1">
      <div class="hs-nav-section-label">Workspace</div>
      <?php foreach ($items as $item): ?>
        <a href="<?= e($item['url']) ?>" class="hs-side-link <?= $activeNav === $item['key'] ? 'active' : '' ?>">
          <i class="bi <?= e($item['icon']) ?>"></i>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>

      <div class="hs-nav-section-label mt-3">Discover &amp; Alerts</div>
      <?php if ($navRole === 'employer'): ?>
        <a href="<?= e($searchUrl) ?>" class="hs-side-link <?= $activeNav === 'search' ? 'active' : '' ?>">
          <i class="bi bi-search"></i>
          <span>Search &amp; Manage</span>
        </a>
      <?php else: ?>
        <a href="<?= e($searchUrl) ?>" class="hs-side-link">
          <i class="bi bi-search"></i>
          <span>Search Jobs</span>
        </a>
      <?php endif; ?>

      <a href="<?= e(url('shared/notifications.php')) ?>" class="hs-side-link justify-content-between <?= $activeNav === 'notifications' ? 'active' : '' ?>">
        <span class="d-flex align-items-center gap-2"><i class="bi bi-bell-fill"></i> Notifications</span>
        <?php if ($unreadCount > 0): ?>
          <span class="badge rounded-pill bg-orange hs-notif-count"><?= $unreadCount ?></span>
        <?php else: ?>
          <span class="badge rounded-pill bg-orange hs-notif-count d-none">0</span>
        <?php endif; ?>
      </a>
    </nav>

    <div class="pt-3 border-top">
      <a href="<?= e(url('shared/switch-role.php')) ?>" class="hs-side-link py-2 text-orange mb-2">
        <i class="bi bi-arrow-left-right"></i>
        <span class="small"><?= e($switchLabel) ?></span>
      </a>
      <div class="hs-sidebar-usercard d-flex align-items-center gap-2">
        <img src="<?= e($navPic) ?>" alt="" class="<?= $navRole === 'employer' ? 'hs-logo' : 'hs-avatar' ?>" style="width:38px;height:38px;">
        <div class="min-w-0 flex-grow-1">
          <div class="fw-bold small text-navy text-truncate"><?= e($navName) ?></div>
          <div class="text-muted text-truncate" style="font-size:.73rem;"><?= e($navUser['email'] ?? '') ?></div>
        </div>
        <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-light text-danger p-1 px-2" title="Sign out" aria-label="Sign out">
            <i class="bi bi-box-arrow-right"></i>
          </button>
        </form>
      </div>
    </div>
  </aside>

  <!-- Main Column -->
  <div class="hs-content-col flex-grow-1 min-w-0 d-flex flex-column">
    <!-- Mobile Top Header -->
    <header class="hs-mobile-header d-lg-none">
      <a href="<?= e($homeUrl) ?>" class="d-flex align-items-center gap-2">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="28">
      </a>
      <div class="d-flex align-items-center gap-2">
        <span class="hs-role-pill <?= e($navRole) ?> d-none d-sm-inline-flex">
          <?= $navRole === 'employer' ? 'Employer' : 'Job Seeker' ?>
        </span>
        <a href="<?= e($searchUrl) ?>" class="hs-icon-btn" title="Search" aria-label="Search">
          <i class="bi bi-search"></i>
        </a>
        <a href="<?= e(url('shared/notifications.php')) ?>" class="hs-icon-btn" title="Notifications" aria-label="Notifications">
          <i class="bi bi-bell-fill"></i>
          <span class="hs-badge-dot hs-notif-count <?= $unreadCount > 0 ? '' : 'd-none' ?>"><?= $unreadCount ?></span>
        </a>
      </div>
    </header>

    <main class="hs-main">
      <?php if ($subInfo && $subInfo['is_expired'] && ($activeNav !== 'plans')): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
          <div><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e(__('msg_trial_expired')) ?></div>
          <a href="<?= e(url('shared/plans.php')) ?>" class="btn btn-sm btn-orange">Update Plan</a>
        </div>
      <?php endif; ?>
