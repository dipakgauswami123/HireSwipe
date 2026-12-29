<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($user = current_user()) {
    redirect_to(post_login_redirect((int)$user['id']));
}

$pageTitle = 'Efficient Recruitment Processes';
include __DIR__ . '/components/head.php';
?>
<div class="container py-3 py-md-4">
  <!-- Navbar -->
  <header class="d-flex align-items-center justify-content-between py-2 px-3 px-md-4 mb-4 bg-white rounded-4 border shadow-xs">
    <a href="<?= e(url('index.php')) ?>" class="d-flex align-items-center">
      <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="34">
    </a>
    <nav class="d-none d-md-flex align-items-center gap-4 small fw-semibold text-muted">
      <a href="#features" class="text-decoration-none hover-navy">Features</a>
      <a href="#how-it-works" class="text-decoration-none hover-navy">How it works</a>
    </nav>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-navy btn-sm px-3 py-2">Sign in</a>
      <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-orange btn-sm px-3 py-2">Get Started</a>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="hs-hero mb-5">
    <div class="row align-items-center g-5 position-relative" style="z-index:2;">
      <div class="col-lg-7">
        <span class="badge rounded-pill px-3 py-2 mb-3 fw-semibold" style="background:rgba(249,115,22,0.18);color:#FDBA74;border:1px solid rgba(249,115,22,0.3);">
          <i class="bi bi-lightning-charge-fill me-1"></i> Efficient recruitment processes
        </span>
        <h1 class="display-5 fw-bold lh-sm mb-3">
          Swipe right on your next <span style="color:#FB923C;">great hire</span> or dream job.
        </h1>
        <p class="lead opacity-75 mb-4" style="max-width:560px;font-size:1.08rem;">
          No noisy job boards or endless CV piles. HireSwipe connects employers and job seekers one clean card at a time — and automatically launches a Jitsi video interview link when both sides match.
        </p>
        <div class="d-flex flex-wrap gap-3">
          <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-orange btn-lg px-4">
            <i class="bi bi-person-plus-fill me-2"></i>Create Free Account
          </a>
          <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-light btn-lg px-4 text-navy fw-semibold">
            Sign in <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
        <div class="d-flex flex-wrap gap-4 mt-4 pt-2 small opacity-75">
          <span><i class="bi bi-check-circle-fill text-orange me-1"></i> 14-day free trial</span>
          <span><i class="bi bi-check-circle-fill text-orange me-1"></i> Dual-role single login</span>
          <span><i class="bi bi-check-circle-fill text-orange me-1"></i> Instant Jitsi video links</span>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="position-relative mx-auto" style="max-width:360px;">
          <div class="bg-white bg-opacity-10 rounded-4 position-absolute w-100 h-100" style="transform:rotate(-3deg) translateY(10px);border:1px solid rgba(255,255,255,0.15);"></div>
          <div class="bg-white text-dark rounded-4 p-4 shadow-lg position-relative" style="transform:rotate(1.5deg);">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <div class="d-flex align-items-center gap-3">
                <img src="<?= e(asset('img/default-company.svg')) ?>" alt="" width="48" height="48" class="rounded-3 border">
                <div>
                  <div class="fw-bold text-navy">PHP Full-Stack Developer</div>
                  <div class="small text-muted">HarbourTech Solutions</div>
                </div>
              </div>
              <span class="badge badge-soft-orange rounded-pill px-2 py-1">Hybrid</span>
            </div>
            <div class="d-flex flex-wrap gap-2 mb-3">
              <span class="hs-swipe-chip"><i class="bi bi-briefcase"></i> Full time</span>
              <span class="hs-swipe-chip"><i class="bi bi-award"></i> 3+ yrs</span>
              <span class="hs-swipe-chip salary"><i class="bi bi-cash-stack"></i> $105,000</span>
            </div>
            <p class="small text-muted mb-3">Build modern PHP 8 and MySQL web applications with responsive frontends and clean APIs.</p>
            <div class="d-flex justify-content-center gap-4 pt-2 border-top">
              <span class="hs-action-circle reject" style="width:50px;height:50px;font-size:1.25rem;"><i class="bi bi-x-lg"></i></span>
              <span class="hs-action-circle accept" style="width:50px;height:50px;font-size:1.25rem;"><i class="bi bi-heart-fill"></i></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Feature Bento Strip -->
  <section id="features" class="row g-4 mb-5">
    <div class="col-md-4">
      <div class="hs-card p-4 h-100">
        <div class="rounded-3 badge-soft-indigo d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;font-size:1.35rem;">
          <i class="bi bi-building-check"></i>
        </div>
        <h5 class="fw-bold text-navy">For Employers</h5>
        <p class="text-muted small mb-0 lh-base">Complete guided setup, post jobs with map pins, swipe candidates one by one, search &amp; invite talent, and download applicant CVs securely.</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="hs-card p-4 h-100">
        <div class="rounded-3 badge-soft-orange d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;font-size:1.35rem;">
          <i class="bi bi-person-workspace"></i>
        </div>
        <h5 class="fw-bold text-navy">For Job Seekers</h5>
        <p class="text-muted small mb-0 lh-base">Build your profile step by step with up to 5 work tickets and PDF CV. Swipe jobs, accept invitations, and track applications cleanly.</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="hs-card p-4 h-100">
        <div class="rounded-3 badge-soft-success d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;font-size:1.35rem;">
          <i class="bi bi-camera-video-fill"></i>
        </div>
        <h5 class="fw-bold text-navy">Instant Matches &amp; Interviews</h5>
        <p class="text-muted small mb-0 lh-base">When both sides show interest or an invitation is accepted, HireSwipe creates an interview with a unique Jitsi Meet link automatically.</p>
      </div>
    </div>
  </section>

  <!-- Demo Notice -->
  <section id="how-it-works" class="hs-card p-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
      <span class="rounded-3 badge-soft-orange d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;font-size:1.25rem;">
        <i class="bi bi-stars"></i>
      </span>
      <div>
        <h6 class="fw-bold text-navy mb-1">Ready to explore HireSwipe?</h6>
        <p class="small text-muted mb-0">Sign in with a sample account on the login page, or create your own free account with a 14-day trial.</p>
      </div>
    </div>
    <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-navy px-4">Open Sign In</a>
  </section>

  <footer class="text-center text-muted small py-3">
    &copy; <?= date('Y') ?> HireSwipe &mdash; Phase 1 Recruitment Platform
  </footer>
</div>
<?php include __DIR__ . '/components/footer.php'; ?>
