/**
 * HireSwipe — Shared Frontend Utilities
 */
window.HireSwipe = (function () {
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const baseMeta = document.querySelector('meta[name="app-base"]');
  const CSRF = csrfMeta ? csrfMeta.getAttribute('content') : '';
  const BASE = baseMeta ? baseMeta.getAttribute('content') : '/HireSwipe';

  function url(path) {
    return BASE + '/' + String(path || '').replace(/^\/+/, '');
  }

  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  function toast(message, type = 'info') {
    const container = document.getElementById('hs-toast-container');
    if (!container) return;
    const colorMap = {
      success: 'bg-success text-white',
      danger: 'bg-danger text-white',
      error: 'bg-danger text-white',
      warning: 'bg-warning text-dark',
      info: 'bg-navy text-white'
    };
    const cls = colorMap[type] || colorMap.info;
    const iconMap = {
      success: 'bi-check-circle-fill',
      danger: 'bi-exclamation-octagon-fill',
      error: 'bi-exclamation-octagon-fill',
      warning: 'bi-exclamation-triangle-fill',
      info: 'bi-info-circle-fill'
    };
    const el = document.createElement('div');
    el.className = `toast align-items-center border-0 shadow-lg rounded-3 mb-2 show ${cls}`;
    el.setAttribute('role', 'alert');
    el.innerHTML = `<div class="d-flex align-items-center px-3 py-2 gap-2">
      <i class="bi ${iconMap[type] || iconMap.info}"></i>
      <div class="toast-body p-0 flex-grow-1 small fw-semibold">${escapeHtml(message)}</div>
      <button type="button" class="btn-close ${type === 'warning' ? '' : 'btn-close-white'} ms-2" aria-label="Close"></button>
    </div>`;
    el.querySelector('.btn-close').addEventListener('click', () => el.remove());
    container.appendChild(el);
    setTimeout(() => {
      el.classList.remove('show');
      setTimeout(() => el.remove(), 220);
    }, 4500);
  }

  function showMatchModal(message) {
    const textEl = document.getElementById('hsMatchText');
    if (textEl && message) textEl.textContent = message;
    const modalEl = document.getElementById('hsMatchModal');
    if (modalEl && window.bootstrap) {
      new bootstrap.Modal(modalEl).show();
    } else {
      toast(message || "It's a Match!", 'success');
    }
  }

  function confirmAction(message, title = 'Confirm Action', okText = 'Confirm', okClass = 'btn-danger') {
    return new Promise((resolve) => {
      const modalEl = document.getElementById('hsConfirmModal');
      if (!modalEl || !window.bootstrap) {
        resolve(window.confirm(message));
        return;
      }
      document.getElementById('hsConfirmTitle').textContent = title;
      document.getElementById('hsConfirmBody').textContent = message;
      const okBtn = document.getElementById('hsConfirmOk');
      okBtn.textContent = okText;
      okBtn.className = `btn rounded-3 fw-semibold ${okClass}`;
      const modal = new bootstrap.Modal(modalEl);
      let decided = false;
      const onOk = () => { decided = true; modal.hide(); resolve(true); };
      const onHide = () => {
        okBtn.removeEventListener('click', onOk);
        modalEl.removeEventListener('hidden.bs.modal', onHide);
        if (!decided) resolve(false);
      };
      okBtn.addEventListener('click', onOk);
      modalEl.addEventListener('hidden.bs.modal', onHide);
      modal.show();
    });
  }

  async function postJson(endpoint, data = {}) {
    const res = await fetch(endpoint, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': CSRF,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(data)
    });
    const json = await res.json().catch(() => ({ ok: false, message: 'Something went wrong please try again later.' }));
    if (!res.ok && json.ok !== false) {
      json.ok = false;
    }
    return json;
  }

  async function getJson(endpoint) {
    const res = await fetch(endpoint, {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    });
    return res.json().catch(() => ({ ok: false, message: 'Something went wrong please try again later.' }));
  }

  function debounce(fn, delay = 350) {
    let timer;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => fn.apply(this, args), delay);
    };
  }

  function formatNumberCommas(val) {
    const digits = String(val || '').replace(/[^\d]/g, '');
    if (!digits) return '';
    return Number(digits).toLocaleString('en-US');
  }

  function formatBytes(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
    if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return bytes + ' B';
  }

  function updateNotifBadges(count) {
    document.querySelectorAll('.hs-notif-count').forEach((el) => {
      el.textContent = count;
      el.classList.toggle('d-none', count <= 0);
    });
  }

  // Bind server flash messages, salary live previews, and confirm-delete forms
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.hs-server-flash').forEach((el) => {
      toast(el.dataset.message, el.dataset.type || 'info');
    });

    // Live thousand-separator preview for salary fields
    document.querySelectorAll('[data-salary-preview]').forEach((input) => {
      const target = document.querySelector(input.dataset.salaryPreview);
      const update = () => {
        if (!target) return;
        const formatted = formatNumberCommas(input.value);
        target.textContent = formatted ? '$' + formatted : '';
      };
      input.addEventListener('input', update);
      update();
    });

    // Character limit counters & feedback
    document.querySelectorAll('[data-char-limit]').forEach((el) => {
      const max = parseInt(el.dataset.charLimit, 10) || parseInt(el.getAttribute('maxlength'), 10);
      const counter = document.querySelector(el.dataset.charCounter);
      const update = () => {
        if (counter && max) {
          counter.textContent = `${el.value.length} / ${max}`;
          counter.classList.toggle('text-danger', el.value.length >= max);
        }
      };
      el.addEventListener('input', update);
      update();
    });

    // Confirm forms marked with data-confirm
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', async (ev) => {
        if (form.dataset.confirmed === '1') return;
        ev.preventDefault();
        const ok = await confirmAction(
          form.dataset.confirm,
          form.dataset.confirmTitle || 'Confirm Delete',
          form.dataset.confirmOk || 'Delete',
          'btn-danger'
        );
        if (ok) {
          form.dataset.confirmed = '1';
          form.submit();
        }
      });
    });
  });

  return { CSRF, BASE, url, escapeHtml, toast, showMatchModal, confirmAction, postJson, getJson, debounce, formatNumberCommas, formatBytes, updateNotifBadges };
})();
