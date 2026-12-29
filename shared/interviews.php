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
<div class="container-fluid px-0" style="max-width:920px;">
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
    <div class="d-grid gap-3">
      <?php foreach ($interviews as $iv): ?>
        <div class="hs-card p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div class="d-flex align-items-center gap-3">
            <img src="<?= e(media_url($iv['other_pic'], $picType)) ?>"
                 class="<?= $picType === 'logo' ? 'hs-logo' : 'hs-avatar' ?>" alt="<?= e($iv['other_name']) ?>">
            <div>
              <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h2 class="h6 fw-bold text-navy mb-0"><?= e($iv['other_name']) ?></h2>
                <span class="badge rounded-pill <?= $iv['source'] === 'match' ? 'badge-soft-orange' : 'badge-soft-navy' ?>">
                  <?= $iv['source'] === 'match' ? 'Mutual Match' : 'Invitation Accepted' ?>
                </span>
              </div>
              <div class="small fw-semibold text-secondary"><?= e($iv['job_title']) ?> &bull; <?= e($iv['workplace_type']) ?></div>
              <div class="small text-muted mt-1">
                <i class="bi bi-clock me-1"></i>
                <?= !empty($iv['scheduled_at']) ? e(date('D, d M Y · g:i A', strtotime($iv['scheduled_at']))) : 'Flexible timing' ?>
              </div>
              <div class="small text-muted font-monospace mt-1 text-truncate" style="max-width:340px;">
                <i class="bi bi-link-45deg"></i><?= e($iv['meeting_room']) ?>
              </div>
            </div>
          </div>

          <div class="d-flex flex-column flex-sm-row gap-2">
            <a href="<?= e($iv['meeting_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-orange px-4">
              <i class="bi bi-camera-video-fill me-2"></i>Join Interview
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
