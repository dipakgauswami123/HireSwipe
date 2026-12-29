<?php
/**
 * Shared In-App Notifications List for Current Role (PDF J1)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$role = require_any_profile();
$user = current_user();
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT * FROM notifications
     WHERE user_id = ? AND role = ? AND is_deleted = 0
     ORDER BY created_at DESC LIMIT 50'
);
$stmt->execute([(int)$user['id'], $role]);
$items = $stmt->fetchAll();

// Automatically mark visible items read when visiting notifications page? Keep explicit button + click
$activeNav = 'notifications';
$showAppShell = true;
$pageTitle = 'Notifications';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0" style="max-width:780px;">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="h4 fw-bold text-navy mb-0">Notifications</h1>
      <p class="small text-muted mb-0">Activity updates for your <?= $role === 'employer' ? 'Employer' : 'Job Seeker' ?> profile.</p>
    </div>
    <div class="d-flex gap-2">
      <button type="button" id="markAllReadBtn" class="btn btn-soft-navy btn-sm">
        <i class="bi bi-check2-all me-1"></i> Mark all read
      </button>
      <a href="<?= e(url('shared/notification-settings.php')) ?>" class="btn btn-outline-navy btn-sm">
        <i class="bi bi-sliders me-1"></i> Settings
      </a>
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div class="hs-card-flat hs-empty">
      <i class="bi bi-bell-slash"></i>
      <h6 class="fw-bold text-navy mb-0">No data found</h6>
    </div>
  <?php else: ?>
    <div class="hs-card-flat overflow-hidden" id="notifList">
      <?php foreach ($items as $n): ?>
        <?php
          $icon = match($n['type']) {
              'match_found'         => 'bi-stars text-orange',
              'interview_scheduled' => 'bi-camera-video-fill text-success',
              'invitation'          => 'bi-envelope-heart-fill text-navy',
              'new_applicant'       => 'bi-person-plus-fill text-primary',
              default               => 'bi-bell-fill text-orange',
          };
          $link = !empty($n['related_url']) ? url($n['related_url']) : '#';
        ?>
        <a href="<?= e($link) ?>" class="hs-notif-row <?= (int)$n['is_read'] === 0 ? 'unread' : '' ?>" data-notif-id="<?= (int)$n['id'] ?>">
          <div class="flex-shrink-0">
            <?php if (!empty($n['icon_or_image'])): ?>
              <img src="<?= e(media_url($n['icon_or_image'], 'avatar')) ?>" class="rounded-circle object-fit-cover" width="44" height="44" alt="">
            <?php else: ?>
              <span class="rounded-circle bg-navy-soft d-inline-flex align-items-center justify-content-center" style="width:44px;height:44px;font-size:1.2rem;">
                <i class="bi <?= e($icon) ?>"></i>
              </span>
            <?php endif; ?>
          </div>
          <div class="flex-grow-1 min-w-0">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <div class="fw-bold text-navy small"><?= e($n['title']) ?></div>
              <span class="text-muted flex-shrink-0" style="font-size:.75rem;"><?= e(time_ago($n['created_at'])) ?></span>
            </div>
            <div class="small text-secondary"><?= e($n['message']) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const markBtn = document.getElementById('markAllReadBtn');
  if (markBtn) {
    markBtn.addEventListener('click', async () => {
      const res = await HireSwipe.postJson(HireSwipe.url('api/notifications.php'), { action: 'mark_all_read' });
      if (res.ok) {
        document.querySelectorAll('.hs-notif-row.unread').forEach((r) => r.classList.remove('unread'));
        HireSwipe.updateNotifBadges(0);
        HireSwipe.toast('All notifications marked as read.', 'success');
      }
    });
  }
  document.querySelectorAll('.hs-notif-row[data-notif-id]').forEach((row) => {
    row.addEventListener('click', () => {
      HireSwipe.postJson(HireSwipe.url('api/notifications.php'), {
        action: 'mark_read',
        id: Number(row.dataset.notifId)
      });
    });
  });
});
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
