// QR attendance scanner: camera scan + manual entry -> POST /{portal}/attendance/scan
(function () {
  var app = document.getElementById('scanner-app');
  if (!app) return;

  var $ = function (id) { return document.getElementById(id); };
  var scanUrl = app.dataset.scanUrl;
  var csrf = document.querySelector('meta[name="csrf-token"]').content;
  var select = $('scanEvent'), resultCard = $('resultCard'), recentList = $('recentList');
  var startBtn = $('startBtn'), stopBtn = $('stopBtn'), manualForm = $('manualForm'), manualToken = $('manualToken');

  var scanner = null, running = false, starting = false, busy = false, lastText = '', lastSeen = 0;

  // Server "reason" -> [colour, icon, title]
  var RESULTS = {
    checked_in:    ['success', 'check-circle-fill', 'Successfully checked in'],
    duplicate:     ['dup', 'exclamation-triangle-fill', 'Already checked in'],
    invalid:       ['error', 'x-octagon-fill', 'Invalid QR code'],
    wrong_event:   ['error', 'calendar-x-fill', 'Wrong event'],
    cancelled:     ['error', 'slash-circle-fill', 'Cancelled registration'],
    forbidden:     ['error', 'shield-lock-fill', 'Unauthorized registration'],
    not_confirmed: ['error', 'hourglass-split', 'Not a confirmed registration'],
    window_closed: ['error', 'clock-fill', 'Check-in is closed']
  };

  function option() { return select.options[select.selectedIndex]; }

  function counters() {
    var opt = option();
    var checked = parseInt(opt.dataset.checked || '0', 10), total = parseInt(opt.dataset.total || '0', 10);
    $('checkedCount').textContent = checked;
    $('totalCount').textContent = total;
    $('checkedBar').style.width = (total ? Math.min(100, checked / total * 100) : 0) + '%';
    $('windowNote').textContent = opt.dataset.open === '1' ? 'Check-in is open for this event.'
      : 'Check-in is closed for this event. It runs ' + opt.dataset.window + '.';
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
    right.className = 'text-nowrap ' + (kind === 'success' ? 'text-success' : (kind === 'dup' ? 'text-warning' : 'text-danger'));
    right.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    li.appendChild(left); li.appendChild(right);
    recentList.insertBefore(li, recentList.firstChild);
    while (recentList.children.length > 8) recentList.removeChild(recentList.lastChild);
  }

  async function submit(token) {
    if (busy) return false;
    busy = true;
    var opt = option();   // remember the event this scan was made for
    try {
      var res = await fetch(scanUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ token: token, event_id: parseInt(opt.value, 10) })
      });
      var data = {};
      try { data = await res.json(); } catch (e) {}

      if (res.status === 401 || res.status === 419) {
        show('error', 'clock-history', 'Session expired', 'Reload the page and log in again.');
      } else if (res.status === 429) {
        show('dup', 'hourglass-split', 'Too many scans', 'Wait a moment, then scan again.');
      } else {
        var result = RESULTS[data.reason] || ['error', 'x-octagon-fill', 'Invalid QR code'];
        var detail = data.ok ? data.attendee + ', ' + data.event + ' at ' + data.time
          : (data.message || (data.errors ? Object.values(data.errors)[0][0] : 'The server could not process this code.'));
        show(result[0], result[1], result[2], detail);
        addRecent(result[0], data.ok ? data.attendee : detail);
        if (data.ok) {
          opt.dataset.checked = data.checked_in; opt.dataset.total = data.total;
          counters();
          if (navigator.vibrate) navigator.vibrate(80);
        }
      }
    } catch (err) {
      show('error', 'wifi-off', 'Network problem', 'Could not reach the server. Try again.');
      lastText = ''; // let the camera retry this ticket
    } finally {
      busy = false;
    }
    return true;
  }

  // The camera reports the same code many times a second: act once until it leaves the view.
  function onScan(text) {
    var now = Date.now();
    if (text === lastText && now - lastSeen < 3000) { lastSeen = now; return; }
    if (busy) return;
    lastText = text; lastSeen = now;
    submit(text);
  }

  function cameraProblem(title, detail) {
    show('camera', 'camera-video-off-fill', title, detail + ' You can still use manual entry below.');
  }

  async function startCamera() {
    if (running || starting) return;
    if (!window.isSecureContext) {
      return cameraProblem('Camera not available', 'Browsers only allow the camera over HTTPS or on localhost. Open this page with an https:// address.');
    }
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      return cameraProblem('Camera not available', 'This browser does not support camera access.');
    }
    if (typeof Html5Qrcode === 'undefined') {
      return cameraProblem('Camera not available', 'The scanner script did not load. Reload the page.');
    }
    starting = true; startBtn.disabled = true;
    var config = {
      fps: 10,
      qrbox: function (w, h) { var side = Math.max(50, Math.floor(Math.min(w, h) * 0.7)); return { width: side, height: side }; }
    };
    try {
      scanner = scanner || new Html5Qrcode('reader');
      try {
        await scanner.start({ facingMode: 'environment' }, config, onScan, function () {});
      } catch (first) {
        // Some desktops reject the facing-mode hint: fall back to the first listed camera.
        var cameras = await Html5Qrcode.getCameras();
        if (!cameras.length) throw first;
        await scanner.start(cameras[0].id, config, onScan, function () {});
      }
      running = true; lastText = '';
      startBtn.classList.add('d-none'); stopBtn.classList.remove('d-none');
      show('idle', 'upc-scan', 'Scanning', 'Hold a ticket inside the frame.');
    } catch (err) {
      var text = String((err && (err.name + ' ' + err.message)) || err);
      if (/NotAllowed|Permission|denied/i.test(text)) {
        cameraProblem('Camera permission denied', 'Allow camera access in your browser’s site settings, then press Start camera again.');
      } else {
        cameraProblem('Camera not available', 'No usable camera was found, or another app is using it.');
      }
    } finally {
      starting = false; startBtn.disabled = false;
    }
  }

  async function stopCamera() {
    if (scanner && running) { try { await scanner.stop(); scanner.clear(); } catch (e) {} }
    running = false; startBtn.classList.remove('d-none'); stopBtn.classList.add('d-none');
    show('idle', 'upc-scan', 'Ready to scan', 'Camera stopped.');
  }

  startBtn.addEventListener('click', startCamera);
  stopBtn.addEventListener('click', stopCamera);
  select.addEventListener('change', function () { lastText = ''; counters(); show('idle', 'upc-scan', 'Ready to scan', 'Event changed.'); });
  manualForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var value = manualToken.value.trim();
    if (!value) return;
    submit(value).then(function (sent) { if (sent) { manualToken.value = ''; manualToken.focus(); } });
  });
  window.addEventListener('pagehide', function () { if (scanner && running) scanner.stop().catch(function () {}); });

  counters();
})();
