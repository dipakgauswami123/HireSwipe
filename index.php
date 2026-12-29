<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($user = current_user()) {
    redirect_to(post_login_redirect((int)$user['id']));
}

// Pull live platform counts from MySQL
$pdo = db();
$jobCount = (int)$pdo->query('SELECT COUNT(*) FROM jobs WHERE is_deleted = 0')->fetchColumn();
$seekerCount = (int)$pdo->query('SELECT COUNT(*) FROM job_seeker_profiles WHERE is_deleted = 0')->fetchColumn();
$industryCount = (int)$pdo->query('SELECT COUNT(*) FROM industries')->fetchColumn();

$pageTitle = 'Efficient Recruitment Processes';
include __DIR__ . '/components/head.php';
?>
<div class="container py-3 py-md-4" style="max-width:1180px;">
  <!-- Floating Pill Navbar -->
  <header class="d-flex align-items-center justify-content-between py-2 px-3 px-md-4 mb-5 bg-white rounded-pill border shadow-xs">
    <a href="<?= e(url('index.php')) ?>" class="d-flex align-items-center">
      <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="32">
    </a>
    <div class="d-none d-md-flex align-items-center gap-4 small fw-semibold text-muted">
      <a href="#bento" class="text-decoration-none">Platform</a>
      <a href="#roles" class="text-decoration-none">For Teams &amp; Talent</a>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-soft-navy btn-sm px-3 py-2">Sign in</a>
      <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-orange btn-sm px-3 py-2">Get Started</a>
    </div>
  </header>

  <!-- Centered Editorial Hero -->
  <section class="text-center mx-auto mb-5" style="max-width:780px;">
    <span class="badge rounded-pill badge-soft-indigo px-3 py-2 mb-3 fw-semibold">
      <i class="bi bi-stars me-1"></i> Efficient recruitment processes &bull; Phase 1
    </span>
    <h1 class="display-4 fw-bold text-navy lh-sm mb-3">
      Hiring &amp; job hunting, <span style="color:var(--hs-indigo);">reimagined as cards.</span>
    </h1>
    <p class="lead text-muted mb-4 mx-auto" style="max-width:600px;font-size:1.08rem;">
      Skip noisy job boards and overflowing CV piles. Swipe right to connect, and launch an automatic Jitsi Meet video interview the moment both sides match.
    </p>
    <div class="d-flex flex-wrap justify-content-center gap-3 mb-4">
      <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-orange btn-lg px-4">
        <i class="bi bi-rocket-takeoff-fill me-2"></i>Start 14-Day Free Trial
      </a>
      <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-soft-navy btn-lg px-4">
        Sign in with Demo <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <!-- Live DB Metrics Strip -->
    <div class="d-inline-flex flex-wrap justify-content-center gap-3 gap-md-4 px-4 py-2 bg-white rounded-pill border shadow-xs small">
      <span><strong class="text-navy"><?= $jobCount ?></strong> <span class="text-muted">Active Jobs</span></span>
      <span class="text-muted">&bull;</span>
      <span><strong class="text-navy"><?= $seekerCount ?></strong> <span class="text-muted">Verified Candidates</span></span>
      <span class="text-muted">&bull;</span>
      <span><strong class="text-navy"><?= $industryCount ?></strong> <span class="text-muted">Industries</span></span>
    </div>
  </section>

  <!-- Bento Grid Showcase -->
  <section id="bento" class="row g-4 mb-5">
    <div class="col-lg-5">
      <div class="hs-bento-dark p-4 p-md-5 h-100 d-flex flex-column justify-content-between">
        <div>
          <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-1 mb-3">Live Card Preview</span>
          <h2 class="h4 fw-bold mb-2">One card at a time. Zero clutter.</h2>
          <p class="small opacity-75 mb-4">Drag right to accept or left to skip. Keyboard arrows and quick action buttons work seamlessly.</p>
        </div>
        <div class="bg-white text-dark rounded-4 p-3 shadow-lg">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="d-flex align-items-center gap-2">
              <img src="<?= e(asset('img/default-company.svg')) ?>" alt="" width="40" height="40" class="rounded-3 border">
              <div>
                <div class="fw-bold small text-navy">PHP Full-Stack Developer</div>
                <div class="text-muted" style="font-size:.74rem;">HarbourTech Solutions</div>
              </div>
            </div>
            <span class="badge badge-soft-indigo rounded-pill">Hybrid</span>
          </div>
          <div class="d-flex flex-wrap gap-1 mb-2">
            <span class="hs-swipe-chip">Full time</span>
            <span class="hs-swipe-chip">3+ yrs</span>
            <span class="hs-swipe-chip salary">$105,000</span>
          </div>
          <div class="d-flex justify-content-center gap-3 pt-2 border-top">
            <span class="hs-action-circle reject" style="width:42px;height:42px;font-size:1.1rem;"><i class="bi bi-x-lg"></i></span>
            <span class="hs-action-circle accept" style="width:42px;height:42px;font-size:1.1rem;"><i class="bi bi-heart-fill"></i></span>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-7" id="roles">
      <div class="row g-4 h-100">
        <div class="col-md-6">
          <div class="hs-card p-4 h-100">
            <div class="rounded-circle badge-soft-indigo d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;font-size:1.3rem;">
              <i class="bi bi-building-check"></i>
            </div>
            <h5 class="fw-bold text-navy">For Employers</h5>
            <p class="text-muted small mb-0">8-step company setup, interactive Leaflet map job pins, candidate swipe deck, filtered talent search, and secure PDF CV downloads.</p>
          </div>
        </div>
        <div class="col-md-6">
          <div class="hs-card p-4 h-100">
            <div class="rounded-circle badge-soft-success d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;font-size:1.3rem;">
              <i class="bi bi-person-workspace"></i>
            </div>
            <h5 class="fw-bold text-navy">For Job Seekers</h5>
            <p class="text-muted small mb-0">12-step guided profile with up to 5 work tickets, PDF CV upload, job swipe deck, invitation responses, and keyword job search.</p>
          </div>
        </div>
        <div class="col-12">
          <div class="hs-card p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;font-size:1.3rem;">
                <i class="bi bi-camera-video-fill"></i>
              </div>
              <div>
                <h5 class="fw-bold text-navy mb-1">Automatic Jitsi Meet Interviews &amp; Dual-Role Switching</h5>
                <p class="small text-muted mb-0">One account holds both Employer &amp; Job Seeker profiles. Switch anytime without logging out.</p>
              </div>
            </div>
            <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-navy px-4">Open Sign In</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <footer class="text-center text-muted small py-3 border-top">
    &copy; <?= date('Y') ?> HireSwipe &mdash; Core PHP 8 &amp; MySQL Recruitment Platform
  </footer>
</div>
<?php include __DIR__ . '/components/footer.php'; ?>
