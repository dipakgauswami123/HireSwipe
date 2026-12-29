<?php
/**
 * Phone Verification with clearly labelled DEVELOPMENT TEST OTP (PDF A6)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = current_user();
$phone = $_SESSION['otp_phone'] ?? ($user['phone'] ?? '');
$generatedOtp = $_SESSION['dev_test_otp'] ?? null;
$error = '';
$success = '';
$step = !empty($generatedOtp) ? 'verify' : 'send';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'send';

    if ($action === 'send') {
        $phone = trim((string)($_POST['phone'] ?? ''));
        if ($err = val_phone($phone)) {
            $error = $err;
        } else {
            $otp = (string)random_int(100000, 999999);
            $_SESSION['otp_phone'] = $phone;
            $_SESSION['dev_test_otp'] = $otp;
            $_SESSION['dev_test_otp_exp'] = time() + 600;
            $generatedOtp = $otp;
            $step = 'verify';

            if ($user) {
                db()->prepare('UPDATE users SET phone = ?, test_otp_code = ?, test_otp_expires_at = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id = ?')
                    ->execute([$phone, $otp, (int)$user['id']]);
            }
            $success = 'Test OTP generated! (Development feature — no SMS sent.)';
        }
    } elseif ($action === 'verify') {
        $entered = trim((string)($_POST['otp'] ?? ''));
        $expected = (string)($_SESSION['dev_test_otp'] ?? '');
        $exp = (int)($_SESSION['dev_test_otp_exp'] ?? 0);

        if ($entered === '' || !ctype_digit($entered) || $expected === '' || time() > $exp || !hash_equals($expected, $entered)) {
            $error = __('err_otp');
            $step = 'verify';
        } else {
            if ($user) {
                db()->prepare('UPDATE users SET phone_verified = 1, test_otp_code = NULL, test_otp_expires_at = NULL WHERE id = ?')
                    ->execute([(int)$user['id']]);
            }
            unset($_SESSION['dev_test_otp'], $_SESSION['dev_test_otp_exp']);
            flash('success', 'Phone number verified successfully!');
            if ($user) {
                redirect_to(post_login_redirect((int)$user['id']));
            } else {
                redirect_to(url('auth/register.php'));
            }
        }
    }
}

$pageTitle = 'Phone Verification (Test OTP)';
include __DIR__ . '/../components/head.php';
?>
<div class="hs-auth-wrap">
  <div class="hs-auth-card">
    <div class="text-center mb-3">
      <a href="<?= e(url('index.php')) ?>" class="d-inline-block mb-3">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="36">
      </a>
      <div>
        <span class="badge bg-warning text-dark rounded-pill px-3 py-1 mb-2">
          <i class="bi bi-tools me-1"></i> Development Test OTP
        </span>
      </div>
      <h1 class="h4 fw-bold text-navy mb-1">Verify your phone number</h1>
      <p class="small text-muted mb-0">No paid SMS provider is used in Phase 1. Test OTPs are shown below for local verification.</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger rounded-3 small py-2"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success rounded-3 small py-2"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($step === 'verify' && $generatedOtp): ?>
      <div class="rounded-4 border bg-navy-soft text-navy text-center py-3 mb-3">
        <div class="small fw-semibold mb-1">Your Development Test OTP Code:</div>
        <div class="display-6 fw-bold font-monospace"><?= e($generatedOtp) ?></div>
        <div class="small text-muted mt-1">Expires in 10 minutes</div>
      </div>

      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify">
        <div class="mb-3">
          <label class="form-label" for="otp">Enter 6-digit OTP</label>
          <input type="text" class="form-control text-center font-monospace fs-4" id="otp" name="otp"
                 maxlength="6" inputmode="numeric" placeholder="000000" required>
        </div>
        <button type="submit" class="btn btn-orange w-100 py-2 fw-bold mb-2">Verify OTP</button>
      </form>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="send">
        <input type="hidden" name="phone" value="<?= e($phone) ?>">
        <button type="submit" class="btn btn-outline-navy w-100 py-2 btn-sm">Generate New Test OTP</button>
      </form>
    <?php else: ?>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="send">
        <div class="mb-3">
          <label class="form-label" for="phone">Phone Number</label>
          <input type="tel" class="form-control" id="phone" name="phone" value="<?= e($phone) ?>" placeholder="e.g. 0412345678" required>
        </div>
        <button type="submit" class="btn btn-navy w-100 py-2 fw-bold">Send Test OTP</button>
      </form>
    <?php endif; ?>

    <div class="text-center mt-4 pt-3 border-top">
      <a href="<?= e($user ? post_login_redirect((int)$user['id']) : url('auth/login.php')) ?>" class="small text-muted">
        <i class="bi bi-arrow-left me-1"></i> Back
      </a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
