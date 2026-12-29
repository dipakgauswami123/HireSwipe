<?php
/**
 * Employer Edit Job Details (PDF G6 — exact title/button/message)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$employer = require_employer();
$jobId = (int)($_GET['id'] ?? $_POST['job_id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM jobs WHERE id = ? AND employer_id = ? AND is_deleted = 0 LIMIT 1');
$stmt->execute([$jobId, (int)$employer['id']]);
$job = $stmt->fetch();
if (!$job) {
    flash('warning', __('empty_no_data'));
    redirect_to(url('employer/search.php?tab=job'));
}

$empTypes = employer_employment_types();
$jobTypes = job_types();
$workTypes = workplace_types();
$errors = [];

$old = [
    'title'               => $job['title'],
    'position'            => $job['position'],
    'employment_type'     => $job['employment_type'],
    'job_type'            => $job['job_type'],
    'workplace_type'      => $job['workplace_type'],
    'experience_required' => (string)$job['experience_required'],
    'salary'              => (string)(int)$job['salary'],
    'address'             => $job['address'],
    'latitude'            => $job['latitude'],
    'longitude'           => $job['longitude'],
    'description'         => $job['description'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($old as $k => $v) {
        $old[$k] = trim((string)($_POST[$k] ?? ''));
    }

    if ($err = val_plain_text($old['title'], 'job title', 255, true)) $errors[] = $err;
    if ($err = val_enum($old['employment_type'], $empTypes, 'employment type')) $errors[] = $err;
    if ($err = val_enum($old['job_type'], $jobTypes, 'job type')) $errors[] = $err;
    if ($err = val_enum($old['workplace_type'], $workTypes, 'workplace type')) $errors[] = $err;
    if ($old['experience_required'] === '' || !preg_match('/^\d+$/', $old['experience_required'])) {
        $errors[] = 'Enter a valid experience required.';
    }
    $salClean = str_replace([',', '$', ' '], '', $old['salary']);
    if ($err = val_number($salClean, 'expected salary', 1, 99999999)) $errors[] = $err;
    if ($err = val_long_text($old['address'], 'job location', 255, true)) $errors[] = $err;
    if ($err = val_coords($old['latitude'], $old['longitude'])) $errors[] = $err;
    if ($err = val_long_text($old['description'], 'description', 3000, false)) $errors[] = $err;

    if (empty($errors)) {
        db()->prepare(
            'UPDATE jobs SET title=?, description=?, position=?, employment_type=?, job_type=?, workplace_type=?,
                             experience_required=?, salary=?, address=?, latitude=?, longitude=?, updated_at=NOW()
             WHERE id=? AND employer_id=?'
        )->execute([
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
            $jobId,
            (int)$employer['id'],
        ]);
        flash('success', __('msg_job_updated'));
        redirect_to(url('employer/search.php?tab=job'));
    }
}

$activeNav = 'search';
$showAppShell = true;
$useLeaflet = true;
$pageTitle = 'Edit Job Details';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="mx-auto" style="max-width:760px;">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <div>
      <h1 class="h4 fw-bold text-navy mb-0">Edit Job Details</h1>
      <p class="small text-muted mb-0">Update your job posting below.</p>
    </div>
    <a href="<?= e(url('employer/search.php?tab=job')) ?>" class="btn btn-outline-navy btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Back
    </a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger rounded-4 small">
      <ul class="mb-0 ps-3"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" class="hs-card p-4" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="job_id" value="<?= $jobId ?>">

    <div class="mb-3">
      <label class="form-label">Company Name</label>
      <input type="text" class="form-control bg-light" value="<?= e($employer['company_name']) ?>" readonly disabled>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-7">
        <label class="form-label" for="title">Job Title <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="title" name="title" maxlength="255" value="<?= e($old['title']) ?>" required>
      </div>
      <div class="col-md-5">
        <label class="form-label" for="position">Position / Role</label>
        <input type="text" class="form-control" id="position" name="position" maxlength="255" value="<?= e($old['position']) ?>">
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <label class="form-label" for="employment_type">Employment Type <span class="text-danger">*</span></label>
        <select class="form-select" id="employment_type" name="employment_type" required>
          <?php foreach ($empTypes as $t): ?><option value="<?= e($t) ?>" <?= $old['employment_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="job_type">Job Type <span class="text-danger">*</span></label>
        <select class="form-select" id="job_type" name="job_type" required>
          <?php foreach ($jobTypes as $jt): ?><option value="<?= e($jt) ?>" <?= $old['job_type'] === $jt ? 'selected' : '' ?>><?= e($jt) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="workplace_type">Workplace Type <span class="text-danger">*</span></label>
        <select class="form-select" id="workplace_type" name="workplace_type" required>
          <?php foreach ($workTypes as $wt): ?><option value="<?= e($wt) ?>" <?= $old['workplace_type'] === $wt ? 'selected' : '' ?>><?= e($wt) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-5">
        <label class="form-label" for="experience_required">Experience Required (Years)</label>
        <input type="number" class="form-control" id="experience_required" name="experience_required" min="0" max="60" value="<?= e($old['experience_required']) ?>" required>
      </div>
      <div class="col-md-7">
        <label class="form-label" for="salary">Expected Salary</label>
        <div class="input-group">
          <span class="input-group-text bg-navy-soft text-navy fw-bold">$</span>
          <input type="number" class="form-control" id="salary" name="salary" min="1" step="1" value="<?= e($old['salary']) ?>" data-salary-preview="#editSalaryPreview" required>
        </div>
        <div class="small fw-bold text-orange mt-1" id="editSalaryPreview"></div>
      </div>
    </div>

    <div class="mb-3">
      <?php
        $mapId = 'editJobMap';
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
      <label class="form-label" for="description">Description</label>
      <textarea class="form-control" id="description" name="description" rows="4" maxlength="3000"
                data-char-limit="3000" data-char-counter="#editDescCounter"><?= e($old['description']) ?></textarea>
      <div class="text-end small text-muted mt-1" id="editDescCounter">0 / 3000</div>
    </div>

    <div class="d-flex justify-content-end gap-2">
      <a href="<?= e(url('employer/search.php?tab=job')) ?>" class="btn btn-light px-4 rounded-3">Cancel</a>
      <button type="submit" class="btn btn-orange px-4">Update Job</button>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../components/footer.php'; ?>
