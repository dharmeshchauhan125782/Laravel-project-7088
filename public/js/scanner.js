// QR attendance scanner: camera scan + manual entry -> POST /attendance/scan
(function () {
  var app = document.getElementById('scanner-app');
  if (!app) return;

  var scanUrl = app.dataset.scanUrl;
  var csrf = document.querySelector('meta[name="csrf-token"]').content;
  var select = document.getElementById('scanEvent');
  var resultCard = document.getElementById('resultCard');
  var recentList = document.getElementById('recentList');
  var startBtn = document.getElementById('startBtn');
  var stopBtn = document.getElementById('stopBtn');
  var cameraError = document.getElementById('cameraError');
  var manualForm = document.getElementById('manualForm');
  var manualToken = document.getElementById('manualToken');

  var scanner = null, running = false, busy = false, lastText = '', lastAt = 0;

  function counters() {
    var opt = select.options[select.selectedIndex];
    var checked = parseInt(opt.dataset.checked || '0', 10), total = parseInt(opt.dataset.total || '0', 10);
    document.getElementById('checkedCount').textContent = checked;
    document.getElementById('totalCount').textContent = total;
    document.getElementById('checkedBar').style.width = (total ? Math.min(100, checked / total * 100) : 0) + '%';
  }

  function show(kind, icon, title, detail) {
    resultCard.className = 'scan-result scan-' + kind;
    resultCard.innerHTML = '';
    var i = document.createElement('i'); i.className = 'bi bi-' + icon;
    var box = document.createElement('div');
    var strong = document.createElement('strong'); strong.textContent = title;
    var small = document.createElement('div'); small.className = 'small'; small.textContent = detail || '';
    box.appendChild(strong); box.appendChild(small);
    resultCard.appendChild(i); resultCard.appendChild(box);
  }

  function addRecent(kind, text) {
    if (recentList.firstElementChild && recentList.firstElementChild.classList.contains('text-muted')) recentList.innerHTML = '';
    var li = document.createElement('li');
    li.className = 'd-flex justify-content-between gap-2 py-1 border-bottom';
    var left = document.createElement('span'); left.textContent = text;
    var right = document.createElement('span');
    right.className = kind === 'success' ? 'text-success' : (kind === 'dup' ? 'text-warning' : 'text-danger');
    right.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    li.appendChild(left); li.appendChild(right);
    recentList.insertBefore(li, recentList.firstChild);
    while (recentList.children.length > 8) recentList.removeChild(recentList.lastChild);
  }

  async function submit(token) {
    if (busy) return;
    busy = true;
    try {
      var res = await fetch(scanUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ token: token, event_id: parseInt(select.value, 10) })
      });
      var data = {};
      try { data = await res.json(); } catch (e) {}

      if (res.ok && data.ok) {
        show('success', 'check-circle-fill', data.attendee + ' – checked in', data.event + ' · ' + data.time);
        addRecent('success', data.attendee);
        var opt = select.options[select.selectedIndex];
        opt.dataset.checked = data.checked_in; opt.dataset.total = data.total;
        counters();
        if (navigator.vibrate) navigator.vibrate(80);
      } else if (res.status === 409) {
        show('dup', 'exclamation-triangle-fill', 'Already checked in', data.message);
        addRecent('dup', data.message || 'Duplicate scan');
      } else if (res.status === 419) {
        show('error', 'clock-history', 'Session expired', 'Reload the page and log in again.');
      } else {
        show('error', 'x-octagon-fill', 'Not accepted', data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Unexpected error.'));
        addRecent('error', data.message || 'Rejected scan');
      }
    } catch (err) {
      show('error', 'wifi-off', 'Network problem', 'Could not reach the server. Try again.');
    } finally {
      busy = false;
    }
  }

  function onScan(text) {
    var now = Date.now();
    if (text === lastText && now - lastAt < 4000) return; // ignore the same code while the camera still sees it
    lastText = text; lastAt = now;
    submit(text);
  }

  async function startCamera() {
    cameraError.classList.add('d-none');
    if (typeof Html5Qrcode === 'undefined') {
      cameraError.textContent = 'The scanner library could not be loaded (check your internet connection). You can still enter codes manually.';
      cameraError.classList.remove('d-none'); return;
    }
    try {
      scanner = scanner || new Html5Qrcode('reader');
      await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 240, height: 240 } }, onScan, function () {});
      running = true; startBtn.classList.add('d-none'); stopBtn.classList.remove('d-none');
      show('idle', 'upc-scan', 'Scanning…', 'Hold a ticket in front of the camera.');
    } catch (err) {
      cameraError.textContent = 'Camera unavailable: ' + (err && err.message ? err.message : err) + '. Camera access requires HTTPS or localhost and your permission.';
      cameraError.classList.remove('d-none');
    }
  }

  async function stopCamera() {
    if (scanner && running) { try { await scanner.stop(); scanner.clear(); } catch (e) {} }
    running = false; startBtn.classList.remove('d-none'); stopBtn.classList.add('d-none');
  }

  startBtn.addEventListener('click', startCamera);
  stopBtn.addEventListener('click', stopCamera);
  select.addEventListener('change', function () { counters(); show('idle', 'upc-scan', 'Ready to scan', 'Event changed.'); });
  manualForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var value = manualToken.value.trim();
    if (!value) return;
    submit(value).then(function () { manualToken.value = ''; manualToken.focus(); });
  });
  window.addEventListener('beforeunload', function () { if (scanner && running) scanner.stop().catch(function () {}); });

  counters();
})();
