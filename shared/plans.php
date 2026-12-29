<?php
/**
 * Shared Subscription Plans Page (PDF L1-L3 — No real payments in Phase 1)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$role = require_any_profile();
$user = current_user();
$userId = (int)$user['id'];
$plans = app_config('plans', []);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $selected = (string)($_POST['plan'] ?? '');
    if (!isset($plans[$selected])) {
        flash('danger', 'Please choose a valid plan.');
    } else {
        $p = $plans[$selected];
        $starts = date('Y-m-d H:i:s');
        $ends = date('Y-m-d H:i:s', strtotime($p['duration']));
        $pdo = db();
        $pdo->prepare('UPDATE subscriptions SET status = \'replaced\', updated_at = NOW() WHERE user_id = ? AND status = \'active\'')->execute([$userId]);
        $pdo->prepare(
            'INSERT INTO subscriptions (user_id, plan, price, currency, status, starts_at, ends_at)
             VALUES (?, ?, ?, ?, \'active\', ?, ?)'
        )->execute([$userId, $selected, (float)$p['price'], app_config('currency', 'AUD'), $starts, $ends]);

        flash('success', "{$p['label']} plan selected! Active until " . date('d M Y', strtotime($ends)) . ' (no real payment charged in Phase 1).');
        redirect_to(url('shared/plans.php'));
    }
}

$sub = get_user_subscription($userId);

$activeNav = 'plans';
$showAppShell = true;
$pageTitle = 'Update Plan';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="container-fluid px-0" style="max-width:960px;">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="h4 fw-bold text-navy mb-0">Subscription Plans</h1>
      <p class="small text-muted mb-0">Phase 1 stores your selected plan and dates locally. <strong>No real payment is taken.</strong></p>
    </div>
    <a href="<?= e(url('shared/profile.php')) ?>" class="btn btn-outline-navy btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>

  <?php if ($sub['is_expired']): ?>
    <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-4">
      <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e(__('msg_trial_expired')) ?>
    </div>
  <?php else: ?>
    <div class="hs-card-flat p-3 px-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 bg-navy-soft border-0">
      <div class="small text-navy">
        <i class="bi bi-check-circle-fill text-success me-2"></i>
        Current Plan: <strong class="text-capitalize"><?= e($sub['plan']) ?></strong>
        &bull; Valid until <strong><?= e(date('d M Y', strtotime($sub['ends_at']))) ?></strong>
        (<?= (int)$sub['days_left'] ?> days remaining)
      </div>
      <?php if ($sub['plan'] === 'trial'): ?>
        <span class="badge bg-orange rounded-pill px-3 py-2">14-Day Free Trial</span>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <?php foreach ($plans as $key => $p): ?>
      <?php $isCurrent = ($sub['plan'] === $key && !$sub['is_expired']); ?>
      <div class="col-md-4">
        <div class="hs-plan-card <?= !empty($p['badge']) ? 'featured' : '' ?>">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 class="h5 fw-bold text-navy mb-0"><?= e($p['label']) ?></h2>
            <?php if (!empty($p['badge'])): ?>
              <span class="badge bg-orange rounded-pill"><?= e($p['badge']) ?></span>
            <?php endif; ?>
          </div>
          <div class="mb-3">
            <span class="display-6 fw-bold text-navy">$<?= number_format((float)$p['price'], 0) ?></span>
            <span class="small text-muted"> <?= e(app_config('currency', 'AUD')) ?> / <?= e($p['period_text']) ?></span>
            <div class="text-muted" style="font-size:.75rem;">Placeholder price (TBD by client)</div>
          </div>
          <ul class="list-unstyled small text-secondary d-grid gap-2 mb-4 flex-grow-1">
            <?php foreach ($p['features'] as $feat): ?>
              <li><i class="bi bi-check-circle-fill text-orange me-2"></i><?= e($feat) ?></li>
            <?php endforeach; ?>
          </ul>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="plan" value="<?= e($key) ?>">
            <button type="submit" class="btn <?= !empty($p['badge']) ? 'btn-orange' : 'btn-navy' ?> w-100 py-2" <?= $isCurrent ? 'disabled' : '' ?>>
              <?= $isCurrent ? 'Current Plan' : 'Get Started' ?>
            </button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
