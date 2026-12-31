// Theme & Sidebar preference helpers (runs immediately for crisp state sync)
(function () {
  function getTheme() {
    return document.documentElement.getAttribute('data-theme') || 'light';
  }

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    document.documentElement.setAttribute('data-bs-theme', theme);
    try { localStorage.setItem('cems-theme', theme); } catch (e) {}
    window.dispatchEvent(new CustomEvent('cems:themechange', { detail: { theme: theme } }));
  }

  window.CEMSTheme = {
    get: getTheme,
    set: applyTheme,
    isDark: function () { return getTheme() === 'dark'; },
    chartColors: function () {
      var dark = getTheme() === 'dark';
      return {
        text: dark ? '#94a3b8' : '#64748b',
        grid: dark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(100, 116, 139, 0.14)',
        surface: dark ? '#131c31' : '#ffffff',
        primary: dark ? '#818cf8' : '#4f46e5',
        secondary: dark ? '#a78bfa' : '#7c3aed',
        accent: dark ? '#22d3ee' : '#06b6d4',
        success: dark ? '#34d399' : '#059669',
        warning: dark ? '#fbbf24' : '#d97706',
        danger: dark ? '#f87171' : '#dc2626',
      };
    }
  };

  document.addEventListener('DOMContentLoaded', function () {
    // Sync collapsible sidebar class from initial head flag
    if (document.documentElement.classList.contains('sidebar-collapsed-init')) {
      document.body.classList.add('sidebar-collapsed');
      document.documentElement.classList.remove('sidebar-collapsed-init');
    }

    // Theme toggle buttons (works across topbar, guest bar & auth pages)
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        applyTheme(getTheme() === 'dark' ? 'light' : 'dark');
      });
    });

    // Desktop sidebar collapse toggle
    var collapseBtn = document.getElementById('sidebarCollapseBtn');
    if (collapseBtn) {
      collapseBtn.addEventListener('click', function () {
        var collapsed = document.body.classList.toggle('sidebar-collapsed');
        try { localStorage.setItem('cems-sidebar-collapsed', collapsed ? '1' : '0'); } catch (e) {}
      });
    }

    // Show/Hide password toggles on auth & registration forms
    document.querySelectorAll('.btn-toggle-password').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var targetId = btn.getAttribute('data-target');
        var input = targetId ? document.getElementById(targetId) : btn.parentElement.querySelector('input');
        if (!input) return;
        var isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        var icon = btn.querySelector('i');
        if (icon) {
          icon.classList.toggle('bi-eye', !isHidden);
          icon.classList.toggle('bi-eye-slash', isHidden);
        }
      });
    });

    // Delete confirmation modal: fill in the event name and form action.
    var modalEl = document.getElementById('deleteModal');
    if (modalEl) {
      modalEl.addEventListener('show.bs.modal', function (e) {
        var btn = e.relatedTarget;
        modalEl.querySelector('#deleteEventName').textContent = btn.getAttribute('data-name');
        modalEl.querySelector('#deleteForm').setAttribute('action', btn.getAttribute('data-action'));
      });
    }

    // End time must be after start time (instant feedback; server still validates).
    var start = document.getElementById('start_time');
    var end = document.getElementById('end_time');
    if (start && end) {
      var check = function () {
        end.setCustomValidity(start.value && end.value && end.value <= start.value
          ? 'End time must be later than start time.' : '');
      };
      start.addEventListener('change', check);
      end.addEventListener('change', check);
    }

    // Dismiss success alerts automatically.
    document.querySelectorAll('.alert-success[data-autohide]').forEach(function (el) {
      setTimeout(function () { bootstrap.Alert.getOrCreateInstance(el).close(); }, 5000);
    });

    // Reject modal handler
    var rejectModal = document.getElementById('rejectModal');
    if (rejectModal) {
      rejectModal.addEventListener('show.bs.modal', function (e) {
        var btn = e.relatedTarget;
        rejectModal.querySelector('#rejectEventName').textContent = btn.getAttribute('data-name');
        rejectModal.querySelector('#rejectForm').setAttribute('action', btn.getAttribute('data-action'));
        rejectModal.querySelector('#rejection_reason').value = '';
      });
      rejectModal.addEventListener('shown.bs.modal', function () {
        rejectModal.querySelector('#rejection_reason').focus();
      });
    }

    // Live event poster preview before saving.
    var posterInput = document.getElementById('poster');
    var previewWrap = document.getElementById('posterPreviewWrap');
    var previewImg = document.getElementById('posterPreviewImg');
    var previewLabel = document.getElementById('posterPreviewLabel');
    var emptyHint = document.getElementById('posterEmptyHint');
    var removeBox = document.getElementById('remove_poster');
    var dropzone = document.getElementById('posterDropzone');

    if (posterInput && previewWrap && previewImg) {
      posterInput.addEventListener('change', function () {
        var file = posterInput.files && posterInput.files[0];
        if (!file) return;
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        var blocked = ['svg', 'svgz', 'php', 'phtml', 'phar', 'html', 'htm', 'js', 'exe', 'sh', 'bat'];
        if (blocked.includes(ext) || file.type === 'image/svg+xml' || (file.type && !file.type.startsWith('image/'))) {
          posterInput.setCustomValidity('Please select a valid image file (JPG, PNG, WEBP, GIF, BMP, TIFF, AVIF, HEIC, etc.).');
          return;
        }
        posterInput.setCustomValidity('');
        if (removeBox) removeBox.checked = false;
        var sizeLabel = file.size >= 1024 * 1024
          ? (file.size / (1024 * 1024)).toFixed(2) + ' MB'
          : Math.max(1, Math.round(file.size / 1024)) + ' KB';
        var reader = new FileReader();
        reader.onload = function (ev) {
          previewImg.onload = function () {
            if (previewLabel) {
              var dims = previewImg.naturalWidth && previewImg.naturalHeight
                ? ' · ' + previewImg.naturalWidth + '×' + previewImg.naturalHeight + 'px'
                : '';
              previewLabel.textContent = 'Preview: ' + file.name + ' (' + sizeLabel + dims + ')';
            }
          };
          previewImg.onerror = function () {
            if (previewLabel) previewLabel.textContent = 'Selected: ' + file.name + ' (' + sizeLabel + ') — preview unavailable in browser, ready to upload.';
          };
          previewImg.src = ev.target.result;
          previewWrap.classList.remove('d-none');
          if (emptyHint) emptyHint.classList.add('d-none');
          if (previewLabel) previewLabel.textContent = 'Preview: ' + file.name + ' (' + sizeLabel + ')';
        };
        reader.readAsDataURL(file);
      });
      if (removeBox) {
        removeBox.addEventListener('change', function () {
          previewWrap.style.opacity = removeBox.checked ? '0.3' : '1';
        });
      }
      if (dropzone) {
        ['dragenter', 'dragover'].forEach(function (evName) {
          dropzone.addEventListener(evName, function () { dropzone.classList.add('is-dragover'); });
        });
        ['dragleave', 'drop'].forEach(function (evName) {
          dropzone.addEventListener(evName, function () { dropzone.classList.remove('is-dragover'); });
        });
      }
    }
  });
})();

// Confirmation dialogs & double-submit guard
document.addEventListener('submit', function (e) {
  var form = e.target;
  var message = form.getAttribute && form.getAttribute('data-confirm');
  if (message && !window.confirm(message)) {
    e.preventDefault();
    return;
  }
  if (!e.defaultPrevented && (form.method || '').toLowerCase() === 'post') {
    setTimeout(function () {
      form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (b) { b.disabled = true; });
    }, 0);
  }
});

// Restore disabled submit buttons when navigating via Back/Forward cache.
window.addEventListener('pageshow', function (e) {
  if (e.persisted) {
    document.querySelectorAll('form button[disabled]').forEach(function (b) { b.disabled = false; });
  }
});
