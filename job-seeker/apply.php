<?php
/**
 * Job Seeker Apply Tab (PDF E1-E7)
 * Categories: Invited | Applied | More jobs for you
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$seeker = require_seeker();
$seekerId = (int)$seeker['id'];
$tab = $_GET['tab'] ?? 'invited';
if (!in_array($tab, ['invited', 'applied', 'more'], true)) $tab = 'invited';

$pdo = db();
$invited = [];
$applied = [];

if ($tab === 'invited') {
    $stmt = $pdo->prepare(
        'SELECT inv.*, j.title AS job_title, j.employment_type, j.workplace_type, j.address, j.salary,
                e.company_name, e.logo_path
         FROM invitations inv
         JOIN jobs j ON j.id = inv.job_id
         JOIN employer_profiles e ON e.id = inv.employer_id
         WHERE inv.job_seeker_id = ? AND inv.is_deleted = 0
         ORDER BY FIELD(inv.status, \'pending\', \'accepted\', \'declined\'), inv.created_at DESC'
    );
    $stmt->execute([$seekerId]);
    $invited = $stmt->fetchAll();
} elseif ($tab === 'applied') {
    $stmt = $pdo->prepare(
        'SELECT a.*, j.title AS job_title, j.employment_type, j.workplace_type, j.address, j.salary, j.is_deleted AS job_deleted,
                e.company_name, e.logo_path
         FROM applications a
         JOIN jobs j ON j.id = a.job_id
         JOIN employer_profiles e ON e.id = a.employer_id
         WHERE a.job_seeker_id = ? AND a.applied = 1 AND a.is_deleted = 0
         ORDER BY a.updated_at DESC'
    );
    $stmt->execute([$seekerId]);
    $applied = $stmt->fetchAll();
}

$activeNav = 'apply';
$showAppShell = true;
$pageTitle = 'Apply';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0">
  <div class="hs-page-header mb-3">
    <div>
      <h1 class="hs-page-title">Jobs &amp; Applications</h1>
      <p class="hs-page-subtitle">Respond to invitations, track applications, or search for more opportunities.</p>
    </div>
  </div>

  <!-- Category Buttons (PDF E1) -->
  <div class="hs-pills mb-4">
    <a href="<?= e(url('job-seeker/apply.php?tab=invited')) ?>" class="hs-pill <?= $tab === 'invited' ? 'active' : '' ?>"><i class="bi bi-envelope-open me-1"></i> Invited</a>
    <a href="<?= e(url('job-seeker/apply.php?tab=applied')) ?>" class="hs-pill <?= $tab === 'applied' ? 'active' : '' ?>"><i class="bi bi-check2-square me-1"></i> Applied</a>
    <a href="<?= e(url('job-seeker/apply.php?tab=more')) ?>" class="hs-pill <?= $tab === 'more' ? 'active' : '' ?>"><i class="bi bi-search me-1"></i> More jobs for you</a>
  </div>

  <?php if ($tab === 'invited'): ?>
    <?php if (empty($invited)): ?>
      <div class="hs-card-flat hs-empty"><i class="bi bi-envelope-paper"></i><h6 class="fw-bold text-navy">No data found</h6><p class="small mb-0">Employer invitations will appear here.</p></div>
    <?php else: ?>
      <div class="d-grid gap-3">
        <?php foreach ($invited as $inv): ?>
          <div class="hs-card-flat p-3 p-md-4 invite-card" data-invite-id="<?= (int)$inv['id'] ?>">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
              <div class="d-flex align-items-center gap-3">
                <img src="<?= e(media_url($inv['logo_path'], 'logo')) ?>" class="hs-logo" alt="">
                <div>
                  <h2 class="h6 fw-bold text-navy mb-0"><?= e($inv['job_title']) ?></h2>
                  <div class="small fw-semibold text-secondary"><?= e($inv['company_name']) ?></div>
                  <div class="small text-muted">
                    <?= e($inv['employment_type']) ?> &bull; <?= e($inv['workplace_type']) ?> &bull; <?= e($inv['address']) ?>
                  </div>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2 invite-actions">
                <?php if ($inv['status'] === 'pending'): ?>
                  <button type="button" class="btn btn-sm btn-outline-danger rounded-3 px-3 btn-inv-decline" data-id="<?= (int)$inv['id'] ?>">Decline</button>
                  <button type="button" class="btn btn-sm btn-orange rounded-3 px-3 btn-inv-accept" data-id="<?= (int)$inv['id'] ?>">Accept</button>
                <?php elseif ($inv['status'] === 'accepted'): ?>
                  <span class="badge badge-soft-success rounded-pill px-3 py-2">Accepted</span>
                  <a href="<?= e(url('shared/interviews.php')) ?>" class="btn btn-sm btn-navy">Interview</a>
                <?php else: ?>
                  <span class="badge badge-soft-danger rounded-pill px-3 py-2">Declined</span>
                <?php endif; ?>
              </div>
            </div>
            <?php if (!empty($inv['message'])): ?>
              <div class="mt-3 p-2 px-3 rounded-3 bg-light small text-secondary"><i class="bi bi-chat-left-quote me-2 text-orange"></i><?= e($inv['message']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php elseif ($tab === 'applied'): ?>
    <?php if (empty($applied)): ?>
      <div class="hs-card-flat hs-empty"><i class="bi bi-briefcase"></i><h6 class="fw-bold text-navy">No data found</h6><p class="small mb-2">You haven't applied to any jobs yet.</p><a href="<?= e(url('job-seeker/apply.php?tab=more')) ?>" class="btn btn-orange btn-sm">Browse Jobs</a></div>
    <?php else: ?>
      <div class="d-grid gap-3">
        <?php foreach ($applied as $a): ?>
          <div class="hs-card-flat p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= e(media_url($a['logo_path'], 'logo')) ?>" class="hs-logo" alt="">
              <div>
                <h2 class="h6 fw-bold text-navy mb-0"><?= e($a['job_title']) ?></h2>
                <div class="small text-secondary fw-semibold"><?= e($a['company_name']) ?></div>
                <div class="small text-muted"><?= e($a['employment_type']) ?> &bull; <?= e(format_salary($a['salary'])) ?> &bull; <?= e(time_ago($a['updated_at'])) ?></div>
              </div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <?php if ((int)$a['is_matched'] === 1): ?>
                <span class="badge badge-soft-success rounded-pill px-3 py-2"><i class="bi bi-stars me-1"></i>Matched</span>
                <a href="<?= e(url('shared/interviews.php')) ?>" class="btn btn-sm btn-navy">Join Interview</a>
              <?php else: ?>
                <span class="badge badge-soft-navy rounded-pill px-3 py-2">Applied</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <!-- More Jobs For You — Debounced Keyword Search + Pagination (10 per page) -->
    <div class="hs-card p-3 mb-4">
      <div class="input-group">
        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
        <input type="search" id="jobSearchInput" class="form-control border-start-0" placeholder="Search jobs by title, company, location, or type...">
      </div>
    </div>

    <div id="moreJobsList" class="d-grid gap-3"></div>
    <div id="moreJobsEmpty" class="hs-card-flat hs-empty d-none"><i class="bi bi-search"></i><h6 class="fw-bold text-navy">No data found</h6></div>
    <div class="text-center mt-3">
      <button type="button" id="moreJobsLoadBtn" class="btn btn-outline-navy btn-sm px-4 d-none">Load More Jobs</button>
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const esc = HireSwipe.escapeHtml;

  // Accept / Decline invitations (PDF E2 exact messages)
  document.querySelectorAll('.btn-inv-accept, .btn-inv-decline').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const accept = btn.classList.contains('btn-inv-accept');
      const id = Number(btn.dataset.id);
      const wrap = btn.closest('.invite-actions');
      wrap.querySelectorAll('button').forEach((b) => b.disabled = true);

      const res = await HireSwipe.postJson(HireSwipe.url('api/apply.php'), {
        action: accept ? 'accept_invite' : 'decline_invite',
        invitation_id: id
      });

      if (res.ok) {
        HireSwipe.toast(res.message, accept ? 'success' : 'info');
        if (accept) {
          wrap.innerHTML = `<span class="badge badge-soft-success rounded-pill px-3 py-2">Accepted</span> <a href="${HireSwipe.url('shared/interviews.php')}" class="btn btn-sm btn-navy">Interview</a>`;
        } else {
          wrap.innerHTML = `<span class="badge badge-soft-danger rounded-pill px-3 py-2">Declined</span>`;
        }
      } else {
        HireSwipe.toast(res.message, 'danger');
        wrap.querySelectorAll('button').forEach((b) => b.disabled = false);
      }
    });
  });

  // More jobs for you: Debounced paginated search
  const listEl = document.getElementById('moreJobsList');
  if (listEl) {
    const qInput = document.getElementById('jobSearchInput');
    const emptyEl = document.getElementById('moreJobsEmpty');
    const moreBtn = document.getElementById('moreJobsLoadBtn');
    let page = 1;

    async function loadJobs(reset = true) {
      if (reset) { page = 1; listEl.innerHTML = ''; }
      const params = new URLSearchParams({ q: qInput.value.trim(), page: page });
      const res = await HireSwipe.getJson(HireSwipe.url('api/search-jobs.php?' + params.toString()));
      if (!res.ok) return;

      if (reset && res.items.length === 0) {
        emptyEl.classList.remove('d-none');
        moreBtn.classList.add('d-none');
        return;
      }
      emptyEl.classList.add('d-none');

      res.items.forEach((j) => {
        const card = document.createElement('div');
        card.className = 'hs-card-flat p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3';
        card.innerHTML = `
          <div class="d-flex align-items-center gap-3">
            <img src="${esc(j.logo_url)}" class="hs-logo" alt="${esc(j.company_name)}">
            <div>
              <h2 class="h6 fw-bold text-navy mb-0">${esc(j.title)}</h2>
              <div class="small fw-semibold text-secondary">${esc(j.company_name)} &bull; ${esc(j.industry_name)}</div>
              <div class="small text-muted">
                ${esc(j.employment_type)} &bull; ${esc(j.workplace_type)} &bull; ${j.experience_required}+ yrs &bull;
                <span class="text-orange fw-semibold">${esc(j.salary_fmt)}</span>
              </div>
              <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>${esc(j.address)}</div>
            </div>
          </div>
          <button type="button" class="btn btn-orange btn-sm px-4 btn-apply-job" data-job-id="${j.id}">
            Apply
          </button>`;
        listEl.appendChild(card);
      });

      moreBtn.classList.toggle('d-none', !res.has_more);
    }

    qInput.addEventListener('input', HireSwipe.debounce(() => loadJobs(true), 350));
    moreBtn.addEventListener('click', () => { page++; loadJobs(false); });

    listEl.addEventListener('click', async (e) => {
      const btn = e.target.closest('.btn-apply-job');
      if (!btn) return;
      btn.disabled = true;
      const res = await HireSwipe.postJson(HireSwipe.url('api/apply.php'), {
        action: 'apply',
        job_id: Number(btn.dataset.jobId)
      });
      if (res.ok) {
        if (res.matched) HireSwipe.showMatchModal(res.match_message);
        else HireSwipe.toast(res.message, 'success');
        btn.outerHTML = `<span class="badge badge-soft-success rounded-pill px-3 py-2">Applied</span>`;
      } else {
        HireSwipe.toast(res.message, 'danger');
        btn.disabled = false;
      }
    });

    loadJobs(true);
  }
});
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
