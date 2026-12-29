document.addEventListener('DOMContentLoaded', function () {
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
});

// ---------------------------------------------------------------------
// Added: confirmation dialogs, double-submit guard, reject-event modal
// ---------------------------------------------------------------------
document.addEventListener('submit', function (e) {
  var form = e.target;
  var message = form.getAttribute && form.getAttribute('data-confirm');
  if (message && !window.confirm(message)) {
    e.preventDefault();
    return;
  }
  // Disable submit buttons of POST forms right after submit so a double click can't send two requests.
  if (!e.defaultPrevented && (form.method || '').toLowerCase() === 'post') {
    setTimeout(function () {
      form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (b) { b.disabled = true; });
    }, 0);
  }
});

// Browsers restore a disabled button when the user comes back with the Back button.
window.addEventListener('pageshow', function (e) {
  if (e.persisted) {
    document.querySelectorAll('form button[disabled]').forEach(function (b) { b.disabled = false; });
  }
});

document.addEventListener('DOMContentLoaded', function () {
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
});
