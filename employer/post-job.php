<?php
/**
 * Employer Post Job Page (PDF G1-G5, G8)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$employer = require_employer();
$empTypes = employer_employment_types();
$jobTypes = job_types();
$workTypes = workplace_types();
$errors = [];

$old = [
    'title'               => '',
    'position'            => '',
    'employment_type'     => '',
    'job_type'            => '',
    'workplace_type'      => '',
    'experience_required' => '0',
    'salary'              => '',
    'address'             => $employer['address'],
    'latitude'            => $employer['latitude'],
    'longitude'           => $employer['longitude'],
    'description'         => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($old as $k => $v) {
        $old[$k] = trim((string)($_POST[$k] ?? ''));
    }

    if ($err = val_plain_text($old['title'], 'job title', 255, true)) $errors['title'] = $err;
    if ($err = val_enum($old['employment_type'], $empTypes, 'employment type')) $errors['employment_type'] = $err;
    if ($err = val_enum($old['job_type'], $jobTypes, 'job type')) $errors['job_type'] = $err;
    if ($err = val_enum($old['workplace_type'], $workTypes, 'workplace type')) $errors['workplace_type'] = $err;
    if ($old['experience_required'] === '' || !preg_match('/^\d+$/', $old['experience_required']) || (int)$old['experience_required'] > 60) {
        $errors['experience_required'] = 'Enter a valid experience required.';
    }
    $salClean = str_replace([',', '$', ' '], '', $old['salary']);
    if ($err = val_number($salClean, 'expected salary', 1, 99999999)) $errors['salary'] = $err;
    if ($err = val_long_text($old['address'], 'job location', 255, true)) $errors['address'] = $err;
    if ($err = val_coords($old['latitude'], $old['longitude'])) $errors['coords'] = $err;
    if ($err = val_long_text($old['description'], 'description', 3000, false)) $errors['description'] = $err;

    if (empty($errors)) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO jobs (employer_id, title, description, position, employment_type, job_type, workplace_type, experience_required, salary, address, latitude, longitude)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int)$employer['id'],
                $old['title'],
                $old['description'],
                $old['position'] ?: $old['title'],
                $old['employment_type'],
                $old['job_type'],
                $old['workplace_type'],
                (int)$old['experience_required'],
                (float)$salClean,
                $old['address'],
                (float)$old['latitude'],
                (float)$old['longitude'],
            ]);
            flash('success', __('msg_job_created'));
            // Reset form after success (PDF G5)
            redirect_to(url('employer/post-job.php'));
        } catch (Throwable $e) {
            error_log('[HireSwipe Post Job] ' . $e->getMessage());
            $errors['general'] = __('err_generic');
        }
    }
}

$activeNav = 'post';
$showAppShell = true;
$useLeaflet = true;
$pageTitle = 'Post Job';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="mx-auto" style="max-width:760px;">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h1 class="h4 fw-bold text-navy mb-0">Post a New Job</h1>
      <p class="small text-muted mb-0">Fill in the role details below to start matching with candidates.</p>
    </div>
    <a href="<?= e(url('employer/search.php?tab=job')) ?>" class="btn btn-outline-navy btn-sm">
      <i class="bi bi-list-ul me-1"></i> Manage My Jobs
    </a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger rounded-4 small">
      <ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" class="hs-card p-4" novalidate>
    <?= csrf_field() ?>

    <!-- Locked Company Name (PDF G2) -->
    <div class="mb-3">
      <label class="form-label">Company Name <span class="text-muted fw-normal small">(from profile)</span></label>
      <input type="text" class="form-control bg-light" value="<?= e($employer['company_name']) ?>" readonly disabled>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-7">
        <label class="form-label" for="title">Job Title <span class="text-danger">*</span></label>
        <input type="text" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
               id="title" name="title" maxlength="255" value="<?= e($old['title']) ?>" placeholder="e.g. Senior PHP Developer" required>
      </div>
      <div class="col-md-5">
        <label class="form-label" for="position">Position / Role</label>
        <input type="text" class="form-control" id="position" name="position" maxlength="255"
               value="<?= e($old['position']) ?>" placeholder="e.g. Lead Engineer">
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <label class="form-label" for="employment_type">Employment Type <span class="text-danger">*</span></label>
        <select class="form-select <?= isset($errors['employment_type']) ? 'is-invalid' : '' ?>" id="employment_type" name="employment_type" required>
          <option value="">Select...</option>
          <?php foreach ($empTypes as $t): ?>
            <option value="<?= e($t) ?>" <?= $old['employment_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="job_type">Job Type <span class="text-danger">*</span></label>
        <select class="form-select <?= isset($errors['job_type']) ? 'is-invalid' : '' ?>" id="job_type" name="job_type" required>
          <option value="">Select...</option>
          <?php foreach ($jobTypes as $jt): ?>
            <option value="<?= e($jt) ?>" <?= $old['job_type'] === $jt ? 'selected' : '' ?>><?= e($jt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="workplace_type">Workplace Type <span class="text-danger">*</span></label>
        <select class="form-select <?= isset($errors['workplace_type']) ? 'is-invalid' : '' ?>" id="workplace_type" name="workplace_type" required>
          <option value="">Select...</option>
          <?php foreach ($workTypes as $wt): ?>
            <option value="<?= e($wt) ?>" <?= $old['workplace_type'] === $wt ? 'selected' : '' ?>><?= e($wt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-5">
        <label class="form-label" for="experience_required">Experience Required (Years) <span class="text-danger">*</span></label>
        <input type="number" class="form-control <?= isset($errors['experience_required']) ? 'is-invalid' : '' ?>"
               id="experience_required" name="experience_required" min="0" max="60" value="<?= e($old['experience_required']) ?>" required>
      </div>
      <div class="col-md-7">
        <label class="form-label" for="salary">Expected Salary <span class="text-danger">*</span></label>
        <div class="input-group">
          <span class="input-group-text bg-navy-soft text-navy fw-bold">$</span>
          <input type="number" class="form-control <?= isset($errors['salary']) ? 'is-invalid' : '' ?>"
                 id="salary" name="salary" min="1" step="1" value="<?= e($old['salary']) ?>"
                 placeholder="e.g. 95000" data-salary-preview="#jobSalaryPreview" required>
        </div>
        <div class="small fw-bold text-orange mt-1" id="jobSalaryPreview"></div>
      </div>
    </div>

    <div class="mb-3">
      <?php
        $mapId = 'postJobMap';
        $addressInputName = 'address';
        $latInputName = 'latitude';
        $lngInputName = 'longitude';
        $addrVal = $old['address'];
        $latVal = $old['latitude'];
        $lngVal = $old['longitude'];
        $mapLabel = 'Job Location';
        include __DIR__ . '/../components/map_picker.php';
      ?>
    </div>

    <div class="mb-4">
      <label class="form-label" for="description">Job Description</label>
      <textarea class="form-control" id="description" name="description" rows="4" maxlength="3000"
                data-char-limit="3000" data-char-counter="#descCounter"
                placeholder="Outline responsibilities, required skills, and team perks..."><?= e($old['description']) ?></textarea>
      <div class="text-end small text-muted mt-1" id="descCounter">0 / 3000</div>
    </div>

    <div class="d-flex justify-content-end gap-2">
      <a href="<?= e(url('employer/home.php')) ?>" class="btn btn-light px-4 rounded-3">Cancel</a>
      <button type="submit" class="btn btn-orange px-4"><i class="bi bi-send-fill me-1"></i> Publish Job</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
