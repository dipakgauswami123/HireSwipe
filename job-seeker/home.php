<?php
/**
 * Job Seeker Home — Two-Column Job Swipe Deck (PDF D1-D8)
 * Excludes jobs rejected, already applied to, already swiped, or soft-deleted.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$seeker = require_seeker();
$seekerId = (int)$seeker['id'];
$pdo = db();

// Live workspace stats from MySQL
$pendingInvCount = (int)$pdo->query("SELECT COUNT(*) FROM invitations WHERE job_seeker_id = {$seekerId} AND status = 'pending' AND is_deleted = 0")->fetchColumn();
$appliedCount = (int)$pdo->query("SELECT COUNT(*) FROM applications WHERE job_seeker_id = {$seekerId} AND applied = 1 AND is_deleted = 0")->fetchColumn();
$interviewCount = (int)$pdo->query("SELECT COUNT(*) FROM interviews WHERE job_seeker_id = {$seekerId} AND is_deleted = 0")->fetchColumn();

$sql = "SELECT j.id, j.title, j.description, j.position, j.employment_type, j.job_type,
               j.workplace_type, j.experience_required, j.salary, j.address,
               e.company_name, e.logo_path, i.name AS industry_name
        FROM jobs j
        JOIN employer_profiles e ON e.id = j.employer_id AND e.is_deleted = 0
        JOIN industries i ON i.id = e.industry_id
        WHERE j.is_deleted = 0
          AND e.user_id <> ?
          AND NOT EXISTS (
              SELECT 1 FROM job_swipes js
              WHERE js.job_seeker_id = ? AND js.job_id = j.id
          )
          AND NOT EXISTS (
              SELECT 1 FROM applications a
              WHERE a.job_seeker_id = ? AND a.job_id = j.id AND a.applied = 1 AND a.is_deleted = 0
          )
        ORDER BY j.created_at DESC, j.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([(int)$seeker['user_id'], $seekerId, $seekerId]);
$rows = $stmt->fetchAll();

$jobs = [];
foreach ($rows as $r) {
    $jobs[] = [
        'id'                 => (int)$r['id'],
        'title'              => $r['title'],
        'company_name'       => $r['company_name'],
        'industry_name'      => $r['industry_name'],
        'logo_url'           => media_url($r['logo_path'], 'logo'),
        'employment_type'    => $r['employment_type'],
        'job_type'           => $r['job_type'],
        'workplace_type'     => $r['workplace_type'],
        'experience_required'=> (int)$r['experience_required'],
        'salary_fmt'         => format_salary($r['salary']),
        'address'            => $r['address'],
        'description'        => $r['description'] ?: 'No additional description provided.',
    ];
}

$activeNav = 'home';
$showAppShell = true;
$pageTitle = 'Job Seeker Home';
$extraScripts = ['js/swipe.js'];
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0">
  <div class="hs-page-header">
    <div>
      <h1 class="hs-page-title">Find Your Next Job</h1>
      <p class="hs-page-subtitle d-flex align-items-center gap-2 flex-wrap">
        <span>Swipe right if interested, left to skip</span>
        <span id="swipeCounter" class="badge badge-soft-indigo rounded-pill px-2 py-1"><?= count($jobs) ?> remaining</span>
      </p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= e(url('job-seeker/apply.php?tab=invited')) ?>" class="btn btn-soft-navy btn-sm px-3 py-2">
        <i class="bi bi-envelope-open me-1"></i> Invitations (<?= $pendingInvCount ?>)
      </a>
      <a href="<?= e(url('job-seeker/apply.php?tab=more')) ?>" class="btn btn-orange btn-sm px-3 py-2">
        <i class="bi bi-search me-1"></i> Search Jobs
      </a>
    </div>
  </div>

  <div class="row g-4 align-items-start">
    <!-- Left / Main Swipe Stage -->
    <div class="col-lg-7">
      <div class="hs-swipe-stage">
        <div id="swipeDeck" class="hs-swipe-deck"></div>

        <div id="swipeActions" class="hs-swipe-actions <?= empty($jobs) ? 'd-none' : '' ?>">
          <button type="button" id="btnSwipeReject" class="hs-action-circle reject" title="Decline (Swipe Left / Left Arrow)" aria-label="Decline job">
            <i class="bi bi-x-lg"></i>
          </button>
          <button type="button" id="btnSwipeDetails" class="hs-action-circle info" title="View job details" aria-label="View job details">
            <i class="bi bi-info-lg"></i>
          </button>
          <button type="button" id="btnSwipeAccept" class="hs-action-circle accept" title="Accept (Swipe Right / Right Arrow)" aria-label="Accept job">
            <i class="bi bi-heart-fill"></i>
          </button>
        </div>

        <div id="swipeHint" class="hs-swipe-hint <?= empty($jobs) ? 'd-none' : '' ?>">
          <span class="text-danger"><i class="bi bi-arrow-left me-1"></i>Left to Decline</span>
          <span class="text-muted d-none d-sm-inline">Drag card or arrow keys</span>
          <span class="text-success">Right to Accept<i class="bi bi-arrow-right ms-1"></i></span>
        </div>

        <div id="swipeEmpty" class="hs-card p-4 <?= empty($jobs) ? '' : 'd-none' ?>">
          <div class="hs-empty py-4">
            <i class="bi bi-briefcase"></i>
            <h5 class="fw-bold text-navy mb-1">No data found</h5>
            <p class="small mb-3">You've seen every available job card for now. Check Apply to review invitations or browse More jobs for you.</p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
              <a href="<?= e(url('job-seeker/apply.php?tab=invited')) ?>" class="btn btn-navy btn-sm px-3">View Invitations</a>
              <a href="<?= e(url('job-seeker/apply.php?tab=more')) ?>" class="btn btn-orange btn-sm px-3">More Jobs For You</a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Workspace Bento Panel (Desktop) -->
    <div class="col-lg-5 d-none d-lg-grid gap-3">
      <div class="hs-bento-dark p-4">
        <div class="small text-uppercase fw-bold opacity-75 mb-2" style="letter-spacing:.06em;">Your Activity</div>
        <div class="h5 fw-bold mb-3"><?= e($seeker['full_name']) ?></div>
        <div class="row g-2 text-center">
          <div class="col-4">
            <div class="p-3 rounded-4 bg-white bg-opacity-10">
              <div class="h4 fw-bold mb-0"><?= $pendingInvCount ?></div>
              <div class="small opacity-75">Invites</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-4 bg-white bg-opacity-10">
              <div class="h4 fw-bold mb-0"><?= $appliedCount ?></div>
              <div class="small opacity-75">Applied</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-4 bg-white bg-opacity-10">
              <div class="h4 fw-bold mb-0"><?= $interviewCount ?></div>
              <div class="small opacity-75">Interviews</div>
            </div>
          </div>
        </div>
      </div>

      <div class="hs-card p-4">
        <h6 class="fw-bold text-navy mb-3"><i class="bi bi-compass-fill text-orange me-2"></i>Quick Links</h6>
        <div class="d-grid gap-2">
          <a href="<?= e(url('job-seeker/apply.php?tab=invited')) ?>" class="btn btn-soft-navy text-start d-flex justify-content-between align-items-center">
            <span><i class="bi bi-envelope-open me-2"></i>Employer Invitations</span>
            <i class="bi bi-arrow-right"></i>
          </a>
          <a href="<?= e(url('job-seeker/apply.php?tab=more')) ?>" class="btn btn-soft-navy text-start d-flex justify-content-between align-items-center">
            <span><i class="bi bi-search me-2"></i>Browse More Jobs</span>
            <i class="bi bi-arrow-right"></i>
          </a>
          <a href="<?= e(url('shared/interviews.php')) ?>" class="btn btn-soft-navy text-start d-flex justify-content-between align-items-center">
            <span><i class="bi bi-camera-video me-2"></i>Scheduled Interviews</span>
            <i class="bi bi-arrow-right"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Job Full Details Modal (PDF D7) -->
<div class="modal fade" id="jobDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content rounded-4 border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-navy">Job Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="jobDetailBody"></div>
    </div>
  </div>
</div>

<script>
const JOBS = <?= json_encode($jobs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

document.addEventListener('DOMContentLoaded', () => {
  const esc = HireSwipe.escapeHtml;

  function openDetails(j) {
    document.getElementById('jobDetailBody').innerHTML = `
      <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
        <img src="${esc(j.logo_url)}" class="hs-logo hs-logo-lg" alt="${esc(j.company_name)}">
        <div>
          <h4 class="fw-bold text-navy mb-0">${esc(j.title)}</h4>
          <div class="text-muted small">${esc(j.company_name)} &bull; ${esc(j.industry_name)}</div>
          <div class="text-orange fw-bold small mt-1">${esc(j.salary_fmt)} / yr</div>
        </div>
      </div>
      <div class="hs-spec-grid mb-3">
        <div class="hs-spec-tile"><div class="hs-spec-label">Employment Type</div><div class="hs-spec-val">${esc(j.employment_type)}</div></div>
        <div class="hs-spec-tile"><div class="hs-spec-label">Job Type</div><div class="hs-spec-val">${esc(j.job_type)}</div></div>
        <div class="hs-spec-tile"><div class="hs-spec-label">Workplace</div><div class="hs-spec-val">${esc(j.workplace_type)}</div></div>
        <div class="hs-spec-tile"><div class="hs-spec-label">Experience</div><div class="hs-spec-val">${j.experience_required}+ years</div></div>
      </div>
      <div class="mb-3"><div class="fw-bold small text-navy mb-1">Location</div><div class="small text-secondary"><i class="bi bi-geo-alt-fill text-orange me-1"></i>${esc(j.address)}</div></div>
      <div><div class="fw-bold small text-navy mb-1">Description</div><p class="small text-secondary mb-0">${esc(j.description)}</p></div>
    `;
    new bootstrap.Modal(document.getElementById('jobDetailModal')).show();
  }

  initSwipeDeck({
    items: JOBS,
    role: 'job_seeker',
    endpoint: HireSwipe.url('api/swipe.php'),
    onDetails: openDetails,
    renderCard: (j) => `
      <div class="hs-swipe-stamp like">ACCEPT</div>
      <div class="hs-swipe-stamp nope">DECLINE</div>
      <div class="hs-swipe-hero d-flex align-items-center gap-3">
        <img src="${esc(j.logo_url)}" alt="${esc(j.company_name)}" class="hs-logo hs-logo-lg bg-white p-1 flex-shrink-0">
        <div class="min-w-0">
          <span class="badge rounded-pill bg-white bg-opacity-10 text-white mb-1">${esc(j.workplace_type)}</span>
          <h2 class="h4 fw-bold mb-0">${esc(j.title)}</h2>
          <div class="small opacity-75 text-truncate">${esc(j.company_name)}</div>
        </div>
      </div>
      <div class="p-4">
        <div class="hs-spec-grid mb-3">
          <div class="hs-spec-tile"><div class="hs-spec-label">Salary</div><div class="hs-spec-val text-success">${esc(j.salary_fmt)}</div></div>
          <div class="hs-spec-tile"><div class="hs-spec-label">Experience</div><div class="hs-spec-val">${j.experience_required}+ yrs</div></div>
          <div class="hs-spec-tile"><div class="hs-spec-label">Type</div><div class="hs-spec-val">${esc(j.employment_type)}</div></div>
          <div class="hs-spec-tile"><div class="hs-spec-label">Industry</div><div class="hs-spec-val text-truncate">${esc(j.industry_name)}</div></div>
        </div>
        <div class="small mb-2 text-secondary"><i class="bi bi-geo-alt-fill text-orange me-2"></i>${esc(j.address)}</div>
        <p class="small text-secondary mb-3" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${esc(j.description)}</p>
        <div class="pt-2 border-top text-center">
          <button type="button" class="btn btn-sm btn-soft-navy px-3 btn-card-details">
            <i class="bi bi-info-circle me-1"></i> Full Job Details
          </button>
        </div>
      </div>
    `
  });

  document.getElementById('swipeDeck').addEventListener('click', (e) => {
    if (e.target.closest('.btn-card-details')) {
      document.getElementById('btnSwipeDetails').click();
    }
  });
});
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
