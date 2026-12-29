<?php
/**
 * Shared Interviews Schedule Page (PDF I1-I4)
 * Displays scheduled interviews with unique Jitsi Meet room links for both roles.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$role = require_any_profile();
$user = current_user();
$pdo = db();

if ($role === 'employer') {
    $emp = current_employer_profile((int)$user['id']);
    $stmt = $pdo->prepare(
        'SELECT iv.*, j.title AS job_title, j.employment_type, j.workplace_type,
                s.full_name AS other_name, s.qualification AS other_sub, s.profile_picture_path AS other_pic
         FROM interviews iv
         JOIN jobs j ON j.id = iv.job_id
         JOIN job_seeker_profiles s ON s.id = iv.job_seeker_id
         WHERE iv.employer_id = ? AND iv.is_deleted = 0
         ORDER BY iv.created_at DESC'
    );
    $stmt->execute([(int)$emp['id']]);
    $interviews = $stmt->fetchAll();
    $picType = 'avatar';
} else {
    $js = current_seeker_profile((int)$user['id']);
    $stmt = $pdo->prepare(
        'SELECT iv.*, j.title AS job_title, j.employment_type, j.workplace_type,
                e.company_name AS other_name, e.position AS other_sub, e.logo_path AS other_pic
         FROM interviews iv
         JOIN jobs j ON j.id = iv.job_id
         JOIN employer_profiles e ON e.id = iv.employer_id
         WHERE iv.job_seeker_id = ? AND iv.is_deleted = 0
         ORDER BY iv.created_at DESC'
    );
    $stmt->execute([(int)$js['id']]);
    $interviews = $stmt->fetchAll();
    $picType = 'logo';
}

$activeNav = 'interview';
$showAppShell = true;
$pageTitle = 'Interviews';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0">
  <div class="hs-page-header">
    <div>
      <h1 class="hs-page-title">Schedule</h1>
      <p class="hs-page-subtitle">Interviews created from mutual matches and accepted invitations. Join anytime via Jitsi Meet.</p>
    </div>
  </div>

  <?php if (empty($interviews)): ?>
    <div class="hs-card-flat hs-empty">
      <i class="bi bi-camera-video"></i>
      <h5 class="fw-bold text-navy mb-1">No data found</h5>
      <p class="small mb-3">When both sides show interest or an invitation is accepted, your interview video link appears here.</p>
      <a href="<?= e($role === 'employer' ? url('employer/home.php') : url('job-seeker/home.php')) ?>" class="btn btn-orange btn-sm px-4">Start Swiping</a>
    </div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($interviews as $iv): ?>
        <div class="col-md-6">
          <div class="hs-card p-4 h-100 d-flex flex-column justify-content-between gap-3">
            <div>
              <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex align-items-center gap-3 min-w-0">
                  <img src="<?= e(media_url($iv['other_pic'], $picType)) ?>"
                       class="<?= $picType === 'logo' ? 'hs-logo' : 'hs-avatar' ?> flex-shrink-0" alt="<?= e($iv['other_name']) ?>">
                  <div class="min-w-0">
                    <h2 class="h6 fw-bold text-navy mb-0 text-truncate"><?= e($iv['other_name']) ?></h2>
                    <div class="small fw-semibold text-secondary text-truncate"><?= e($iv['job_title']) ?></div>
                  </div>
                </div>
                <span class="badge rounded-pill flex-shrink-0 <?= $iv['source'] === 'match' ? 'badge-soft-indigo' : 'badge-soft-success' ?>">
                  <?= $iv['source'] === 'match' ? 'Mutual Match' : 'Invitation' ?>
                </span>
              </div>
              <div class="hs-spec-grid mb-2">
                <div class="hs-spec-tile">
                  <div class="hs-spec-label">Workplace</div>
                  <div class="hs-spec-val"><?= e($iv['workplace_type']) ?></div>
                </div>
                <div class="hs-spec-tile">
                  <div class="hs-spec-label">Timing</div>
                  <div class="hs-spec-val text-truncate"><?= !empty($iv['scheduled_at']) ? e(date('d M, g:i A', strtotime($iv['scheduled_at']))) : 'Flexible' ?></div>
                </div>
              </div>
              <div class="small text-muted font-monospace text-truncate">
                <i class="bi bi-link-45deg"></i><?= e($iv['meeting_room']) ?>
              </div>
            </div>
            <a href="<?= e($iv['meeting_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-orange w-100">
              <i class="bi bi-camera-video-fill me-2"></i>Join Interview
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
