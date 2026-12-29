<?php
/**
 * Shared Navigation: Top Floating Glass Navbar (Desktop + Mobile)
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
        ['key' => 'home',      'label' => 'Discover',  'icon' => 'bi-layers-fill',       'url' => url('employer/home.php')],
        ['key' => 'search',    'label' => 'Manage',    'icon' => 'bi-grid-fill',         'url' => url('employer/search.php')],
        ['key' => 'post',      'label' => 'Post Job',  'icon' => 'bi-plus-circle-fill',  'url' => url('employer/post-job.php')],
        ['key' => 'interview', 'label' => 'Schedule',  'icon' => 'bi-camera-video-fill', 'url' => url('shared/interviews.php')],
        ['key' => 'profile',   'label' => 'Account',   'icon' => 'bi-person-circle',     'url' => url('shared/profile.php')],
    ];
    $searchUrl = url('employer/search.php');
    $switchLabel = 'Seeker Mode';
} else {
    $prof = current_seeker_profile((int)$navUser['id']);
    $navName = $prof['full_name'] ?? ($navUser['first_name'] ?? 'Job Seeker');
    $navPic = media_url($prof['profile_picture_path'] ?? null, 'avatar');
    $homeUrl = url('job-seeker/home.php');
    $items = [
        ['key' => 'home',      'label' => 'Discover',  'icon' => 'bi-layers-fill',       'url' => url('job-seeker/home.php')],
        ['key' => 'apply',     'label' => 'Jobs',      'icon' => 'bi-briefcase-fill',    'url' => url('job-seeker/apply.php')],
        ['key' => 'interview', 'label' => 'Schedule',  'icon' => 'bi-camera-video-fill', 'url' => url('shared/interviews.php')],
        ['key' => 'profile',   'label' => 'Account',   'icon' => 'bi-person-circle',     'url' => url('shared/profile.php')],
    ];
    $searchUrl = url('job-seeker/apply.php?tab=more');
    $switchLabel = 'Employer Mode';
}

$subInfo = $navUser ? get_user_subscription((int)$navUser['id']) : null;
?>
<div class="hs-app">
  <!-- Top Sticky Glass Navbar -->
  <header class="hs-topbar">
    <div class="hs-topbar-inner">
      <div class="d-flex align-items-center gap-3">
        <a href="<?= e($homeUrl) ?>" class="d-flex align-items-center">
          <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="32">
        </a>
        <span class="hs-role-pill <?= e($navRole) ?> d-none d-sm-inline-flex">
          <i class="bi <?= $navRole === 'employer' ? 'bi-building' : 'bi-person-badge' ?>"></i>
          <?= $navRole === 'employer' ? 'Employer' : 'Job Seeker' ?>
        </span>
      </div>

      <!-- Centered Pill Navigation (Desktop) -->
      <nav class="hs-top-nav" aria-label="Main navigation">
        <?php foreach ($items as $item): ?>
          <a href="<?= e($item['url']) ?>" class="hs-top-link <?= $activeNav === $item['key'] ? 'active' : '' ?>">
            <i class="bi <?= e($item['icon']) ?>"></i>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <!-- Right Controls -->
      <div class="d-flex align-items-center gap-2">
        <a href="<?= e(url('shared/switch-role.php')) ?>" class="btn btn-sm btn-soft-orange d-none d-md-inline-flex align-items-center gap-1" title="Switch Role">
          <i class="bi bi-arrow-left-right"></i>
          <span><?= e($switchLabel) ?></span>
        </a>
        <a href="<?= e($searchUrl) ?>" class="hs-icon-btn d-lg-none" title="Search" aria-label="Search">
          <i class="bi bi-search"></i>
        </a>
        <a href="<?= e(url('shared/notifications.php')) ?>" class="hs-icon-btn" title="Notifications" aria-label="Notifications">
          <i class="bi bi-bell-fill"></i>
          <span class="hs-badge-dot hs-notif-count <?= $unreadCount > 0 ? '' : 'd-none' ?>"><?= $unreadCount ?></span>
        </a>
        <a href="<?= e(url('shared/profile.php')) ?>" class="d-none d-lg-inline-flex align-items-center gap-2 ps-1" title="<?= e($navName) ?>">
          <img src="<?= e($navPic) ?>" alt="" class="<?= $navRole === 'employer' ? 'hs-logo' : 'hs-avatar' ?>" style="width:38px;height:38px;">
        </a>
      </div>
    </div>
  </header>

  <main class="hs-main">
    <?php if ($subInfo && $subInfo['is_expired'] && ($activeNav !== 'plans')): ?>
      <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e(__('msg_trial_expired')) ?></div>
        <a href="<?= e(url('shared/plans.php')) ?>" class="btn btn-sm btn-orange">Update Plan</a>
      </div>
    <?php endif; ?>
