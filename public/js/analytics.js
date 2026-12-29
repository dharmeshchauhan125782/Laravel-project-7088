// Analytics dashboard: fetches JSON from /analytics/data and renders Chart.js charts.
(function () {
  if (typeof Chart === 'undefined' || !window.ANALYTICS) return;

  var PURPLE = '#5b3a8c', SAFFRON = '#f08a24', GREEN = '#2f855a', RED = '#c53030', LAVENDER = '#b9a6d6';
  var PALETTE = ['#5b3a8c', '#f08a24', '#2f855a', '#3b82c4', '#c53030', '#b9a6d6', '#d4a017', '#6b6578'];
  var charts = {}, lastData = null, controller = null;

  Chart.defaults.font.family = "'Figtree', system-ui, sans-serif";
  Chart.defaults.color = '#6b6578';
  Chart.defaults.maintainAspectRatio = false;
  Chart.defaults.plugins.legend.labels.usePointStyle = true;

  // Draws "No data" text when a chart has nothing to show.
  var noData = {
    id: 'noData',
    afterDraw: function (chart) {
      var has = chart.data.datasets.some(function (d) { return d.data.some(function (v) { return v > 0; }); });
      if (has) return;
      var ctx = chart.ctx, a = chart.chartArea;
      ctx.save(); ctx.textAlign = 'center'; ctx.fillStyle = '#9a93a8'; ctx.font = "500 14px 'Figtree', sans-serif";
      ctx.fillText('No data for this selection', (a.left + a.right) / 2, (a.top + a.bottom) / 2);
      ctx.restore();
    }
  };
  Chart.register(noData);

  function make(id, config) {
    if (charts[id]) { charts[id].destroy(); }
    charts[id] = new Chart(document.getElementById(id), config);
  }

  function openEvent(ids) {
    return function (evt, els) {
      if (els.length) window.location.href = window.ANALYTICS.eventUrl + '/' + ids[els[0].index];
    };
  }
  function pointer(ids) {
    return function (evt, els) { evt.native.target.style.cursor = els.length ? 'pointer' : 'default'; };
  }

  function render(d) {
    lastData = d;

    // KPIs
    var k = d.kpis;
    document.querySelectorAll('[data-kpi]').forEach(function (el) {
      var key = el.dataset.kpi, v = k[key];
      el.textContent = key === 'attendance_rate' ? v + '%' : Number(v).toLocaleString();
    });
    document.getElementById('updatedAt').textContent = '· updated ' + d.generated_at;

    // 1. Timeline
    make('chartTimeline', {
      type: 'line',
      data: {
        labels: d.timeline.labels,
        datasets: [
          { label: 'New registrations', data: d.timeline.registered, borderColor: PURPLE, backgroundColor: 'rgba(91,58,140,.12)', fill: true, tension: .3, pointRadius: d.timeline.labels.length > 40 ? 0 : 3, borderWidth: 2 },
          { label: 'Check-ins', data: d.timeline.attended, borderColor: SAFFRON, backgroundColor: 'rgba(240,138,36,.12)', fill: true, tension: .3, pointRadius: d.timeline.labels.length > 40 ? 0 : 3, borderWidth: 2 }
        ]
      },
      options: {
        interaction: { mode: 'index', intersect: false },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } } },
        plugins: { legend: { position: 'bottom' } }
      }
    });

    // 2. Popular events (stacked horizontal)
    var p = d.popular;
    make('chartPopular', {
      type: 'bar',
      data: { labels: p.labels, datasets: [
        { label: 'Confirmed', data: p.confirmed, backgroundColor: PURPLE, borderRadius: 4 },
        { label: 'Waitlisted', data: p.waitlisted, backgroundColor: SAFFRON, borderRadius: 4 }
      ] },
      options: {
        indexAxis: 'y',
        scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }, y: { stacked: true, grid: { display: false } } },
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: {
            title: function (items) { return p.full_names[items[0].dataIndex]; },
            footer: function (items) { return 'Capacity: ' + p.capacity[items[0].dataIndex]; }
          } }
        },
        onClick: openEvent(p.ids), onHover: pointer(p.ids)
      }
    });

    // 3. Registered vs attended
    var a = d.attendance;
    make('chartAttendance', {
      type: 'bar',
      data: { labels: a.labels, datasets: [
        { label: 'Registered', data: a.registered, backgroundColor: LAVENDER, borderRadius: 4 },
        { label: 'Attended', data: a.attended, backgroundColor: GREEN, borderRadius: 4 }
      ] },
      options: {
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } },
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: {
            title: function (items) { return a.full_names[items[0].dataIndex]; },
            footer: function (items) {
              var i = items[0].dataIndex; return a.registered[i] ? 'Attendance: ' + Math.round(a.attended[i] / a.registered[i] * 100) + '%' : '';
            }
          } }
        },
        onClick: openEvent(a.ids), onHover: pointer(a.ids)
      }
    });

    // 4. Category doughnut
    var c = d.categories;
    make('chartCategory', {
      type: 'doughnut',
      data: { labels: c.labels, datasets: [{ data: c.registrations, backgroundColor: PALETTE, borderWidth: 2, borderColor: '#fff' }] },
      options: { cutout: '58%', plugins: { legend: { position: 'bottom' } } }
    });

    renderCategoryBar();
  }

  function renderCategoryBar() {
    if (!lastData) return;
    var c = lastData.categories;
    var rate = document.getElementById('metricRate').checked;
    var datasets = rate
      ? [{ label: 'Attendance rate (%)', data: c.attendance_rate, backgroundColor: GREEN, borderRadius: 4 }]
      : [
          { label: 'Events', data: c.events, backgroundColor: LAVENDER, borderRadius: 4 },
          { label: 'Registrations', data: c.registrations, backgroundColor: PURPLE, borderRadius: 4 },
          { label: 'Attended', data: c.attended, backgroundColor: SAFFRON, borderRadius: 4 }
        ];
    make('chartCategoryBar', {
      type: 'bar',
      data: { labels: c.labels, datasets: datasets },
      options: {
        scales: { y: { beginAtZero: true, max: rate ? 100 : undefined, ticks: { precision: 0 } }, x: { grid: { display: false } } },
        plugins: { legend: { position: 'bottom' } }
      }
    });
  }

  function load() {
    if (controller) controller.abort();
    controller = new AbortController();
    var boxes = document.querySelectorAll('.chart-box');
    boxes.forEach(function (b) { b.classList.add('is-loading'); });
    var err = document.getElementById('analyticsError');
    err.classList.add('d-none');

    var params = new URLSearchParams({ days: document.getElementById('fDays').value });
    var cat = document.getElementById('fCategory').value;
    if (cat) params.set('category', cat);

    fetch(window.ANALYTICS.dataUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(render)
      .catch(function (e) {
        if (e.name === 'AbortError') return;
        err.textContent = 'Could not load analytics (' + e.message + '). Please reload the page.';
        err.classList.remove('d-none');
      })
      .finally(function () { boxes.forEach(function (b) { b.classList.remove('is-loading'); }); });
  }

  document.getElementById('fDays').addEventListener('change', load);
  document.getElementById('fCategory').addEventListener('change', load);
  document.querySelectorAll('input[name="catMetric"]').forEach(function (r) { r.addEventListener('change', renderCategoryBar); });
  load();
})();
