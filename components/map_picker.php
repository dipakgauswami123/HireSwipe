<?php
/**
 * Reusable Leaflet + OpenStreetMap Map Picker Partial
 * Variables expected: $mapId, $addressInputName, $latInputName, $lngInputName, $addrVal, $latVal, $lngVal
 */
$mapId = $mapId ?? 'hsMap';
$addressInputName = $addressInputName ?? 'address';
$latInputName = $latInputName ?? 'latitude';
$lngInputName = $lngInputName ?? 'longitude';
$addrVal = $addrVal ?? '';
$latVal = ($latVal !== null && $latVal !== '') ? $latVal : '-33.8688';
$lngVal = ($lngVal !== null && $lngVal !== '') ? $lngVal : '151.2093';
$mapLabel = $mapLabel ?? 'Location Address';
?>
<div class="hs-map-picker" data-map-id="<?= e($mapId) ?>" data-lat="<?= e($latVal) ?>" data-lng="<?= e($lngVal) ?>">
  <label class="form-label" for="<?= e($mapId) ?>_address"><?= e($mapLabel) ?> <span class="text-danger">*</span></label>
  <div class="input-group mb-2">
    <input type="text" class="form-control" id="<?= e($mapId) ?>_address" name="<?= e($addressInputName) ?>"
           value="<?= e($addrVal) ?>" maxlength="255" placeholder="Type address, suburb, or city..." required>
    <button type="button" class="btn btn-soft-navy" id="<?= e($mapId) ?>_search_btn" title="Find on map">
      <i class="bi bi-geo-alt-fill me-1"></i> Find
    </button>
  </div>
  <div id="<?= e($mapId) ?>" class="hs-map-box mb-2"></div>
  <div class="d-flex flex-wrap justify-content-between align-items-center small text-muted gap-2">
    <span><i class="bi bi-hand-index-thumb me-1"></i> Click map or drag pin to refine exact coordinates.</span>
    <span class="font-monospace" id="<?= e($mapId) ?>_coords_label"><?= e(number_format((float)$latVal, 5)) ?>, <?= e(number_format((float)$lngVal, 5)) ?></span>
  </div>
  <input type="hidden" name="<?= e($latInputName) ?>" id="<?= e($mapId) ?>_lat" value="<?= e($latVal) ?>">
  <input type="hidden" name="<?= e($lngInputName) ?>" id="<?= e($mapId) ?>_lng" value="<?= e($lngVal) ?>">
</div>
