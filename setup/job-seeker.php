<?php
/**
 * Job Seeker Setup Wizard — 12 compulsory steps (PDF C1-C9)
 * Name -> Age -> Location -> Nationality -> Qualification -> Tickets(1-5) ->
 * Experience (< age) -> Expected salary -> Employment type -> Industries -> Picture -> CV
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_auth();
if (current_seeker_profile((int)$user['id'])) {
    set_active_role('job_seeker');
    redirect_to(url('job-seeker/home.php'));
}

$industries = get_industries();
$empTypes = seeker_employment_types();
$errors = [];

$old = [
    'full_name'       => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
    'age'             => '',
    'address'         => '',
    'latitude'        => '-33.8688000',
    'longitude'       => '151.2093000',
    'nationality'     => '',
    'qualification'   => '',
    'experience_years'=> '',
    'expected_salary' => '',
    'employment_type' => '',
    'industries'      => [],
    'tickets'         => ['', '', '', '', ''],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['full_name']        = trim((string)($_POST['full_name'] ?? ''));
    $old['age']              = trim((string)($_POST['age'] ?? ''));
    $old['address']          = trim((string)($_POST['address'] ?? ''));
    $old['latitude']         = trim((string)($_POST['latitude'] ?? ''));
    $old['longitude']        = trim((string)($_POST['longitude'] ?? ''));
    $old['nationality']      = trim((string)($_POST['nationality'] ?? ''));
    $old['qualification']    = trim((string)($_POST['qualification'] ?? ''));
    $old['experience_years'] = trim((string)($_POST['experience_years'] ?? ''));
    $old['expected_salary']  = trim((string)($_POST['expected_salary'] ?? ''));
    $old['employment_type']  = trim((string)($_POST['employment_type'] ?? ''));
    $old['industries']       = array_map('intval', (array)($_POST['industries'] ?? []));
    $rawTickets = (array)($_POST['ticket_titles'] ?? []);
    for ($i = 0; $i < 5; $i++) {
        $old['tickets'][$i] = trim((string)($rawTickets[$i] ?? ''));
    }

    if ($err = val_plain_text($old['full_name'], 'name', 255, true)) $errors[] = $err;
    if ($err = val_age($old['age'])) $errors[] = $err;
    if ($err = val_long_text($old['address'], 'location address', 255, true)) $errors[] = $err;
    if ($err = val_coords($old['latitude'], $old['longitude'])) $errors[] = $err;
    if ($err = val_plain_text($old['nationality'], 'nationality', 255, true)) $errors[] = $err;
    if ($err = val_plain_text($old['qualification'], 'qualification', 255, true)) $errors[] = $err;

    $filledTickets = array_filter($old['tickets'], fn($t) => $t !== '');
    if (count($filledTickets) === 0) $errors[] = __('err_ticket_required');

    if (!isset($old['age']) || val_age($old['age']) === null) {
        if ($err = val_experience($old['experience_years'], (int)$old['age'])) $errors[] = $err;
    }

    $salClean = str_replace([',', '$', ' '], '', $old['expected_salary']);
    if ($err = val_number($salClean, 'expected salary', 1, 99999999)) $errors[] = $err;
    if ($err = val_enum($old['employment_type'], $empTypes, 'employment type')) $errors[] = $err;
    if (empty($old['industries'])) $errors[] = 'Please select at least one industry.';

    $picUpload = null;
    $cvUpload = null;
    $ticketUploads = [];

    if (empty($errors)) {
        $picUpload = upload_image_file($_FILES['profile_picture'] ?? [], 'avatars', 'err_upload_picture');
        if (!$picUpload['ok']) $errors[] = $picUpload['error'];

        $cvUpload = upload_pdf_file($_FILES['cv_file'] ?? [], 'cvs', 'err_upload_cv');
        if (!$cvUpload['ok']) $errors[] = $cvUpload['error'];

        // Optional ticket PDFs
        for ($i = 0; $i < 5; $i++) {
            if ($old['tickets'][$i] === '') continue;
            if (!empty($_FILES['ticket_files']['name'][$i])) {
                $tf = [
                    'name'     => $_FILES['ticket_files']['name'][$i],
                    'type'     => $_FILES['ticket_files']['type'][$i],
                    'tmp_name' => $_FILES['ticket_files']['tmp_name'][$i],
                    'error'    => $_FILES['ticket_files']['error'][$i],
                    'size'     => $_FILES['ticket_files']['size'][$i],
                ];
                $res = upload_pdf_file($tf, 'tickets', 'err_pdf_type');
                if (!$res['ok']) {
                    $errors[] = 'Ticket ' . ($i + 1) . ': ' . $res['error'];
                } else {
                    $ticketUploads[$i] = $res;
                }
            }
        }
    }

    if (empty($errors)) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO job_seeker_profiles
                 (user_id, full_name, age, address, latitude, longitude, nationality, qualification, experience_years, expected_salary, employment_type, profile_picture_path, cv_path, cv_original_name, cv_size_bytes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int)$user['id'],
                $old['full_name'],
                (int)$old['age'],
                $old['address'],
                (float)$old['latitude'],
                (float)$old['longitude'],
                $old['nationality'],
                $old['qualification'],
                (int)$old['experience_years'],
                (float)$salClean,
                $old['employment_type'],
                $picUpload['relative_path'],
                $cvUpload['relative_path'],
                $cvUpload['original_name'],
                $cvUpload['size_bytes'],
            ]);
            $seekerId = (int)$pdo->lastInsertId();

            $indStmt = $pdo->prepare('INSERT INTO job_seeker_industries (job_seeker_id, industry_id) VALUES (?, ?)');
            foreach (array_unique($old['industries']) as $indId) {
                if ($indId > 0) $indStmt->execute([$seekerId, $indId]);
            }

            $tkStmt = $pdo->prepare(
                'INSERT INTO tickets (job_seeker_id, title, file_path, file_original_name, file_size_bytes, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $order = 1;
            for ($i = 0; $i < 5; $i++) {
                if ($old['tickets'][$i] === '') continue;
                $tu = $ticketUploads[$i] ?? null;
                $tkStmt->execute([
                    $seekerId,
                    $old['tickets'][$i],
                    $tu['relative_path'] ?? null,
                    $tu['original_name'] ?? null,
                    $tu['size_bytes'] ?? null,
                    $order++,
                ]);
            }

            $pdo->commit();
            set_active_role('job_seeker');
            flash('success', 'Your job seeker profile is ready! Start swiping jobs.');
            redirect_to(url('job-seeker/home.php'));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($picUpload && !empty($picUpload['relative_path'])) delete_uploaded_file($picUpload['relative_path']);
            if ($cvUpload && !empty($cvUpload['relative_path'])) delete_uploaded_file($cvUpload['relative_path']);
            foreach ($ticketUploads as $tu) {
                if (!empty($tu['relative_path'])) delete_uploaded_file($tu['relative_path']);
            }
            error_log('[HireSwipe Seeker Setup] ' . $e->getMessage());
            $errors[] = __('err_generic');
        }
    }
}

$pageTitle = 'Job Seeker Setup';
$useLeaflet = true;
$extraScripts = ['js/wizard.js'];
include __DIR__ . '/../components/head.php';
?>
<div class="hs-auth-wrap py-4">
  <div class="hs-wizard-card">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <a href="<?= e(url('auth/role-select.php')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="HireSwipe" height="32"></a>
      <span class="badge badge-soft-orange rounded-pill px-3 py-2" id="wizardStepText">Step 1 of 12</span>
    </div>
    <div class="hs-progress-bar mb-4">
      <div class="hs-progress-fill" id="wizardProgressFill" style="width:8.3%;"></div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger rounded-3 small">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" id="seekerWizard" novalidate>
      <?= csrf_field() ?>

      <!-- 1. Name -->
      <div class="hs-wizard-step active">
        <h2 class="h4 fw-bold text-navy mb-1">What is your full name?</h2>
        <p class="text-muted small mb-4">Employers will see this on your candidate card.</p>
        <input type="text" class="form-control form-control-lg" name="full_name" id="full_name"
               value="<?= e($old['full_name']) ?>" maxlength="255" placeholder="e.g. Liam Patel" required>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 2. Age -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">How old are you?</h2>
        <p class="text-muted small mb-4">Enter your age in whole years.</p>
        <input type="number" class="form-control form-control-lg" name="age" id="age" min="15" max="100"
               value="<?= e($old['age']) ?>" placeholder="e.g. 27" required>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 3. Location + Map -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Where are you located?</h2>
        <p class="text-muted small mb-3">Enter your suburb/city and drop a pin on the map.</p>
        <?php
          $mapId = 'jsSetupMap';
          $addressInputName = 'address';
          $latInputName = 'latitude';
          $lngInputName = 'longitude';
          $addrVal = $old['address'];
          $latVal = $old['latitude'];
          $lngVal = $old['longitude'];
          $mapLabel = 'Your Location';
          include __DIR__ . '/../components/map_picker.php';
        ?>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 4. Nationality -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">What is your nationality?</h2>
        <p class="text-muted small mb-4">For example: Australian, Indian, British.</p>
        <input type="text" class="form-control form-control-lg" name="nationality" id="nationality"
               value="<?= e($old['nationality']) ?>" maxlength="255" placeholder="e.g. Australian" required>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 5. Qualification -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">What is your highest qualification?</h2>
        <p class="text-muted small mb-4">For example: Bachelor of Computer Science, Diploma of Nursing.</p>
        <input type="text" class="form-control form-control-lg" name="qualification" id="qualification"
               value="<?= e($old['qualification']) ?>" maxlength="255" placeholder="e.g. Bachelor of Computer Science" required>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 6. Tickets (up to 5, optional PDF per ticket, at least 1 required) -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Your work tickets &amp; licences</h2>
        <p class="text-muted small mb-3">Enter up to 5 tickets or certificates (at least 1 required). Attach a PDF if you have one.</p>
        <div class="d-grid gap-2">
          <?php for ($i = 0; $i < 5; $i++): ?>
            <div class="border rounded-3 p-2 bg-light">
              <div class="row g-2 align-items-center">
                <div class="col-sm-7">
                  <input type="text" class="form-control form-control-sm ticket-title-input" name="ticket_titles[]"
                         value="<?= e($old['tickets'][$i]) ?>" maxlength="255"
                         placeholder="Ticket <?= $i + 1 ?> <?= $i === 0 ? '(required, e.g. White Card)' : '(optional)' ?>">
                </div>
                <div class="col-sm-5">
                  <input type="file" class="form-control form-control-sm" name="ticket_files[]" accept="application/pdf">
                </div>
              </div>
            </div>
          <?php endfor; ?>
        </div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 7. Experience -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Years of work experience?</h2>
        <p class="text-muted small mb-4">Enter whole years. Must be less than your age.</p>
        <input type="number" class="form-control form-control-lg" name="experience_years" id="experience_years"
               min="0" max="80" value="<?= e($old['experience_years']) ?>" placeholder="e.g. 5" required>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 8. Expected Salary -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">What is your expected salary?</h2>
        <p class="text-muted small mb-4">Enter numbers only (e.g. 75000).</p>
        <div class="input-group input-group-lg">
          <span class="input-group-text bg-navy-soft border-end-0 text-navy fw-bold">$</span>
          <input type="number" class="form-control" name="expected_salary" id="expected_salary" min="1" step="1"
                 value="<?= e($old['expected_salary']) ?>" placeholder="75000" data-salary-preview="#jsSalaryPreview" required>
        </div>
        <div class="small fw-bold text-orange mt-2" id="jsSalaryPreview"></div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 9. Employment Type -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Preferred employment type?</h2>
        <p class="text-muted small mb-4">Choose the work schedule that suits you best.</p>
        <div class="d-grid gap-3">
          <?php foreach ($empTypes as $t): ?>
            <div>
              <input class="btn-check" type="radio" name="employment_type" id="jet_<?= e(md5($t)) ?>"
                     value="<?= e($t) ?>" <?= $old['employment_type'] === $t ? 'checked' : '' ?> required>
              <label class="hs-option-card d-flex align-items-center justify-content-between" for="jet_<?= e(md5($t)) ?>">
                <span><i class="bi bi-clock me-2 text-orange"></i><?= e($t) ?></span>
                <i class="bi bi-check-circle-fill"></i>
              </label>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 10. Industries (Multi-select) -->
      <div class="hs-wizard-step">
        <h2 class="h4 fw-bold text-navy mb-1">Which industries interest you?</h2>
        <p class="text-muted small mb-3">Select one or more industries.</p>
        <div class="row g-2" style="max-height:300px;overflow-y:auto;">
          <?php foreach ($industries as $ind): ?>
            <div class="col-sm-6">
              <input type="checkbox" class="btn-check js-ind-check" name="industries[]"
                     id="ind_<?= (int)$ind['id'] ?>" value="<?= (int)$ind['id'] ?>"
                     <?= in_array((int)$ind['id'], $old['industries'], true) ? 'checked' : '' ?>>
              <label class="hs-option-card py-2 px-3 small w-100" for="ind_<?= (int)$ind['id'] ?>">
                <?= e($ind['name']) ?>
              </label>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error"></div>
      </div>

      <!-- 11. Profile Picture -->
      <div class="hs-wizard-step text-center">
        <h2 class="h4 fw-bold text-navy mb-1">Upload your profile picture</h2>
        <p class="text-muted small mb-4">JPG or PNG. Cropped square and compressed to max 1 MB.</p>
        <img src="<?= e(asset('img/default-avatar.svg')) ?>" id="jsPicPreview" class="hs-crop-preview mb-3" alt="Avatar preview">
        <input type="file" class="form-control mb-2" id="jsPicInput" name="profile_picture"
               accept="image/jpeg,image/png" capture="user" required>
        <div class="small text-success fw-semibold" id="jsPicInfo"></div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error text-start"></div>
      </div>

      <!-- 12. CV Upload -->
      <div class="hs-wizard-step text-center">
        <h2 class="h4 fw-bold text-navy mb-1">Upload your CV (PDF)</h2>
        <p class="text-muted small mb-4">PDF format only, maximum size 5 MB. Required to complete setup.</p>
        <div class="border border-2 border-dashed rounded-4 p-4 bg-light mb-3">
          <i class="bi bi-file-earmark-pdf-fill text-danger display-4 d-block mb-2"></i>
          <input type="file" class="form-control mb-2" id="jsCvInput" name="cv_file" accept="application/pdf" required>
          <div class="small text-muted mt-2" id="jsCvLabel">No file selected</div>
        </div>
        <div class="alert alert-danger small rounded-3 py-2 mt-3 d-none hs-step-error text-start"></div>
      </div>

      <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
        <button type="button" class="btn btn-outline-navy px-4" id="wizardPrev"><i class="bi bi-arrow-left me-1"></i> Back</button>
        <button type="button" class="btn btn-navy px-4" id="wizardNext">Next <i class="bi bi-arrow-right ms-1"></i></button>
        <button type="submit" class="btn btn-orange px-4 d-none" id="wizardSubmit"><i class="bi bi-check-lg me-1"></i> Complete Setup</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  initSquareImageUpload('jsPicInput', 'jsPicPreview', null, 'jsPicInfo');
  initPdfPreview('jsCvInput', 'jsCvLabel');

  initWizard('seekerWizard', (step) => {
    const val = (id) => (document.getElementById(id)?.value || '').trim();
    if (step === 0 && !val('full_name')) return 'Enter a valid name.';
    if (step === 1) {
      const age = Number(val('age'));
      if (!val('age') || !Number.isInteger(age) || age < 15 || age > 100) return 'Enter a valid age.';
    }
    if (step === 2) {
      if (!val('jsSetupMap_address')) return 'Enter a valid location.';
      if (!val('jsSetupMap_lat') || !val('jsSetupMap_lng')) return 'Please pin your location on the map.';
    }
    if (step === 3 && !val('nationality')) return 'Enter a valid nationality.';
    if (step === 4 && !val('qualification')) return 'Enter a valid qualification.';
    if (step === 5) {
      const hasTicket = Array.from(document.querySelectorAll('.ticket-title-input')).some((el) => el.value.trim() !== '');
      if (!hasTicket) return 'Please enter at least one ticket value.';
    }
    if (step === 6) {
      const age = Number(val('age'));
      const expRaw = val('experience_years');
      const exp = Number(expRaw);
      if (expRaw === '' || !Number.isInteger(exp) || exp < 0) return 'Enter a valid experience.';
      if (exp >= age) return 'Experience should be less than age.';
    }
    if (step === 7) {
      const sal = Number(val('expected_salary'));
      if (!val('expected_salary') || isNaN(sal) || sal <= 0) return 'Enter a valid expected salary.';
    }
    if (step === 8 && !document.querySelector('input[name="employment_type"]:checked')) return 'Please select an employment type.';
    if (step === 9 && document.querySelectorAll('.js-ind-check:checked').length === 0) return 'Please choose at least one industry.';
    if (step === 10 && !document.getElementById('jsPicInput').files[0]) return 'Upload your picture.';
    if (step === 11 && !document.getElementById('jsCvInput').files[0]) return 'Upload your CV.';
    return null;
  });
});
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
