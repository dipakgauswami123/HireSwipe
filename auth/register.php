<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if ($user = current_user()) {
    redirect_to(post_login_redirect((int)$user['id']));
}

$errors = [];
$old = ['email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email   = trim((string)($_POST['email'] ?? ''));
    $phone   = trim((string)($_POST['phone'] ?? ''));
    $pass    = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    $old['email'] = $email;
    $old['phone'] = $phone;

    if ($err = val_email($email)) $errors['email'] = $err;
    if ($err = val_phone($phone)) $errors['phone'] = $err;
    if ($pass === '' || strlen($pass) < 6) {
        $errors['password'] = $pass === '' ? __('err_password') : 'Password must be at least 6 characters.';
    }
    if ($confirm === '') {
        $errors['confirm_password'] = __('err_confirm_password');
    } elseif ($pass !== $confirm) {
        $errors['confirm_password'] = __('err_password_match');
    }

    if (empty($errors)) {
        $pdo = db();
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $errors['email'] = __('err_email_exists');
        } else {
            try {
                $pdo->beginTransaction();
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $trialDays = (int)app_config('features.trial_days', 14);
                $trialEnds = date('Y-m-d H:i:s', strtotime("+{$trialDays} days"));

                $ins = $pdo->prepare(
                    'INSERT INTO users (email, phone, password_hash, auth_provider, phone_verified, trial_ends_at)
                     VALUES (?, ?, ?, \'password\', 0, ?)'
                );
                $ins->execute([$email, $phone, $hash, $trialEnds]);
                $userId = (int)$pdo->lastInsertId();

                $pdo->prepare('INSERT INTO notification_settings (user_id) VALUES (?)')->execute([$userId]);

                $pdo->prepare(
                    'INSERT INTO subscriptions (user_id, plan, price, currency, status, starts_at, ends_at)
                     VALUES (?, \'trial\', 0.00, ?, \'active\', NOW(), ?)'
                )->execute([$userId, app_config('currency', 'AUD'), $trialEnds]);

                $pdo->commit();

                $uStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
                $uStmt->execute([$userId]);
                $newUser = $uStmt->fetch();
                login_user($newUser);

                flash('success', 'Account created! Your 14-day free trial has started.');
                redirect_to(url('auth/role-select.php'));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('[HireSwipe Register] ' . $e->getMessage());
                $errors['general'] = __('err_generic');
            }
        }
    }
}

$pageTitle = 'Create Account';
include __DIR__ . '/../components/head.php';
?>
<div class="hs-auth-split">
  <!-- Left Brand Showcase -->
  <div class="hs-auth-brand">
    <div>
      <a href="<?= e(url('index.php')) ?>" class="d-inline-flex align-items-center gap-2 bg-white px-3 py-2 rounded-pill">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="28">
      </a>
    </div>
    <div style="max-width:440px;">
      <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3">
        <i class="bi bi-stars text-warning me-1"></i> 14-Day Free Trial
      </span>
      <h2 class="display-6 fw-bold mb-3">Start swiping in under two minutes.</h2>
      <p class="opacity-75 mb-4">Create one account and choose whether you are hiring or looking for work. Add the second role anytime.</p>
      <div class="d-grid gap-2 small opacity-75">
        <div><i class="bi bi-check-circle-fill text-success me-2"></i> Guided step-by-step setup wizard</div>
        <div><i class="bi bi-check-circle-fill text-success me-2"></i> Interactive map location pinning</div>
        <div><i class="bi bi-check-circle-fill text-success me-2"></i> Automatic Jitsi Meet interview rooms</div>
      </div>
    </div>
    <div class="small opacity-50">&copy; <?= date('Y') ?> HireSwipe</div>
  </div>

  <!-- Right Form Panel -->
  <div class="hs-auth-panel">
    <div class="hs-auth-card">
      <div class="d-lg-none text-center mb-4">
        <a href="<?= e(url('index.php')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="36"></a>
      </div>
      <div class="mb-4">
        <h1 class="h3 fw-bold text-navy mb-1">Create your account</h1>
        <p class="small text-muted mb-0">Start your 14-day free trial &mdash; one account for both roles.</p>
      </div>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger rounded-3 small py-2 mb-3"><?= e($errors['general']) ?></div>
      <?php endif; ?>

      <form method="post" novalidate id="registerForm">
        <?= csrf_field() ?>

        <div class="mb-3">
          <label class="form-label" for="email">Email Address</label>
          <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                 id="email" name="email" value="<?= e($old['email']) ?>" placeholder="you@example.com" required>
          <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label" for="phone">Phone Number</label>
          <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                 id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="e.g. 0412345678" required>
          <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                 id="password" name="password" placeholder="At least 6 characters" required>
          <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
        </div>

        <div class="mb-4">
          <label class="form-label" for="confirm_password">Confirm Password</label>
          <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                 id="confirm_password" name="confirm_password" placeholder="Re-enter your password" required>
          <?php if (isset($errors['confirm_password'])): ?><div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-orange w-100 py-2 fw-bold">Create Account</button>
      </form>

      <?php if (app_config('features.test_otp_mode')): ?>
        <div class="text-center mt-3">
          <a href="<?= e(url('auth/verify-phone.php')) ?>" class="small text-navy fw-semibold">
            <i class="bi bi-shield-check me-1"></i>Verify phone with test OTP (Dev)
          </a>
        </div>
      <?php endif; ?>

      <p class="text-center small text-muted mt-3 pt-3 border-top mb-0">
        Already have an account? <a href="<?= e(url('auth/login.php')) ?>" class="text-orange fw-bold">Sign in</a>
      </p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
