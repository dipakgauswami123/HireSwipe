<?php
/**
 * Shared Profile Tab (PDF K1, K5, K6)
 * Menu: Edit profile, Push notification, Update plan, Switch user, Sign out
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$role = require_any_profile();
$user = current_user();
$sub = get_user_subscription((int)$user['id']);

if ($role === 'employer') {
    $prof = current_employer_profile((int)$user['id']);
    $displayName = $prof['company_name'];
    $subtitle = $prof['position'] . ' • ' . $prof['industry_name'];
    $picUrl = media_url($prof['logo_path'], 'logo');
    $picClass = 'hs-logo hs-logo-lg';
    $switchLabel = 'Switch to Job Seeker';
} else {
    $prof = current_seeker_profile((int)$user['id']);
    $displayName = $prof['full_name'];
    $subtitle = $prof['qualification'] . ' • ' . (int)$prof['experience_years'] . ' yrs exp';
    $picUrl = media_url($prof['profile_picture_path'], 'avatar');
    $picClass = 'hs-avatar hs-avatar-lg';
    $switchLabel = 'Switch to Employer';
}

$activeNav = 'profile';
$showAppShell = true;
$pageTitle = 'Profile';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0">
  <div class="hs-page-header">
    <div>
      <h1 class="hs-page-title">Account &amp; Settings</h1>
      <p class="hs-page-subtitle">Manage your profile, notifications, subscription plan, and active role.</p>
    </div>
  </div>
  <div class="row g-4 align-items-start">
    <div class="col-lg-5">
      <!-- Profile Hero Card -->
      <div class="hs-bento-dark p-4 p-md-5 text-center">
        <img src="<?= e($picUrl) ?>" class="<?= $picClass ?> mb-3" alt="<?= e($displayName) ?>">
        <h2 class="h4 fw-bold mb-1"><?= e($displayName) ?></h2>
        <p class="small opacity-75 mb-3"><?= e($subtitle) ?></p>
        <div class="d-flex justify-content-center flex-wrap gap-2 mb-4">
          <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2">
            <i class="bi <?= $role === 'employer' ? 'bi-building' : 'bi-person-badge' ?> me-1"></i>
            <?= $role === 'employer' ? 'Employer Mode' : 'Job Seeker Mode' ?>
          </span>
          <span class="badge rounded-pill <?= $sub['is_expired'] ? 'bg-danger' : 'bg-success' ?> px-3 py-2">
            <i class="bi bi-award me-1"></i>
            <?= ucfirst(e($sub['plan'])) ?> <?= $sub['is_expired'] ? '(Expired)' : "({$sub['days_left']}d left)" ?>
          </span>
        </div>
        <a href="<?= e(url('shared/switch-role.php')) ?>" class="btn btn-light btn-sm w-100 py-2 fw-bold text-navy">
          <i class="bi bi-arrow-left-right me-1"></i> <?= e($switchLabel) ?>
        </a>
      </div>
    </div>
    <div class="col-lg-7">

  <!-- Profile Menu (PDF K1) -->
  <div class="hs-card overflow-hidden mb-4">
    <a href="<?= e(url('shared/edit-profile.php')) ?>" class="d-flex align-items-center justify-content-between p-3 px-4 border-bottom hover-bg">
      <div class="d-flex align-items-center gap-3">
        <span class="rounded-3 badge-soft-indigo d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-pencil-square"></i></span>
        <div>
          <div class="fw-bold text-navy small">Edit Profile</div>
          <div class="text-muted" style="font-size:.8rem;">Update picture, basic details<?= $role === 'job_seeker' ? ', tickets & CV' : ' & company info' ?></div>
        </div>
      </div>
      <i class="bi bi-chevron-right text-muted"></i>
    </a>

    <a href="<?= e(url('shared/notification-settings.php')) ?>" class="d-flex align-items-center justify-content-between p-3 px-4 border-bottom">
      <div class="d-flex align-items-center gap-3">
        <span class="rounded-3 bg-orange-soft text-orange d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-bell-fill"></i></span>
        <div>
          <div class="fw-bold text-navy small">Push Notification</div>
          <div class="text-muted" style="font-size:.8rem;">Manage notification center switches</div>
        </div>
      </div>
      <i class="bi bi-chevron-right text-muted"></i>
    </a>

    <a href="<?= e(url('shared/plans.php')) ?>" class="d-flex align-items-center justify-content-between p-3 px-4 border-bottom">
      <div class="d-flex align-items-center gap-3">
        <span class="rounded-3 bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-gem"></i></span>
        <div>
          <div class="fw-bold text-navy small">Update Plan</div>
          <div class="text-muted" style="font-size:.8rem;">14-day free trial, Monthly, Quarterly, Yearly</div>
        </div>
      </div>
      <i class="bi bi-chevron-right text-muted"></i>
    </a>

    <?php if (app_config('features.test_otp_mode')): ?>
      <a href="<?= e(url('auth/verify-phone.php')) ?>" class="d-flex align-items-center justify-content-between p-3 px-4 border-bottom">
        <div class="d-flex align-items-center gap-3">
          <span class="rounded-3 bg-warning bg-opacity-25 text-dark d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-shield-check"></i></span>
          <div>
            <div class="fw-bold text-navy small">Phone Verification <span class="badge bg-warning text-dark">Dev</span></div>
            <div class="text-muted" style="font-size:.8rem;"><?= (int)$user['phone_verified'] === 1 ? 'Verified' : 'Not verified yet — use Test OTP' ?></div>
          </div>
        </div>
        <i class="bi bi-chevron-right text-muted"></i>
      </a>
    <?php endif; ?>

    <a href="<?= e(url('shared/switch-role.php')) ?>" class="d-flex align-items-center justify-content-between p-3 px-4 border-bottom">
      <div class="d-flex align-items-center gap-3">
        <span class="rounded-3 bg-navy text-white d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-arrow-left-right"></i></span>
        <div>
          <div class="fw-bold text-navy small">Switch User</div>
          <div class="text-muted" style="font-size:.8rem;"><?= e($switchLabel) ?> without logging out</div>
        </div>
      </div>
      <i class="bi bi-chevron-right text-muted"></i>
    </a>

    <form method="post" action="<?= e(url('auth/logout.php')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="w-100 border-0 bg-transparent d-flex align-items-center justify-content-between p-3 px-4 text-start">
        <div class="d-flex align-items-center gap-3">
          <span class="rounded-3 bg-danger bg-opacity-10 text-danger d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;"><i class="bi bi-box-arrow-right"></i></span>
          <div>
            <div class="fw-bold text-danger small">Sign out</div>
            <div class="text-muted" style="font-size:.8rem;">End your current session</div>
          </div>
        </div>
        <i class="bi bi-chevron-right text-muted"></i>
      </button>
    </form>
  </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
