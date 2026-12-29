<?php
/**
 * Employer Setup Wizard — 8 compulsory steps (PDF B2-B8)
 * Company name -> Location (map) -> Industry -> Position -> Employment type -> Salary -> Job detail -> Company logo
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_auth();
if (current_employer_profile((int)$user['id'])) {
    set_active_role('employer');
    redirect_to(url('employer/home.php'));
}

$industries = get_industries();
$empTypes = employer_employment_types();
$errors = [];

$old = [
    'company_name'    => '',
    'address'         => '',
    'latitude'        => '-33.8688000',
    'longitude'       => '151.2093000',
    'industry_id'     => '',
    'position'        => '',
    'employment_type' => '',
    'salary'          => '',
    'job_detail'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach ($old as $k => $v) {
        $old[$k] = trim((string)($_POST[$k] ?? $v));
    }

    if ($err = val_plain_text($old['company_name'], 'company name', 255, true)) $errors[] = $err;
    if ($err = val_long_text($old['address'], 'location address', 255, true)) $errors[] = $err;
    if ($err = val_coords($old['latitude'], $old['longitude'])) $errors[] = $err;
    if (!ctype_digit($old['industry_id']) || (int)$old['industry_id'] <= 0) $errors[] = 'Please select an industry.';
    if ($err = val_plain_text($old['position'], 'position', 255, true)) $errors[] = $err;
    if ($err = val_enum($old['employment_type'], $empTypes, 'employment type')) $errors[] = $err;
    $salaryClean = str_replace([',', '$', ' '], '', $old['salary']);
    if ($err = val_number($salaryClean, 'salary', 1, 99999999)) $errors[] = $err;
    if ($err = val_long_text($old['job_detail'], 'job detail', 2000, true)) $errors[] = $err;

    $logoUpload = null;
    if (empty($errors)) {
        $logoUpload = upload_image_file($_FILES['logo'] ?? [], 'logos', 'err_upload_logo');
        if (!$logoUpload['ok']) {
            $errors[] = $logoUpload['error'];
        }
    }

    if (empty($errors)) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO employer_profiles
                 (user_id, company_name, contact_phone, company_email, address, latitude, longitude, industry_id, position, employment_type, salary, job_detail, logo_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int)$user['id'],
                $old['company_name'],
                $user['phone'] ?? '',
                $user['email'] ?? '',
                $old['address'],
                (float)$old['latitude'],
                (float)$old['longitude'],
                (int)$old['industry_id'],
                $old['position'],
                $old['employment_type'],
                (float)$salaryClean,
                $old['job_detail'],
                $logoUpload['relative_path'],
            ]);
            set_active_role('employer');
            flash('success', 'Employer profile created! Welcome to HireSwipe.');
            redirect_to(url('employer/home.php'));
        } catch (Throwable $e) {
            if ($logoUpload && !empty($logoUpload['relative_path'])) {
                delete_uploaded_file($logoUpload['relative_path']);
            }
            error_log('[HireSwipe Employer Setup] ' . $e->getMessage());
            $errors[] = __('err_generic');
        }
    }
}

$pageTitle = 'Employer Setup';
$useLeaflet = true;
$extraScripts = ['js/wizard.js'];
include __DIR__ . '/../components/head.php';
?>
<div class="hs-auth-wrap py-4">
  <div class="hs-wizard-card">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <a href="<?= e(url('auth/role-select.php')) ?>" class="d-flex align-items-center">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="32">
      </a>
      <span class="badge badge-soft-navy rounded-pill px-3 py-2" id="wizardStepText">Step 1 of 8</span>
    </div>
    <div class="hs-progress-bar mb-4">
      <div class="hs-progress-fill" id="wizardProgressFill" style="width:12.5%;"></div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger rounded-3 small">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" id="employerWizard" novalidate>
      <?= csrf_field() ?>

      <!-- Step 1: Company Name -->
      <div class="hs-wizard-step active">
        <h2 class="h4 fw-bold text-navy mb-1">What is your company name?</h2>
        <p class="text-muted small mb-4">This will appear on your job cards and candidate invitations.</p>
        <input type="text" class="form-control form-control-lg" name="company_name" id="company_name"
               value="<?= e($old['company_name']) ?>" maxlength="255" placeholder="e.g. HarbourTech Solutions" required>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- Step 2: Location + Map -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Where is your company located?</h2>
        <p class="text-muted small mb-3">Type your address and pin the exact spot on the map.</p>
        <?php
          $mapId = 'empSetupMap';
          $addressInputName = 'address';
          $latInputName = 'latitude';
          $lngInputName = 'longitude';
          $addrVal = $old['address'];
          $latVal = $old['latitude'];
          $lngVal = $old['longitude'];
          $mapLabel = 'Company Address';
          include __DIR__ . '/../components/map_picker.php';
        ?>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- Step 3: Industry -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Which industry are you in?</h2>
        <p class="text-muted small mb-4">Choose the primary industry your company operates in.</p>
        <select class="form-select form-select-lg" name="industry_id" id="industry_id" required>
          <option value="">-- Select an industry --</option>
          <?php foreach ($industries as $ind): ?>
            <option value="<?= (int)$ind['id'] ?>" <?= (string)$old['industry_id'] === (string)$ind['id'] ? 'selected' : '' ?>>
              <?= e($ind['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- Step 4: Position -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">What is your position in the company?</h2>
        <p class="text-muted small mb-4">For example: HR Manager, Founder, Talent Lead.</p>
        <input type="text" class="form-control form-control-lg" name="position" id="position"
               value="<?= e($old['position']) ?>" maxlength="255" placeholder="e.g. HR Manager" required>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- Step 5: Employment Type -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Primary employment type you hire for?</h2>
        <p class="text-muted small mb-4">Choose one option to get started (you can post any job type later).</p>
        <div class="d-grid gap-3">
          <?php foreach ($empTypes as $t): ?>
            <div>
              <input class="btn-check" type="radio" name="employment_type" id="et_<?= e(md5($t)) ?>"
                     value="<?= e($t) ?>" <?= $old['employment_type'] === $t ? 'checked' : '' ?> required>
              <label class="hs-option-card d-flex align-items-center justify-content-between" for="et_<?= e(md5($t)) ?>">
                <span><i class="bi bi-briefcase me-2 text-orange"></i><?= e($t) ?></span>
                <i class="bi bi-check-circle-fill"></i>
              </label>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- Step 6: Salary -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Typical salary budget?</h2>
        <p class="text-muted small mb-4">Enter numbers only (e.g. 85000).</p>
        <div class="input-group input-group-lg">
          <span class="input-group-text bg-navy-soft border-end-0 text-navy fw-bold">$</span>
          <input type="number" class="form-control" name="salary" id="salary" min="1" step="1"
                 value="<?= e($old['salary']) ?>" placeholder="85000" data-salary-preview="#empSalaryPreview" required>
        </div>
        <div class="small fw-bold text-orange mt-2" id="empSalaryPreview"></div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- Step 7: Job Detail -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Tell candidates what you hire for</h2>
        <p class="text-muted small mb-4">Write a short summary of your company and typical roles.</p>
        <textarea class="form-control" name="job_detail" id="job_detail" rows="5" maxlength="2000"
                  data-char-limit="2000" data-char-counter="#empDetailCounter"
                  placeholder="Describe your company, team culture, and what kind of talent you look for..." required><?= e($old['job_detail']) ?></textarea>
        <div class="text-end small text-muted mt-1" id="empDetailCounter">0 / 2000</div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- Step 8: Company Logo -->
      <div class="hs-wizard-step text-center">
        <h2 class="h4 fw-bold text-navy mb-1">Upload your company logo</h2>
        <p class="text-muted small mb-4">JPG or PNG image. Automatically cropped square and compressed to max 1 MB.</p>
        <img src="<?= e(asset('img/default-company.svg')) ?>" id="empLogoPreview" class="hs-logo-preview mb-3" alt="Logo preview">
        <div class="mb-2">
          <input type="file" class="form-control" id="empLogoInput" name="logo" accept="image/jpeg,image/png" required>
        </div>
        <div class="small text-success fw-semibold" id="empLogoInfo"></div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error text-start"></div>
      </div>

      <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
        <button type="button" class="btn btn-outline-navy px-4" id="wizardPrev"><i class="bi bi-arrow-left me-1"></i> Back</button>
        <button type="button" class="btn btn-navy px-4" id="wizardNext">Next <i class="bi bi-arrow-right ms-1"></i></button>
        <button type="submit" class="btn btn-orange px-4 d-none" id="wizardSubmit"><i class="bi bi-check-lg me-1"></i> Finish Setup</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  initSquareImageUpload('empLogoInput', 'empLogoPreview', null, 'empLogoInfo');

  initWizard('employerWizard', (step) => {
    const val = (id) => (document.getElementById(id)?.value || '').trim();
    if (step === 0 && !val('company_name')) return 'Enter a valid company name.';
    if (step === 1) {
      if (!val('empSetupMap_address')) return 'Enter a valid location address.';
      if (!val('empSetupMap_lat') || !val('empSetupMap_lng')) return 'Please pin your location on the map.';
    }
    if (step === 2 && !val('industry_id')) return 'Please select an industry.';
    if (step === 3 && !val('position')) return 'Enter a valid position.';
    if (step === 4 && !document.querySelector('input[name="employment_type"]:checked')) return 'Please choose an employment type.';
    if (step === 5) {
      const s = Number(val('salary'));
      if (!val('salary') || isNaN(s) || s <= 0) return 'Enter a valid salary.';
    }
    if (step === 6 && !val('job_detail')) return 'Enter a valid job detail.';
    if (step === 7) {
      const f = document.getElementById('empLogoInput').files[0];
      if (!f) return 'Upload your logo.';
    }
    return null;
  });
});
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
