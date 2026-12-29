<?php
/**
 * Shared Notification Center — Persistent On/Off Switches (PDF J2, J4)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$role = require_any_profile();
$user = current_user();
$userId = (int)$user['id'];
$pdo = db();

$pdo->prepare('INSERT IGNORE INTO notification_settings (user_id) VALUES (?)')->execute([$userId]);
$stmt = $pdo->prepare('SELECT * FROM notification_settings WHERE user_id = ? LIMIT 1');
$stmt->execute([$userId]);
$s = $stmt->fetch();

$seekerToggles = [
    ['js_relevant_jobs',                'Relevant job notifications',       'Alerts when new jobs match your industries.'],
    ['js_match_found',                  'Match found',                      'Notify immediately on mutual interest matches.'],
    ['js_invitations',                  'Invitation notifications',         'When an employer invites you to a job.'],
    ['js_meetings',                     'Meeting notifications',            'When an interview room is created.'],
    ['js_meeting_reminders',            'Meeting reminders',                'Upcoming video interview reminders.'],
    ['js_pending_invitation_reminders', 'Pending invitation reminders',     'Reminders for unanswered job invitations.'],
];
$employerToggles = [
    ['emp_new_applicant',               'Someone applied to my job',        'Alerts when a candidate applies or shows interest.'],
    ['emp_match_found',                 'Match found',                      'Notify immediately on mutual interest matches.'],
    ['emp_meetings',                    'Meeting notifications',            'When an interview room is created.'],
    ['emp_meeting_reminders',           'Meeting reminders',                'Upcoming video interview reminders.'],
    ['emp_pending_applicant_reminders', 'Pending applicants reminders',     'Reminders to review waiting applicants.'],
];
$commonToggles = [
    ['promotional',  'Promotional notifications', 'Product tips, news, and feature highlights.'],
    ['plan_renewal', 'Plan renewal reminders',    'Trial expiration and subscription reminders.'],
];

$roleToggles = ($role === 'employer') ? $employerToggles : $seekerToggles;

$activeNav = 'profile';
$showAppShell = true;
$pageTitle = 'Notification Center';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0" style="max-width:740px;">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <div>
      <h1 class="h4 fw-bold text-navy mb-0">Notification Center</h1>
      <p class="small text-muted mb-0">Changes save automatically and persist across sign-outs.</p>
    </div>
    <a href="<?= e(url('shared/profile.php')) ?>" class="btn btn-outline-navy btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>

  <!-- Master Switch (PDF J4) -->
  <div class="hs-card-flat p-4 mb-3 border-2" style="border-color:var(--hs-navy-soft)!important;">
    <div class="d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="fw-bold text-navy"><i class="bi bi-bell-fill text-orange me-2"></i>All Push Notifications</div>
        <div class="small text-muted">Master switch to enable or mute all HireSwipe notifications.</div>
      </div>
      <div class="form-check form-switch m-0">
        <input class="form-check-input notif-toggle" style="width:3rem;height:1.55rem;" type="checkbox" role="switch"
               id="masterSwitch" data-key="master_enabled" <?= (int)$s['master_enabled'] === 1 ? 'checked' : '' ?>>
      </div>
    </div>
  </div>

  <!-- Role-specific switches -->
  <div class="hs-card-flat p-4 mb-3" id="subSwitchesWrap">
    <h2 class="h6 fw-bold text-navy mb-3">
      <?= $role === 'employer' ? 'Employer Notifications' : 'Job Seeker Notifications' ?>
    </h2>
    <div class="d-grid gap-3">
      <?php foreach ($roleToggles as [$key, $label, $desc]): ?>
        <div class="d-flex align-items-center justify-content-between gap-3 pb-2 border-bottom">
          <div>
            <div class="fw-semibold text-navy small"><?= e($label) ?></div>
            <div class="text-muted" style="font-size:.8rem;"><?= e($desc) ?></div>
          </div>
          <div class="form-check form-switch m-0">
            <input class="form-check-input notif-toggle" style="width:2.6rem;height:1.35rem;" type="checkbox" role="switch"
                   data-key="<?= e($key) ?>" <?= (int)$s[$key] === 1 ? 'checked' : '' ?>>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <h2 class="h6 fw-bold text-navy mt-4 mb-3">General &amp; Account</h2>
    <div class="d-grid gap-3">
      <?php foreach ($commonToggles as [$key, $label, $desc]): ?>
        <div class="d-flex align-items-center justify-content-between gap-3">
          <div>
            <div class="fw-semibold text-navy small"><?= e($label) ?></div>
            <div class="text-muted" style="font-size:.8rem;"><?= e($desc) ?></div>
          </div>
          <div class="form-check form-switch m-0">
            <input class="form-check-input notif-toggle" style="width:2.6rem;height:1.35rem;" type="checkbox" role="switch"
                   data-key="<?= e($key) ?>" <?= (int)$s[$key] === 1 ? 'checked' : '' ?>>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const master = document.getElementById('masterSwitch');
  const wrap = document.getElementById('subSwitchesWrap');

  function syncMasterUi() {
    if (wrap && master) {
      wrap.style.opacity = master.checked ? '1' : '0.55';
    }
  }
  syncMasterUi();

  document.querySelectorAll('.notif-toggle').forEach((sw) => {
    sw.addEventListener('change', async () => {
      const res = await HireSwipe.postJson(HireSwipe.url('api/notifications.php'), {
        action: 'toggle_setting',
        key: sw.dataset.key,
        value: sw.checked ? 1 : 0
      });
      if (res.ok) {
        HireSwipe.toast('Setting saved.', 'success');
        if (sw.dataset.key === 'master_enabled') syncMasterUi();
      } else {
        sw.checked = !sw.checked;
        HireSwipe.toast(res.message || 'Could not save setting.', 'danger');
      }
    });
  });
});
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
