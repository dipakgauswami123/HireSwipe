<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if ($user = current_user()) {
    redirect_to(post_login_redirect((int)$user['id']));
}

$errors = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $oldEmail = $email;

    if ($err = val_email($email)) $errors['email'] = $err;
    if ($pass === '') $errors['password'] = __('err_password');

    if (empty($errors)) {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_deleted = 0 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || empty($user['password_hash']) || !password_verify($pass, $user['password_hash'])) {
            $errors['general'] = __('err_invalid_login');
        } else {
            login_user($user);
            redirect_to(post_login_redirect((int)$user['id']));
        }
    }
}

$googleConfigured = (string)app_config('features.google_client_id', '') !== '';
$pageTitle = 'Sign In';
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
        <i class="bi bi-lightning-charge-fill text-warning me-1"></i> Efficient recruitment processes
      </span>
      <h2 class="display-6 fw-bold mb-3">One login for hiring &amp; getting hired.</h2>
      <p class="opacity-75 mb-4">Browse curated candidate or job cards, send invitations, and launch instant Jitsi video interviews when both sides match.</p>
      <div class="d-grid gap-2 small opacity-75">
        <div><i class="bi bi-check-circle-fill text-success me-2"></i> 14-day free trial included</div>
        <div><i class="bi bi-check-circle-fill text-success me-2"></i> Switch between Employer &amp; Job Seeker anytime</div>
        <div><i class="bi bi-check-circle-fill text-success me-2"></i> Live MySQL-backed matching &amp; notifications</div>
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
        <h1 class="h3 fw-bold text-navy mb-1">Welcome back</h1>
        <p class="small text-muted mb-0">Sign in to your Employer or Job Seeker workspace.</p>
      </div>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger rounded-3 small py-2 mb-3">
          <i class="bi bi-exclamation-circle me-1"></i><?= e($errors['general']) ?>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label class="form-label" for="email">Email Address</label>
          <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                 id="email" name="email" value="<?= e($oldEmail) ?>" placeholder="you@example.com" required>
          <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
        </div>

        <div class="mb-4">
          <label class="form-label" for="password">Password</label>
          <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                 id="password" name="password" placeholder="Enter your password" required>
          <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-orange w-100 py-2 fw-bold">Sign in</button>
      </form>

      <?php if ($googleConfigured): ?>
        <div class="d-flex align-items-center my-3 text-muted small">
          <hr class="flex-grow-1"><span class="px-2">or</span><hr class="flex-grow-1">
        </div>
        <button type="button" class="btn btn-outline-secondary w-100 rounded-pill py-2 small fw-semibold" onclick="HireSwipe.toast('Configure Google OAuth callback URI in Google Cloud Console to complete live sign-in.', 'info')">
          <i class="bi bi-google me-2 text-danger"></i> Continue with Google
        </button>
      <?php endif; ?>

      <div class="d-flex align-items-center justify-content-between mt-3 pt-3 border-top small">
        <a href="<?= e(url('auth/verify-phone.php')) ?>" class="text-muted">
          <i class="bi bi-phone me-1"></i> Phone OTP <span class="badge bg-warning text-dark">Dev</span>
        </a>
        <span class="text-muted">
          New? <a href="<?= e(url('auth/register.php')) ?>" class="text-orange fw-bold">Create account</a>
        </span>
      </div>

      <!-- Localhost Demo Credentials Box -->
      <div class="bg-navy-soft rounded-4 p-3 small mt-3 border">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="fw-bold text-navy"><i class="bi bi-key-fill text-orange me-1"></i> Quick Demo Login</span>
          <code class="text-navy fw-bold bg-white px-2 py-1 rounded border">Password123!</code>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <button type="button" class="btn btn-sm bg-white border rounded-pill text-center w-100 px-2 py-1" onclick="fillDemo('employer@hireswipe.demo')">
              <strong class="text-navy">Employer</strong>
            </button>
          </div>
          <div class="col-6">
            <button type="button" class="btn btn-sm bg-white border rounded-pill text-center w-100 px-2 py-1" onclick="fillDemo('seeker@hireswipe.demo')">
              <strong class="text-orange">Job Seeker</strong>
            </button>
          </div>
          <div class="col-6">
            <button type="button" class="btn btn-sm bg-white border rounded-pill text-center w-100 px-2 py-1" onclick="fillDemo('both@hireswipe.demo')">
              <strong class="text-success">Both Roles</strong>
            </button>
          </div>
          <div class="col-6">
            <button type="button" class="btn btn-sm bg-white border rounded-pill text-center w-100 px-2 py-1" onclick="fillDemo('newuser@hireswipe.demo')">
              <strong class="text-secondary">New User</strong>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
function fillDemo(email) {
  document.getElementById('email').value = email;
  document.getElementById('password').value = 'Password123!';
}
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
