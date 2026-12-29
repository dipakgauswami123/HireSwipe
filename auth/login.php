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
<div class="hs-auth-wrap">
  <div class="hs-auth-card">
    <div class="text-center mb-4">
      <a href="<?= e(url('index.php')) ?>" class="d-inline-block mb-3">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="38">
      </a>
      <h1 class="h4 fw-bold text-navy mb-1">Welcome back</h1>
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

      <button type="submit" class="btn btn-navy w-100 py-2 fw-bold">Sign in</button>
    </form>

    <?php if ($googleConfigured): ?>
      <div class="d-flex align-items-center my-3 text-muted small">
        <hr class="flex-grow-1"><span class="px-2">or</span><hr class="flex-grow-1">
      </div>
      <button type="button" class="btn btn-outline-secondary w-100 rounded-3 py-2 small fw-semibold" onclick="HireSwipe.toast('Configure Google OAuth callback URI in Google Cloud Console to complete live sign-in.', 'info')">
        <i class="bi bi-google me-2 text-danger"></i> Continue with Google
      </button>
    <?php endif; ?>

    <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top small">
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
      <div class="row g-1">
        <div class="col-6">
          <button type="button" class="btn btn-sm bg-white border rounded-3 text-start w-100 px-2 py-1 text-truncate" onclick="fillDemo('employer@hireswipe.demo')">
            <strong class="text-navy">Employer</strong>
          </button>
        </div>
        <div class="col-6">
          <button type="button" class="btn btn-sm bg-white border rounded-3 text-start w-100 px-2 py-1 text-truncate" onclick="fillDemo('seeker@hireswipe.demo')">
            <strong class="text-orange">Job Seeker</strong>
          </button>
        </div>
        <div class="col-6">
          <button type="button" class="btn btn-sm bg-white border rounded-3 text-start w-100 px-2 py-1 text-truncate" onclick="fillDemo('both@hireswipe.demo')">
            <strong class="text-success">Both Roles</strong>
          </button>
        </div>
        <div class="col-6">
          <button type="button" class="btn btn-sm bg-white border rounded-3 text-start w-100 px-2 py-1 text-truncate" onclick="fillDemo('newuser@hireswipe.demo')">
            <strong class="text-secondary">New User</strong>
          </button>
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
