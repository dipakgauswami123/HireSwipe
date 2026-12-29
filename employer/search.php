<?php
/**
 * Employer Search & Manage Page (PDF H1-H8)
 * Categories: People | Job | Invited | Applied
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$employer = require_employer();
$employerId = (int)$employer['id'];
$tab = $_GET['tab'] ?? 'people';
if (!in_array($tab, ['people', 'job', 'invited', 'applied'], true)) $tab = 'people';

$pdo = db();
$industries = get_industries();

// Employer's active jobs (used for Job tab + Invite job picker!)
$jobsStmt = $pdo->prepare('SELECT * FROM jobs WHERE employer_id = ? AND is_deleted = 0 ORDER BY created_at DESC, id DESC');
$jobsStmt->execute([$employerId]);
$myJobs = $jobsStmt->fetchAll();

// Invited list
$invitedList = [];
if ($tab === 'invited') {
    $invStmt = $pdo->prepare(
        'SELECT inv.*, s.full_name, s.qualification, s.profile_picture_path, s.experience_years,
                j.title AS job_title
         FROM invitations inv
         JOIN job_seeker_profiles s ON s.id = inv.job_seeker_id
         JOIN jobs j ON j.id = inv.job_id
         WHERE inv.employer_id = ? AND inv.is_deleted = 0
         ORDER BY inv.created_at DESC'
    );
    $invStmt->execute([$employerId]);
    $invitedList = $invStmt->fetchAll();
}

// Applicants list
$appliedList = [];
if ($tab === 'applied') {
    $appStmt = $pdo->prepare(
        'SELECT a.*, s.full_name, s.age, s.qualification, s.experience_years, s.expected_salary,
                s.profile_picture_path, s.cv_path, j.title AS job_title
         FROM applications a
         JOIN job_seeker_profiles s ON s.id = a.job_seeker_id
         JOIN jobs j ON j.id = a.job_id
         WHERE a.employer_id = ? AND a.applied = 1 AND a.is_deleted = 0
         ORDER BY a.updated_at DESC'
    );
    $appStmt->execute([$employerId]);
    $appliedList = $appStmt->fetchAll();
}

$activeNav = 'search';
$showAppShell = true;
$pageTitle = 'Search & Manage';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0">
  <div class="hs-page-header">
    <div>
      <h1 class="hs-page-title">Search &amp; Manage</h1>
      <p class="hs-page-subtitle">Find candidates, manage posted jobs, track invitations, and review applicants.</p>
    </div>
    <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-orange btn-sm px-3 py-2">
      <i class="bi bi-plus-lg me-1"></i> Post Job
    </a>
  </div>

  <!-- Category Buttons (PDF H1) -->
  <div class="hs-pills mb-4">
    <a href="<?= e(url('employer/search.php?tab=people')) ?>" class="hs-pill <?= $tab === 'people' ? 'active' : '' ?>"><i class="bi bi-people me-1"></i> People</a>
    <a href="<?= e(url('employer/search.php?tab=job')) ?>" class="hs-pill <?= $tab === 'job' ? 'active' : '' ?>"><i class="bi bi-briefcase me-1"></i> Job (<?= count($myJobs) ?>)</a>
    <a href="<?= e(url('employer/search.php?tab=invited')) ?>" class="hs-pill <?= $tab === 'invited' ? 'active' : '' ?>"><i class="bi bi-send me-1"></i> Invited</a>
    <a href="<?= e(url('employer/search.php?tab=applied')) ?>" class="hs-pill <?= $tab === 'applied' ? 'active' : '' ?>"><i class="bi bi-inbox me-1"></i> Applied</a>
  </div>

  <?php if ($tab === 'people'): ?>
    <!-- Search & Filter Bar (PDF H2, H8) -->
    <div class="hs-card p-3 mb-4">
      <div class="row g-2">
        <div class="col-md-4">
          <div class="input-group">
            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
            <input type="search" id="peopleQ" class="form-control border-start-0" placeholder="Search candidates by name...">
          </div>
        </div>
        <div class="col-md-3">
          <select id="peopleIndustry" class="form-select">
            <option value="">All Industries</option>
            <?php foreach ($industries as $ind): ?>
              <option value="<?= (int)$ind['id'] ?>"><?= e($ind['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <input type="number" id="peopleMinExp" class="form-control" min="0" placeholder="Min yrs exp">
        </div>
        <div class="col-md-3">
          <input type="text" id="peopleLoc" class="form-control" placeholder="City / Suburb...">
        </div>
      </div>
    </div>

    <div id="peopleResults" class="d-grid gap-3"></div>
    <div id="peopleEmpty" class="hs-card-flat hs-empty d-none">
      <i class="bi bi-search"></i>
      <h6 class="fw-bold text-navy mb-0">No data found</h6>
    </div>
    <div class="text-center mt-3">
      <button type="button" id="peopleLoadMore" class="btn btn-outline-navy btn-sm px-4 d-none">Load More</button>
    </div>

  <?php elseif ($tab === 'job'): ?>
    <?php if (empty($myJobs)): ?>
      <div class="hs-card-flat hs-empty">
        <i class="bi bi-briefcase"></i>
        <h6 class="fw-bold text-navy mb-2">No data found</h6>
        <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-orange btn-sm">Post Your First Job</a>
      </div>
    <?php else: ?>
      <div class="d-grid gap-3">
        <?php foreach ($myJobs as $j): ?>
          <div class="hs-card-flat p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
              <h2 class="h6 fw-bold text-navy mb-1"><?= e($j['title']) ?></h2>
              <div class="d-flex flex-wrap gap-2 small text-muted">
                <span><i class="bi bi-briefcase me-1"></i><?= e($j['job_type']) ?></span>
                <span><i class="bi bi-laptop me-1"></i><?= e($j['workplace_type']) ?></span>
                <span><i class="bi bi-award me-1"></i><?= (int)$j['experience_required'] ?>+ yrs</span>
                <span class="text-orange fw-semibold"><?= e(format_salary($j['salary'])) ?></span>
              </div>
              <div class="small text-muted mt-1"><i class="bi bi-geo-alt me-1"></i><?= e($j['address']) ?></div>
            </div>
            <div class="d-flex gap-2">
              <a href="<?= e(url('employer/edit-job.php?id=' . (int)$j['id'])) ?>" class="btn btn-soft-navy btn-sm px-3">
                <i class="bi bi-pencil-square me-1"></i> Edit
              </a>
              <form method="post" action="<?= e(url('api/delete-job.php')) ?>"
                    data-confirm="<?= e(__('msg_job_delete_confirm')) ?>" data-confirm-title="Delete Job" data-confirm-ok="Delete">
                <?= csrf_field() ?>
                <input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm px-3 rounded-3">
                  <i class="bi bi-trash3 me-1"></i> Delete
                </button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php elseif ($tab === 'invited'): ?>
    <?php if (empty($invitedList)): ?>
      <div class="hs-card-flat hs-empty"><i class="bi bi-send"></i><h6 class="fw-bold text-navy">No data found</h6></div>
    <?php else: ?>
      <div class="d-grid gap-3">
        <?php foreach ($invitedList as $inv): ?>
          <?php
            $statusBadge = match($inv['status']) {
                'accepted' => 'badge-soft-success',
                'declined' => 'badge-soft-danger',
                default    => 'badge-soft-orange',
            };
          ?>
          <div class="hs-card-flat p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= e(media_url($inv['profile_picture_path'], 'avatar')) ?>" class="hs-avatar" alt="">
              <div>
                <div class="fw-bold text-navy"><?= e($inv['full_name']) ?></div>
                <div class="small text-muted">Job: <strong><?= e($inv['job_title']) ?></strong> &bull; <?= (int)$inv['experience_years'] ?> yrs exp</div>
                <div class="small text-muted">Sent <?= e(time_ago($inv['created_at'])) ?></div>
              </div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge rounded-pill px-3 py-2 text-capitalize <?= $statusBadge ?>"><?= e($inv['status']) ?></span>
              <?php if ($inv['status'] === 'accepted'): ?>
                <a href="<?= e(url('shared/interviews.php')) ?>" class="btn btn-sm btn-navy">Interview</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php elseif ($tab === 'applied'): ?>
    <?php if (empty($appliedList)): ?>
      <div class="hs-card-flat hs-empty"><i class="bi bi-inbox"></i><h6 class="fw-bold text-navy">No data found</h6></div>
    <?php else: ?>
      <div class="d-grid gap-3">
        <?php foreach ($appliedList as $app): ?>
          <div class="hs-card-flat p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= e(media_url($app['profile_picture_path'], 'avatar')) ?>" class="hs-avatar" alt="">
              <div>
                <div class="fw-bold text-navy"><?= e($app['full_name']) ?>, <?= (int)$app['age'] ?></div>
                <div class="small text-muted">Applied for: <strong class="text-navy"><?= e($app['job_title']) ?></strong></div>
                <div class="small text-muted"><?= e($app['qualification']) ?> &bull; <?= (int)$app['experience_years'] ?> yrs &bull; <?= e(format_salary($app['expected_salary'])) ?></div>
              </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <?php if (!empty($app['cv_path'])): ?>
                <a href="<?= e(url('employer/view-cv.php?seeker_id=' . (int)$app['job_seeker_id'])) ?>" class="btn btn-sm btn-soft-navy">
                  <i class="bi bi-download me-1"></i> CV
                </a>
              <?php endif; ?>
              <?php if ((int)$app['is_matched'] === 1): ?>
                <span class="badge badge-soft-success rounded-pill px-3 py-2"><i class="bi bi-check-circle me-1"></i>Matched</span>
                <a href="<?= e(url('shared/interviews.php')) ?>" class="btn btn-sm btn-navy">Interview</a>
              <?php else: ?>
                <button type="button" class="btn btn-sm btn-orange btn-show-interest" data-app-id="<?= (int)$app['id'] ?>">
                  <i class="bi bi-heart-fill me-1"></i> Show Interest
                </button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- Invite Candidate Modal (PDF H3, H7) -->
<div class="modal fade" id="inviteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-navy">Invite Candidate</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="inviteForm">
        <div class="modal-body">
          <p class="small text-muted mb-3">Inviting <strong id="inviteCandidateName" class="text-navy"></strong> to one of your jobs.</p>
          <input type="hidden" id="inviteSeekerId">
          <?php if (empty($myJobs)): ?>
            <div class="alert alert-warning small">Please post a job first before inviting candidates.</div>
          <?php else: ?>
            <div class="mb-3">
              <label class="form-label" for="inviteJobId">Select Job <span class="text-danger">*</span></label>
              <select class="form-select" id="inviteJobId" required>
                <?php foreach ($myJobs as $mj): ?>
                  <option value="<?= (int)$mj['id'] ?>"><?= e($mj['title']) ?> (<?= e($mj['workplace_type']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label" for="inviteMessage">Short Message <span class="text-muted fw-normal">(optional)</span></label>
              <textarea class="form-control" id="inviteMessage" rows="3" maxlength="500" placeholder="Hi! We think you'd be a great fit for this role..."></textarea>
            </div>
          <?php endif; ?>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
          <?php if (!empty($myJobs)): ?>
            <button type="submit" class="btn btn-orange rounded-3 px-4"><i class="bi bi-send-fill me-1"></i> Send Invitation</button>
          <?php else: ?>
            <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-orange rounded-3">Post a Job</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const esc = HireSwipe.escapeHtml;

  // Applied tab: Show Interest
  document.querySelectorAll('.btn-show-interest').forEach((btn) => {
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      const res = await HireSwipe.postJson(HireSwipe.url('api/show-interest.php'), {
        application_id: Number(btn.dataset.appId)
      });
      if (res.ok) {
        HireSwipe.showMatchModal(res.match_message);
        btn.outerHTML = `<span class="badge badge-soft-success rounded-pill px-3 py-2"><i class="bi bi-check-circle me-1"></i>Matched</span>`;
      } else {
        HireSwipe.toast(res.message || 'Could not update.', 'danger');
        btn.disabled = false;
      }
    });
  });

  // People tab: Debounced paginated search
  const resultsBox = document.getElementById('peopleResults');
  if (resultsBox) {
    const qIn = document.getElementById('peopleQ');
    const indIn = document.getElementById('peopleIndustry');
    const expIn = document.getElementById('peopleMinExp');
    const locIn = document.getElementById('peopleLoc');
    const emptyEl = document.getElementById('peopleEmpty');
    const moreBtn = document.getElementById('peopleLoadMore');
    let page = 1;

    async function loadPeople(reset = true) {
      if (reset) { page = 1; resultsBox.innerHTML = ''; }
      const params = new URLSearchParams({
        q: qIn.value.trim(),
        industry_id: indIn.value,
        min_exp: expIn.value,
        location: locIn.value.trim(),
        page: page
      });
      const res = await HireSwipe.getJson(HireSwipe.url('api/search-people.php?' + params.toString()));
      if (!res.ok) return;

      if (reset && res.items.length === 0) {
        emptyEl.classList.remove('d-none');
        moreBtn.classList.add('d-none');
        return;
      }
      emptyEl.classList.add('d-none');

      res.items.forEach((p) => {
        const div = document.createElement('div');
        div.className = 'hs-card-flat p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3';
        div.innerHTML = `
          <div class="d-flex align-items-center gap-3 min-w-0">
            <img src="${esc(p.avatar_url)}" class="hs-avatar flex-shrink-0" alt="${esc(p.full_name)}">
            <div class="min-w-0">
              <div class="fw-bold text-navy">${esc(p.full_name)}, ${p.age}</div>
              <div class="small text-muted">${esc(p.qualification)} &bull; ${p.experience_years} yrs &bull; ${esc(p.salary_fmt)}</div>
              <div class="small text-muted text-truncate"><i class="bi bi-geo-alt me-1"></i>${esc(p.address)} ${p.industries ? '&bull; ' + esc(p.industries) : ''}</div>
            </div>
          </div>
          <div class="d-flex gap-2 flex-shrink-0">
            ${p.cv_url ? `<a href="${esc(p.cv_url)}" class="btn btn-sm btn-soft-navy"><i class="bi bi-download me-1"></i>CV</a>` : ''}
            <button type="button" class="btn btn-sm btn-orange btn-invite" data-id="${p.id}" data-name="${esc(p.full_name)}">
              <i class="bi bi-send me-1"></i> Invite
            </button>
          </div>`;
        resultsBox.appendChild(div);
      });

      moreBtn.classList.toggle('d-none', !res.has_more);
    }

    const debounced = HireSwipe.debounce(() => loadPeople(true), 350);
    qIn.addEventListener('input', debounced);
    indIn.addEventListener('change', () => loadPeople(true));
    expIn.addEventListener('input', debounced);
    locIn.addEventListener('input', debounced);
    moreBtn.addEventListener('click', () => { page++; loadPeople(false); });

    resultsBox.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn-invite');
      if (!btn) return;
      document.getElementById('inviteSeekerId').value = btn.dataset.id;
      document.getElementById('inviteCandidateName').textContent = btn.dataset.name;
      document.getElementById('inviteMessage').value = '';
      new bootstrap.Modal(document.getElementById('inviteModal')).show();
    });

    const inviteForm = document.getElementById('inviteForm');
    if (inviteForm) {
      inviteForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const res = await HireSwipe.postJson(HireSwipe.url('api/invite.php'), {
          job_seeker_id: Number(document.getElementById('inviteSeekerId').value),
          job_id: Number(document.getElementById('inviteJobId').value),
          message: document.getElementById('inviteMessage').value.trim()
        });
        if (res.ok) {
          HireSwipe.toast(res.message, 'success');
          bootstrap.Modal.getInstance(document.getElementById('inviteModal')).hide();
        } else {
          HireSwipe.toast(res.message, 'danger');
        }
      });
    }

    loadPeople(true);
  }
});
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
