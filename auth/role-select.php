<?php
/**
 * Role Selection Screen (PDF B1):
 * Two big choices: "Looking for an Employee" & "Looking for Work"
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_auth();
$hasEmp = (bool)current_employer_profile((int)$user['id']);
$hasJs  = (bool)current_seeker_profile((int)$user['id']);

if ($hasEmp && $hasJs) {
    redirect_to(url('employer/home.php'));
}

$pageTitle = 'Choose Your Role';
include __DIR__ . '/../components/head.php';
?>
<div class="hs-auth-wrap">
  <div class="hs-wizard-card text-center">
    <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="38" class="mb-3">
    <h1 class="h3 fw-bold text-navy mb-2">How would you like to use HireSwipe?</h1>
    <p class="text-muted small mb-4">You can always add or switch to the other role later from your Profile page using the same account.</p>

    <div class="row g-3 mb-4 text-start">
      <div class="col-md-6">
        <a href="<?= e($hasEmp ? url('employer/home.php') : url('setup/employer.php')) ?>" class="d-block hs-option-card p-4 h-100 text-decoration-none">
          <div class="rounded-4 badge-soft-indigo d-inline-flex align-items-center justify-content-center mb-3" style="width:54px;height:54px;font-size:1.5rem;">
            <i class="bi bi-building-add"></i>
          </div>
          <h2 class="h5 fw-bold text-navy mb-1">Looking for an Employee</h2>
          <p class="small text-muted fw-normal mb-3">Set up your company profile, post jobs, swipe candidates, and schedule interviews.</p>
          <span class="small fw-bold text-orange"><?= $hasEmp ? 'Open Employer Home' : 'Start Employer Setup' ?> <i class="bi bi-arrow-right ms-1"></i></span>
        </a>
      </div>

      <div class="col-md-6">
        <a href="<?= e($hasJs ? url('job-seeker/home.php') : url('setup/job-seeker.php')) ?>" class="d-block hs-option-card p-4 h-100 text-decoration-none">
          <div class="rounded-4 badge-soft-orange d-inline-flex align-items-center justify-content-center mb-3" style="width:54px;height:54px;font-size:1.5rem;">
            <i class="bi bi-briefcase-fill"></i>
          </div>
          <h2 class="h5 fw-bold text-navy mb-1">Looking for Work</h2>
          <p class="small text-muted fw-normal mb-3">Create your candidate profile, upload your CV, swipe jobs, and accept invitations.</p>
          <span class="small fw-bold text-orange"><?= $hasJs ? 'Open Job Seeker Home' : 'Start Job Seeker Setup' ?> <i class="bi bi-arrow-right ms-1"></i></span>
        </a>
      </div>
    </div>

    <form method="post" action="<?= e(url('auth/logout.php')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-link text-muted small text-decoration-none">
        <i class="bi bi-box-arrow-right me-1"></i> Sign out
      </button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
