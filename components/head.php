<?php
$pageTitle = $pageTitle ?? app_config('app_name', 'HireSwipe');
$extraHead = $extraHead ?? '';
$csrfMeta = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrfMeta) ?>">
  <meta name="app-base" content="<?= e(rtrim(url(''), '/')) ?>">
  <title><?= e($pageTitle) ?> — HireSwipe</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
  <?php if (!empty($useLeaflet)): ?>
  <link rel="stylesheet" href="<?= e(asset('vendor/leaflet/leaflet.css')) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>?v=2.0">
  <?= $extraHead ?>
</head>
<body>
<div id="hs-toast-container" class="hs-toast-container"></div>
<?php foreach (consume_flashes() as $f): ?>
  <div class="d-none hs-server-flash" data-type="<?= e($f['type']) ?>" data-message="<?= e($f['message']) ?>"></div>
<?php endforeach; ?>
