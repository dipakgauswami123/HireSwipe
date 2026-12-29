/**
 * HireSwipe — Step-by-Step Setup Wizard + Square Image Cropper/Compressor + CV Preview + Ticket Repeater
 */
window.initWizard = function (formId, validateStepFn) {
  const form = document.getElementById(formId);
  if (!form) return;

  const steps = Array.from(form.querySelectorAll('.hs-wizard-step'));
  const total = steps.length;
  let current = 0;

  const progressFill = document.getElementById('wizardProgressFill');
  const stepText = document.getElementById('wizardStepText');
  const btnPrev = document.getElementById('wizardPrev');
  const btnNext = document.getElementById('wizardNext');
  const btnSubmit = document.getElementById('wizardSubmit');

  function showStep(index) {
    steps.forEach((s, i) => s.classList.toggle('active', i === index));
    current = index;
    const pct = Math.round(((current + 1) / total) * 100);
    if (progressFill) progressFill.style.width = pct + '%';
    if (stepText) stepText.textContent = `Step ${current + 1} of ${total}`;
    if (btnPrev) btnPrev.style.visibility = current === 0 ? 'hidden' : 'visible';
    if (btnNext) btnNext.classList.toggle('d-none', current === total - 1);
    if (btnSubmit) btnSubmit.classList.toggle('d-none', current !== total - 1);

    // Refresh Leaflet map when entering location step
    const mapContainer = steps[current].querySelector('.hs-map-picker');
    if (mapContainer) {
      const m = window.hsMaps && window.hsMaps[mapContainer.dataset.mapId];
      if (m && m.map) setTimeout(() => m.map.invalidateSize(), 120);
      else if (window.initMapPicker) setTimeout(() => window.initMapPicker(mapContainer), 120);
    }

    const firstInput = steps[current].querySelector('input:not([type="hidden"]), select, textarea');
    if (firstInput && firstInput.type !== 'radio' && firstInput.type !== 'checkbox' && firstInput.type !== 'file') {
      setTimeout(() => firstInput.focus({ preventScroll: true }), 80);
    }
  }

  function showError(msg) {
    const errBox = steps[current].querySelector('.hs-step-error');
    if (errBox) {
      errBox.textContent = msg;
      errBox.classList.remove('d-none');
    } else {
      HireSwipe.toast(msg, 'danger');
    }
  }

  function clearError() {
    const errBox = steps[current].querySelector('.hs-step-error');
    if (errBox) errBox.classList.add('d-none');
  }

  if (btnPrev) {
    btnPrev.addEventListener('click', () => {
      if (current > 0) showStep(current - 1);
    });
  }

  if (btnNext) {
    btnNext.addEventListener('click', () => {
      clearError();
      const err = validateStepFn ? validateStepFn(current, steps[current], form) : null;
      if (err) {
        showError(err);
        return;
      }
      if (current < total - 1) showStep(current + 1);
    });
  }

  form.addEventListener('submit', (e) => {
    clearError();
    const err = validateStepFn ? validateStepFn(current, steps[current], form) : null;
    if (err) {
      e.preventDefault();
      showError(err);
    }
  });

  showStep(0);
};

/**
 * Square crop & client-side compress image to JPG/PNG <= 1MB before upload.
 */
window.initSquareImageUpload = function (inputId, previewId, hiddenDataId, infoId) {
  const input = document.getElementById(inputId);
  const preview = document.getElementById(previewId);
  const info = document.getElementById(infoId);
  if (!input) return;

  input.addEventListener('change', () => {
    const file = input.files && input.files[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
      HireSwipe.toast('Please upload a JPG or PNG image.', 'danger');
      input.value = '';
      return;
    }

    const reader = new FileReader();
    reader.onload = (ev) => {
      const img = new Image();
      img.onload = () => {
        const size = Math.min(img.width, img.height, 800);
        const sx = (img.width - Math.min(img.width, img.height)) / 2;
        const sy = (img.height - Math.min(img.width, img.height)) / 2;
        const sSide = Math.min(img.width, img.height);

        const canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, size, size);
        ctx.drawImage(img, sx, sy, sSide, sSide, 0, 0, size, size);

        const outputType = file.type === 'image/png' && file.size < 900000 ? 'image/png' : 'image/jpeg';
        canvas.toBlob((blob) => {
          if (!blob) return;
          if (blob.size > 1048576) {
            canvas.toBlob((blob2) => {
              if (!blob2) return;
              applyBlob(blob2, 'cropped.jpg');
            }, 'image/jpeg', 0.72);
          } else {
            applyBlob(blob, outputType === 'image/png' ? 'cropped.png' : 'cropped.jpg');
          }
        }, outputType, 0.85);
      };
      img.src = ev.target.result;
    };
    reader.readAsDataURL(file);

    function applyBlob(blob, filename) {
      if (preview) preview.src = URL.createObjectURL(blob);
      if (info) info.textContent = `Ready: ${filename} (${HireSwipe.formatBytes(blob.size)})`;
      try {
        const dt = new DataTransfer();
        dt.items.add(new File([blob], filename, { type: blob.type }));
        input.files = dt.files;
      } catch (err) {
        // Older browsers fallback to original file
      }
    }
  });
};

/**
 * PDF CV selection preview (shows file name and KB/MB size)
 */
window.initPdfPreview = function (inputId, labelId) {
  const input = document.getElementById(inputId);
  const label = document.getElementById(labelId);
  if (!input || !label) return;
  input.addEventListener('change', () => {
    const file = input.files && input.files[0];
    if (!file) {
      label.textContent = 'No file selected';
      return;
    }
    const ext = file.name.split('.').pop().toLowerCase();
    if (ext !== 'pdf') {
      HireSwipe.toast('Please upload a PDF file only.', 'danger');
      input.value = '';
      label.textContent = 'No file selected';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      HireSwipe.toast('PDF file must be at most 5 MB.', 'danger');
      input.value = '';
      label.textContent = 'No file selected';
      return;
    }
    label.innerHTML = `<i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> <strong>${HireSwipe.escapeHtml(file.name)}</strong> (${HireSwipe.formatBytes(file.size)})`;
  });
};
