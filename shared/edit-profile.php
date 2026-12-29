<?php
/**
 * Shared Edit Profile Page (PDF K2-K4 + C10 extras)
 * Handles: Picture/Logo replacement, Basic Details edit, Tickets, Industries, Company Preferences & CV replacement.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$role = require_any_profile();
$user = current_user();
$pdo = db();
$industries = get_industries();
$allPrefs = get_company_preferences();
$errors = [];

if ($role === 'employer') {
    $prof = current_employer_profile((int)$user['id']);
    $empTypes = employer_employment_types();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $act = $_POST['action'] ?? 'details';

        if ($act === 'picture') {
            $up = upload_image_file($_FILES['logo'] ?? [], 'logos', 'err_upload_logo');
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } else {
                $oldPath = $prof['logo_path'];
                $pdo->prepare('UPDATE employer_profiles SET logo_path = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$up['relative_path'], (int)$prof['id']]);
                delete_uploaded_file($oldPath);
                flash('success', __('msg_pic_updated'));
                redirect_to(url('shared/edit-profile.php'));
            }
        } elseif ($act === 'details') {
            $company = trim((string)($_POST['company_name'] ?? ''));
            $contact = trim((string)($_POST['contact_phone'] ?? ''));
            $cEmail  = trim((string)($_POST['company_email'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $lat     = trim((string)($_POST['latitude'] ?? ''));
            $lng     = trim((string)($_POST['longitude'] ?? ''));
            $indId   = (int)($_POST['industry_id'] ?? 0);
            $pos     = trim((string)($_POST['position'] ?? ''));
            $empType = trim((string)($_POST['employment_type'] ?? ''));
            $salary  = str_replace([',', '$', ' '], '', trim((string)($_POST['salary'] ?? '')));
            $detail  = trim((string)($_POST['job_detail'] ?? ''));

            if ($err = val_plain_text($company, 'company name', 255, true)) $errors[] = $err;
            if ($contact !== '' && ($err = val_phone($contact))) $errors[] = $err;
            if ($cEmail !== '' && ($err = val_email($cEmail))) $errors[] = $err;
            if ($err = val_long_text($address, 'location', 255, true)) $errors[] = $err;
            if ($err = val_coords($lat, $lng)) $errors[] = $err;
            if ($indId <= 0) $errors[] = 'Select an industry.';
            if ($err = val_plain_text($pos, 'position', 255, true)) $errors[] = $err;
            if ($err = val_enum($empType, $empTypes, 'employment type')) $errors[] = $err;
            if ($err = val_number($salary, 'salary', 1, 99999999)) $errors[] = $err;
            if ($err = val_long_text($detail, 'job detail', 2000, true)) $errors[] = $err;

            if (empty($errors)) {
                $pdo->prepare(
                    'UPDATE employer_profiles SET company_name=?, contact_phone=?, company_email=?, address=?, latitude=?, longitude=?,
                     industry_id=?, position=?, employment_type=?, salary=?, job_detail=?, updated_at=NOW()
                     WHERE id=?'
                )->execute([$company, $contact, $cEmail, $address, (float)$lat, (float)$lng, $indId, $pos, $empType, (float)$salary, $detail, (int)$prof['id']]);
                flash('success', __('msg_profile_updated'));
                redirect_to(url('shared/edit-profile.php'));
            }
        }
    }
    $prof = current_employer_profile((int)$user['id']);
} else {
    $prof = current_seeker_profile((int)$user['id']);
    $empTypes = seeker_employment_types();
    $workTypes = workplace_types();

    $siStmt = $pdo->prepare('SELECT industry_id FROM job_seeker_industries WHERE job_seeker_id = ?');
    $siStmt->execute([(int)$prof['id']]);
    $selectedIndustries = array_map('intval', $siStmt->fetchAll(PDO::FETCH_COLUMN));

    $spStmt = $pdo->prepare('SELECT preference_id FROM job_seeker_preferences WHERE job_seeker_id = ?');
    $spStmt->execute([(int)$prof['id']]);
    $selectedPrefs = array_map('intval', $spStmt->fetchAll(PDO::FETCH_COLUMN));

    $tkStmt = $pdo->prepare('SELECT * FROM tickets WHERE job_seeker_id = ? AND is_deleted = 0 ORDER BY sort_order ASC, id ASC LIMIT 5');
    $tkStmt->execute([(int)$prof['id']]);
    $existingTickets = $tkStmt->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $act = $_POST['action'] ?? 'details';

        if ($act === 'picture') {
            $up = upload_image_file($_FILES['profile_picture'] ?? [], 'avatars', 'err_upload_picture');
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } else {
                $oldPath = $prof['profile_picture_path'];
                $pdo->prepare('UPDATE job_seeker_profiles SET profile_picture_path = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$up['relative_path'], (int)$prof['id']]);
                delete_uploaded_file($oldPath);
                flash('success', __('msg_pic_updated'));
                redirect_to(url('shared/edit-profile.php'));
            }
        } elseif ($act === 'cv') {
            $up = upload_pdf_file($_FILES['cv_file'] ?? [], 'cvs', 'err_upload_cv');
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } else {
                $oldCv = $prof['cv_path'];
                $pdo->prepare('UPDATE job_seeker_profiles SET cv_path=?, cv_original_name=?, cv_size_bytes=?, updated_at=NOW() WHERE id=?')
                    ->execute([$up['relative_path'], $up['original_name'], $up['size_bytes'], (int)$prof['id']]);
                delete_uploaded_file($oldCv);
                flash('success', __('msg_cv_updated'));
                redirect_to(url('shared/edit-profile.php'));
            }
        } elseif ($act === 'details') {
            $name    = trim((string)($_POST['full_name'] ?? ''));
            $age     = trim((string)($_POST['age'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $lat     = trim((string)($_POST['latitude'] ?? ''));
            $lng     = trim((string)($_POST['longitude'] ?? ''));
            $nat     = trim((string)($_POST['nationality'] ?? ''));
            $qual    = trim((string)($_POST['qualification'] ?? ''));
            $exp     = trim((string)($_POST['experience_years'] ?? ''));
            $salary  = str_replace([',', '$', ' '], '', trim((string)($_POST['expected_salary'] ?? '')));
            $empType = trim((string)($_POST['employment_type'] ?? ''));
            $workType= trim((string)($_POST['work_type'] ?? ''));
            $about   = trim((string)($_POST['about'] ?? ''));
            $inds    = array_map('intval', (array)($_POST['industries'] ?? []));
            $prefs   = array_map('intval', (array)($_POST['preferences'] ?? []));
            $tickets = array_slice(array_map('trim', (array)($_POST['ticket_titles'] ?? [])), 0, 5);

            if ($err = val_plain_text($name, 'name', 255, true)) $errors[] = $err;
            if ($err = val_age($age)) $errors[] = $err;
            if ($err = val_long_text($address, 'location', 255, true)) $errors[] = $err;
            if ($err = val_coords($lat, $lng)) $errors[] = $err;
            if ($err = val_plain_text($nat, 'nationality', 255, true)) $errors[] = $err;
            if ($err = val_plain_text($qual, 'qualification', 255, true)) $errors[] = $err;
            if (val_age($age) === null && ($err = val_experience($exp, (int)$age))) $errors[] = $err;
            if ($err = val_number($salary, 'expected salary', 1, 99999999)) $errors[] = $err;
            if ($err = val_enum($empType, $empTypes, 'employment type')) $errors[] = $err;
            if ($workType !== '' && ($err = val_enum($workType, $workTypes, 'work type'))) $errors[] = $err;
            if ($err = val_long_text($about, 'about you', 2000, false)) $errors[] = $err;
            if (empty($inds)) $errors[] = 'Please select at least one industry.';
            if (count(array_filter($tickets, fn($t) => $t !== '')) === 0) $errors[] = __('err_ticket_required');

            if (empty($errors)) {
                $pdo->beginTransaction();
                try {
                    $pdo->prepare(
                        'UPDATE job_seeker_profiles SET full_name=?, age=?, address=?, latitude=?, longitude=?,
                         nationality=?, qualification=?, experience_years=?, expected_salary=?, employment_type=?,
                         work_type=?, about=?, updated_at=NOW() WHERE id=?'
                    )->execute([$name, (int)$age, $address, (float)$lat, (float)$lng, $nat, $qual, (int)$exp, (float)$salary, $empType, $workType ?: null, $about ?: null, (int)$prof['id']]);

                    $pdo->prepare('DELETE FROM job_seeker_industries WHERE job_seeker_id = ?')->execute([(int)$prof['id']]);
                    $insI = $pdo->prepare('INSERT INTO job_seeker_industries (job_seeker_id, industry_id) VALUES (?, ?)');
                    foreach (array_unique($inds) as $ii) if ($ii > 0) $insI->execute([(int)$prof['id'], $ii]);

                    $pdo->prepare('DELETE FROM job_seeker_preferences WHERE job_seeker_id = ?')->execute([(int)$prof['id']]);
                    $insP = $pdo->prepare('INSERT INTO job_seeker_preferences (job_seeker_id, preference_id) VALUES (?, ?)');
                    foreach (array_unique($prefs) as $pi) if ($pi > 0) $insP->execute([(int)$prof['id'], $pi]);

                    $pdo->prepare('UPDATE tickets SET is_deleted = 1, deleted_at = NOW() WHERE job_seeker_id = ? AND is_deleted = 0')->execute([(int)$prof['id']]);
                    $insT = $pdo->prepare('INSERT INTO tickets (job_seeker_id, title, sort_order) VALUES (?, ?, ?)');
                    $ord = 1;
                    foreach ($tickets as $tTitle) {
                        if ($tTitle === '') continue;
                        $insT->execute([(int)$prof['id'], $tTitle, $ord++]);
                    }

                    $pdo->commit();
                    flash('success', __('msg_profile_updated'));
                    redirect_to(url('shared/edit-profile.php'));
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('[HireSwipe Edit Profile] ' . $e->getMessage());
                    $errors[] = __('err_generic');
                }
            }
        }
    }
    $prof = current_seeker_profile((int)$user['id']);
}

$activeNav = 'profile';
$showAppShell = true;
$useLeaflet = true;
$extraScripts = ['js/wizard.js'];
$pageTitle = 'Edit Profile';
include __DIR__ . '/../components/head.php';
include __DIR__ . '/../components/nav.php';
?>
<div class="mx-auto" style="max-width:780px;">
  <div class="d-flex align-items-center justify-content-between mb-4">
    <div>
      <h1 class="h4 fw-bold text-navy mb-0">Edit Profile</h1>
      <p class="small text-muted mb-0">Keep your <?= $role === 'employer' ? 'company' : 'candidate' ?> information up to date.</p>
    </div>
    <a href="<?= e(url('shared/profile.php')) ?>" class="btn btn-outline-navy btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger rounded-4 small">
      <ul class="mb-0 ps-3"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <!-- Picture / Logo Replacement (PDF K2) -->
  <div class="hs-card-flat p-4 mb-4">
    <h2 class="h6 fw-bold text-navy mb-3"><?= $role === 'employer' ? 'Company Logo' : 'Profile Picture' ?></h2>
    <form method="post" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="picture">
      <img src="<?= e(media_url($role === 'employer' ? $prof['logo_path'] : $prof['profile_picture_path'], $role === 'employer' ? 'logo' : 'avatar')) ?>"
           id="editPicPreview" class="<?= $role === 'employer' ? 'hs-logo-preview' : 'hs-crop-preview' ?>" style="width:86px;height:86px;" alt="">
      <div class="flex-grow-1" style="min-width:220px;">
        <input type="file" id="editPicInput" class="form-control mb-2" name="<?= $role === 'employer' ? 'logo' : 'profile_picture' ?>" accept="image/jpeg,image/png" required>
        <div class="small text-muted mb-2" id="editPicInfo">JPG or PNG, cropped square, max 1 MB.</div>
        <button type="submit" class="btn btn-navy btn-sm px-3">Update <?= $role === 'employer' ? 'Logo' : 'Picture' ?></button>
      </div>
    </form>
  </div>

  <?php if ($role === 'job_seeker'): ?>
    <!-- CV Replacement (PDF K4) -->
    <div class="hs-card-flat p-4 mb-4">
      <h2 class="h6 fw-bold text-navy mb-3">Curriculum Vitae (CV)</h2>
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-2 px-3 rounded-3 bg-light small">
        <span>
          <i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i>
          <strong><?= e($prof['cv_original_name'] ?: 'No CV uploaded') ?></strong>
          <?php if (!empty($prof['cv_size_bytes'])): ?>(<?= e(format_bytes((int)$prof['cv_size_bytes'])) ?>)<?php endif; ?>
        </span>
        <?php if (!empty($prof['cv_path'])): ?>
          <a href="<?= e(url('employer/view-cv.php?seeker_id=' . (int)$prof['id'])) ?>" class="text-navy fw-semibold">Download</a>
        <?php endif; ?>
      </div>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cv">
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <input type="file" id="editCvInput" name="cv_file" class="form-control flex-grow-1" style="max-width:360px;" accept="application/pdf" required>
          <button type="submit" class="btn btn-orange btn-sm px-3 py-2">Replace CV</button>
        </div>
        <div class="small text-muted mt-2" id="editCvLabel">PDF only, max 5 MB.</div>
      </form>
    </div>
  <?php endif; ?>

  <!-- Basic Details Form (PDF K3) -->
  <form method="post" class="hs-card p-4" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="details">
    <h2 class="h6 fw-bold text-navy mb-3">Basic Details</h2>

    <?php if ($role === 'employer'): ?>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label">Company Name</label>
          <input type="text" class="form-control" name="company_name" value="<?= e($prof['company_name']) ?>" maxlength="255" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Your Position</label>
          <input type="text" class="form-control" name="position" value="<?= e($prof['position']) ?>" maxlength="255" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Contact Phone</label>
          <input type="tel" class="form-control" name="contact_phone" value="<?= e($prof['contact_phone']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Company Email</label>
          <input type="email" class="form-control" name="company_email" value="<?= e($prof['company_email']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Industry</label>
          <select class="form-select" name="industry_id" required>
            <?php foreach ($industries as $ind): ?>
              <option value="<?= (int)$ind['id'] ?>" <?= (int)$prof['industry_id'] === (int)$ind['id'] ? 'selected' : '' ?>><?= e($ind['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Employment Type</label>
          <select class="form-select" name="employment_type" required>
            <?php foreach ($empTypes as $t): ?>
              <option value="<?= e($t) ?>" <?= $prof['employment_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Typical Salary ($)</label>
          <input type="number" class="form-control" name="salary" value="<?= e((int)$prof['salary']) ?>" min="1" required>
        </div>
      </div>

      <div class="mb-3">
        <?php
          $mapId = 'editEmpMap'; $addressInputName = 'address'; $latInputName = 'latitude'; $lngInputName = 'longitude';
          $addrVal = $prof['address']; $latVal = $prof['latitude']; $lngVal = $prof['longitude']; $mapLabel = 'Company Location';
          include __DIR__ . '/../components/map_picker.php';
        ?>
      </div>

      <div class="mb-4">
        <label class="form-label">Company / Hiring Detail</label>
        <textarea class="form-control" name="job_detail" rows="4" maxlength="2000" required><?= e($prof['job_detail']) ?></textarea>
      </div>
    <?php else: ?>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label">Full Name</label>
          <input type="text" class="form-control" name="full_name" value="<?= e($prof['full_name']) ?>" maxlength="255" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Age</label>
          <input type="number" class="form-control" name="age" value="<?= (int)$prof['age'] ?>" min="15" max="100" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Experience (yrs)</label>
          <input type="number" class="form-control" name="experience_years" value="<?= (int)$prof['experience_years'] ?>" min="0" max="80" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Nationality</label>
          <input type="text" class="form-control" name="nationality" value="<?= e($prof['nationality']) ?>" maxlength="255" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Qualification</label>
          <input type="text" class="form-control" name="qualification" value="<?= e($prof['qualification']) ?>" maxlength="255" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Expected Salary ($)</label>
          <input type="number" class="form-control" name="expected_salary" value="<?= (int)$prof['expected_salary'] ?>" min="1" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Employment Type</label>
          <select class="form-select" name="employment_type" required>
            <?php foreach ($empTypes as $t): ?>
              <option value="<?= e($t) ?>" <?= $prof['employment_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Work Type (Optional)</label>
          <select class="form-select" name="work_type">
            <option value="">Any</option>
            <?php foreach ($workTypes as $wt): ?>
              <option value="<?= e($wt) ?>" <?= $prof['work_type'] === $wt ? 'selected' : '' ?>><?= e($wt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="mb-3">
        <?php
          $mapId = 'editJsMap'; $addressInputName = 'address'; $latInputName = 'latitude'; $lngInputName = 'longitude';
          $addrVal = $prof['address']; $latVal = $prof['latitude']; $lngVal = $prof['longitude']; $mapLabel = 'Your Location';
          include __DIR__ . '/../components/map_picker.php';
        ?>
      </div>

      <div class="mb-3">
        <label class="form-label">Tickets &amp; Licences (up to 5, at least 1 required)</label>
        <div class="d-grid gap-2">
          <?php for ($i = 0; $i < 5; $i++): ?>
            <input type="text" class="form-control form-control-sm" name="ticket_titles[]"
                   value="<?= e($existingTickets[$i]['title'] ?? '') ?>" maxlength="255"
                   placeholder="Ticket <?= $i + 1 ?><?= $i === 0 ? ' (required)' : ' (optional)' ?>">
          <?php endfor; ?>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Industries (at least 1)</label>
        <div class="row g-2" style="max-height:200px;overflow-y:auto;">
          <?php foreach ($industries as $ind): ?>
            <div class="col-sm-6">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="industries[]" value="<?= (int)$ind['id'] ?>" id="ei_<?= (int)$ind['id'] ?>"
                       <?= in_array((int)$ind['id'], $selectedIndustries, true) ? 'checked' : '' ?>>
                <label class="form-check-label small" for="ei_<?= (int)$ind['id'] ?>"><?= e($ind['name']) ?></label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Optional Extras (PDF C10) -->
      <div class="mb-3">
        <label class="form-label">About You <span class="text-muted fw-normal">(optional)</span></label>
        <textarea class="form-control" name="about" rows="3" maxlength="2000"><?= e($prof['about'] ?? '') ?></textarea>
      </div>

      <div class="mb-4">
        <label class="form-label">What I Look For in a Company <span class="text-muted fw-normal">(optional)</span></label>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($allPrefs as $pr): ?>
            <input type="checkbox" class="btn-check" name="preferences[]" value="<?= (int)$pr['id'] ?>" id="pref_<?= (int)$pr['id'] ?>"
                   <?= in_array((int)$pr['id'], $selectedPrefs, true) ? 'checked' : '' ?>>
            <label class="btn btn-sm btn-outline-secondary rounded-pill" for="pref_<?= (int)$pr['id'] ?>"><?= e($pr['name']) ?></label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="d-flex justify-content-end gap-2">
      <a href="<?= e(url('shared/profile.php')) ?>" class="btn btn-light rounded-3 px-4">Cancel</a>
      <button type="submit" class="btn btn-orange px-4">Save Changes</button>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  initSquareImageUpload('editPicInput', 'editPicPreview', null, 'editPicInfo');
  if (document.getElementById('editCvInput')) {
    initPdfPreview('editCvInput', 'editCvLabel');
  }
});
</script>
<?php include __DIR__ . '/../components/footer.php'; ?>
