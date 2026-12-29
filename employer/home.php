<?php
/**
 * Employer Home — Two-Column Candidate Swipe Deck (PDF F1-F5)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$employer = require_employer();
$employerId = (int)$employer['id'];
$pdo = db();

// Live workspace stats from MySQL
$myJobCount = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE employer_id = {$employerId} AND is_deleted = 0")->fetchColumn();
$applicantCount = (int)$pdo->query("SELECT COUNT(*) FROM applications WHERE employer_id = {$employerId} AND applied = 1 AND is_deleted = 0")->fetchColumn();
$interviewCount = (int)$pdo->query("SELECT COUNT(*) FROM interviews WHERE employer_id = {$employerId} AND is_deleted = 0")->fetchColumn();

// Candidates not yet accepted/rejected by this employer, excluding own profile
$sql = "SELECT s.id, s.full_name, s.age, s.address, s.nationality, s.qualification,
               s.experience_years, s.expected_salary, s.employment_type, s.work_type,
               s.about, s.profile_picture_path, s.cv_path, s.cv_original_name,
               GROUP_CONCAT(DISTINCT i.name ORDER BY i.name SEPARATOR ', ') AS industries,
               GROUP_CONCAT(DISTINCT t.title ORDER BY t.sort_order SEPARATOR '||') AS tickets
        FROM job_seeker_profiles s
        LEFT JOIN job_seeker_industries jsi ON jsi.job_seeker_id = s.id
        LEFT JOIN industries i ON i.id = jsi.industry_id
        LEFT JOIN tickets t ON t.job_seeker_id = s.id AND t.is_deleted = 0
        WHERE s.is_deleted = 0
          AND s.user_id <> ?
          AND NOT EXISTS (
              SELECT 1 FROM candidate_swipes cs
              WHERE cs.employer_id = ? AND cs.job_seeker_id = s.id
          )
        GROUP BY s.id
        ORDER BY
          EXISTS (
              SELECT 1 FROM applications a
              JOIN jobs j ON j.id = a.job_id AND j.is_deleted = 0
              WHERE a.employer_id = ? AND a.job_seeker_id = s.id AND a.seeker_interested = 1
          ) DESC,
          s.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([(int)$employer['user_id'], $employerId, $employerId]);
$rows = $stmt->fetchAll();

$candidates = [];
foreach ($rows as $r) {
    $candidates[] = [
        'id'              => (int)$r['id'],
        'full_name'       => $r['full_name'],
        'age'             => (int)$r['age'],
        'address'         => $r['address'],
        'nationality'     => $r['nationality'],
        'qualification'   => $r['qualification'],
        'experience_years'=> (int)$r['experience_years'],
        'salary_fmt'      => format_salary($r['expected_salary']),
        'employment_type' => $r['employment_type'],
        'work_type'       => $r['work_type'] ?: 'Flexible',
        'about'           => $r['about'] ?: '',
        'industries'      => $r['industries'] ?: 'General',
        'tickets'         => $r['tickets'] ? array_values(array_filter(explode('||', $r['tickets']))) : [],
        'avatar_url'      => media_url($r['profile_picture_path'], 'avatar'),
        'cv_url'          => $r['cv_path'] ? url('employer/view-cv.php?seeker_id=' . (int)$r['id']) : null,
        'cv_name'         => $r['cv_original_name'] ?: 'Download CV',
    ];
}

$activeNav = 'home';
$showAppShell = true;
$pageTitle = 'Employer Home';
$extraScripts = ['js/swipe.js'];
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0">
  <div class="hs-page-header">
    <div>
      <h1 class="hs-page-title">Discover Candidates</h1>
      <p class="hs-page-subtitle d-flex align-items-center gap-2 flex-wrap">
        <span>Swipe right to show interest, left to skip</span>
        <span id="swipeCounter" class="badge badge-soft-indigo rounded-pill px-2 py-1"><?= count($candidates) ?> remaining</span>
      </p>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= e(url('employer/search.php')) ?>" class="btn btn-soft-navy btn-sm px-3 py-2">
        <i class="bi bi-search me-1"></i> Search &amp; Manage
      </a>
      <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-orange btn-sm px-3 py-2">
        <i class="bi bi-plus-lg me-1"></i> Post Job
      </a>
    </div>
  </div>

  <div class="row g-4 align-items-start">
    <!-- Left / Main Swipe Stage -->
    <div class="col-lg-7">
      <div class="hs-swipe-stage">
        <div id="swipeDeck" class="hs-swipe-deck"></div>

        <!-- Action Buttons -->
        <div id="swipeActions" class="hs-swipe-actions <?= empty($candidates) ? 'd-none' : '' ?>">
          <button type="button" id="btnSwipeReject" class="hs-action-circle reject" title="Decline (Swipe Left / Left Arrow)" aria-label="Decline candidate">
            <i class="bi bi-x-lg"></i>
          </button>
          <button type="button" id="btnSwipeDetails" class="hs-action-circle info" title="Full Profile & CV" aria-label="View candidate details">
            <i class="bi bi-info-lg"></i>
          </button>
          <button type="button" id="btnSwipeAccept" class="hs-action-circle accept" title="Accept (Swipe Right / Right Arrow)" aria-label="Accept candidate">
            <i class="bi bi-heart-fill"></i>
          </button>
        </div>

        <div id="swipeHint" class="hs-swipe-hint <?= empty($candidates) ? 'd-none' : '' ?>">
          <span class="text-danger"><i class="bi bi-arrow-left me-1"></i>Left to Decline</span>
          <span class="text-muted d-none d-sm-inline">Drag card or arrow keys</span>
          <span class="text-success">Right to Accept<i class="bi bi-arrow-right ms-1"></i></span>
        </div>

        <div id="swipeEmpty" class="hs-card p-4 <?= empty($candidates) ? '' : 'd-none' ?>">
          <div class="hs-empty py-4">
            <i class="bi bi-people"></i>
            <h5 class="fw-bold text-navy mb-1">User not found</h5>
            <p class="small mb-3">You've reviewed all available candidates. Check Search &amp; Manage to view applicants or revisit your posted jobs.</p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
              <a href="<?= e(url('employer/search.php?tab=applied')) ?>" class="btn btn-navy btn-sm px-3">View Applicants</a>
              <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-orange btn-sm px-3">Post a Job</a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Workspace Bento Panel (Desktop) -->
    <div class="col-lg-5 d-none d-lg-grid gap-3">
      <div class="hs-bento-dark p-4">
        <div class="small text-uppercase fw-bold opacity-75 mb-2" style="letter-spacing:.06em;">Hiring Overview</div>
        <div class="h5 fw-bold mb-3"><?= e($employer['company_name']) ?></div>
        <div class="row g-2 text-center">
          <div class="col-4">
            <div class="p-3 rounded-4 bg-white bg-opacity-10">
              <div class="h4 fw-bold mb-0"><?= $myJobCount ?></div>
              <div class="small opacity-75">Active Jobs</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-4 bg-white bg-opacity-10">
              <div class="h4 fw-bold mb-0"><?= $applicantCount ?></div>
              <div class="small opacity-75">Applicants</div>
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
        <h6 class="fw-bold text-navy mb-3"><i class="bi bi-lightning-charge-fill text-orange me-2"></i>Quick Actions</h6>
        <div class="d-grid gap-2">
          <a href="<?= e(url('employer/search.php?tab=people')) ?>" class="btn btn-soft-navy text-start d-flex justify-content-between align-items-center">
            <span><i class="bi bi-people me-2"></i>Search &amp; Invite Talent</span>
            <i class="bi bi-arrow-right"></i>
          </a>
          <a href="<?= e(url('employer/search.php?tab=applied')) ?>" class="btn btn-soft-navy text-start d-flex justify-content-between align-items-center">
            <span><i class="bi bi-inbox me-2"></i>Review Applicants</span>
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

<!-- Candidate Full Profile Modal -->
<div class="modal fade" id="candidateDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content rounded-4 border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-navy">Candidate Profile</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="candidateDetailBody"></div>
    </div>
  </div>
</div>

<script>
const CANDIDATES = <?= json_encode($candidates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

document.addEventListener('DOMContentLoaded', () => {
  const esc = HireSwipe.escapeHtml;

  function openDetails(c) {
    const ticketsHtml = c.tickets.length
      ? c.tickets.map((t) => `<span class="badge badge-soft-navy rounded-pill me-1 mb-1 px-2 py-1">${esc(t)}</span>`).join('')
      : '<span class="text-muted small">None listed</span>';

    document.getElementById('candidateDetailBody').innerHTML = `
      <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
        <img src="${esc(c.avatar_url)}" class="hs-avatar hs-avatar-lg" alt="${esc(c.full_name)}">
        <div>
          <h4 class="fw-bold text-navy mb-0">${esc(c.full_name)}, ${c.age}</h4>
          <div class="text-muted small">${esc(c.qualification)}</div>
          <div class="text-orange fw-bold small mt-1">${esc(c.salary_fmt)} / yr &bull; ${esc(c.employment_type)}</div>
        </div>
      </div>
      <div class="hs-spec-grid mb-3">
        <div class="hs-spec-tile"><div class="hs-spec-label">Experience</div><div class="hs-spec-val">${c.experience_years} years</div></div>
        <div class="hs-spec-tile"><div class="hs-spec-label">Nationality</div><div class="hs-spec-val">${esc(c.nationality)}</div></div>
        <div class="hs-spec-tile"><div class="hs-spec-label">Work Type</div><div class="hs-spec-val">${esc(c.work_type)}</div></div>
        <div class="hs-spec-tile"><div class="hs-spec-label">Location</div><div class="hs-spec-val">${esc(c.address)}</div></div>
      </div>
      <div class="mb-3"><div class="fw-bold small text-navy mb-1">Industries</div><div class="small text-secondary">${esc(c.industries)}</div></div>
      <div class="mb-3"><div class="fw-bold small text-navy mb-1">Tickets &amp; Licences</div><div>${ticketsHtml}</div></div>
      ${c.about ? `<div class="mb-3"><div class="fw-bold small text-navy mb-1">About</div><p class="small text-secondary mb-0">${esc(c.about)}</p></div>` : ''}
      ${c.cv_url ? `<a href="${esc(c.cv_url)}" class="btn btn-navy w-100 mt-2"><i class="bi bi-file-earmark-pdf-fill me-2"></i>Download CV (${esc(c.cv_name)})</a>` : ''}
    `;
    new bootstrap.Modal(document.getElementById('candidateDetailModal')).show();
  }

  initSwipeDeck({
    items: CANDIDATES,
    role: 'employer',
    endpoint: HireSwipe.url('api/swipe.php'),
    onDetails: openDetails,
    renderCard: (c) => `
      <div class="hs-swipe-stamp like">ACCEPT</div>
      <div class="hs-swipe-stamp nope">DECLINE</div>
      <div class="hs-swipe-hero d-flex align-items-center gap-3">
        <img src="${esc(c.avatar_url)}" alt="${esc(c.full_name)}" class="hs-avatar hs-avatar-lg flex-shrink-0" style="border:3px solid #6366F1;">
        <div class="min-w-0">
          <span class="badge rounded-pill bg-white bg-opacity-10 text-white mb-1">${esc(c.work_type)}</span>
          <h2 class="h4 fw-bold mb-0 text-truncate">${esc(c.full_name)}, ${c.age}</h2>
          <div class="small opacity-75 text-truncate">${esc(c.qualification)}</div>
        </div>
      </div>
      <div class="p-4">
        <div class="hs-spec-grid mb-3">
          <div class="hs-spec-tile"><div class="hs-spec-label">Salary</div><div class="hs-spec-val text-success">${esc(c.salary_fmt)}</div></div>
          <div class="hs-spec-tile"><div class="hs-spec-label">Experience</div><div class="hs-spec-val">${c.experience_years} yrs</div></div>
          <div class="hs-spec-tile"><div class="hs-spec-label">Type</div><div class="hs-spec-val">${esc(c.employment_type)}</div></div>
          <div class="hs-spec-tile"><div class="hs-spec-label">Location</div><div class="hs-spec-val text-truncate">${esc(c.address)}</div></div>
        </div>
        <div class="small mb-2 text-secondary"><i class="bi bi-building text-orange me-2"></i><strong class="text-navy">Industry:</strong> ${esc(c.industries)}</div>
        ${c.tickets.length ? `<div class="mt-2 pt-2 border-top">${c.tickets.slice(0,3).map(t => `<span class="badge badge-soft-navy rounded-pill me-1 mb-1">${esc(t)}</span>`).join('')}</div>` : ''}
        <div class="mt-3 pt-2 border-top text-center">
          <button type="button" class="btn btn-sm btn-soft-navy px-3 btn-card-details">
            <i class="bi bi-file-earmark-person me-1"></i> View Full Profile &amp; CV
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
