<?php
/**
 * Shared Footer & Mobile Bottom Navigation
 */
$showAppShell = !empty($showAppShell);
$activeNav = $activeNav ?? 'home';
$navRole = active_role();
if ($showAppShell):
  if ($navRole === 'employer') {
      $bItems = [
          ['key' => 'home',      'label' => 'Home',      'icon' => 'bi-house-door',   'url' => url('employer/home.php')],
          ['key' => 'post',      'label' => 'Post Job',  'icon' => 'bi-plus-square',  'url' => url('employer/post-job.php')],
          ['key' => 'interview', 'label' => 'Interview', 'icon' => 'bi-camera-video', 'url' => url('shared/interviews.php')],
          ['key' => 'profile',   'label' => 'Profile',   'icon' => 'bi-person-circle','url' => url('shared/profile.php')],
      ];
  } else {
      $bItems = [
          ['key' => 'home',      'label' => 'Home',      'icon' => 'bi-house-door',   'url' => url('job-seeker/home.php')],
          ['key' => 'apply',     'label' => 'Apply',     'icon' => 'bi-briefcase',    'url' => url('job-seeker/apply.php')],
          ['key' => 'interview', 'label' => 'Interview', 'icon' => 'bi-camera-video', 'url' => url('shared/interviews.php')],
          ['key' => 'profile',   'label' => 'Profile',   'icon' => 'bi-person-circle','url' => url('shared/profile.php')],
      ];
  }
?>
    </main>
  </div>
</div>

<!-- Mobile Bottom Navigation -->
<nav class="hs-bottom-nav d-lg-none" aria-label="Primary navigation">
  <?php foreach ($bItems as $bi): ?>
    <a href="<?= e($bi['url']) ?>" class="hs-bottom-item <?= $activeNav === $bi['key'] ? 'active' : '' ?>">
      <i class="bi <?= e($bi['icon']) ?><?= $activeNav === $bi['key'] && $bi['icon'] !== 'bi-person-circle' ? '-fill' : '' ?>"></i>
      <span><?= e($bi['label']) ?></span>
    </a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php include __DIR__ . '/modals.php'; ?>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<?php if (!empty($useLeaflet)): ?>
<script src="<?= e(asset('vendor/leaflet/leaflet.js')) ?>"></script>
<script src="<?= e(asset('js/map-picker.js')) ?>"></script>
<?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)): ?>
  <?php foreach ((array)$extraScripts as $src): ?>
    <script src="<?= e(asset($src)) ?>?v=1.2"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
