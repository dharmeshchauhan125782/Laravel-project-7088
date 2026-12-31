// Analytics dashboard: fetches JSON from /analytics/data and renders theme-aware Chart.js charts.
(function () {
  if (typeof Chart === 'undefined' || !window.ANALYTICS) return;

  var charts = {}, lastData = null, controller = null;

  function palette() {
    var c = window.CEMSTheme ? window.CEMSTheme.chartColors() : {
      text: '#64748b',
      grid: 'rgba(100, 116, 139, 0.14)',
      surface: '#ffffff',
      primary: '#4f46e5',
      secondary: '#7c3aed',
      accent: '#06b6d4',
      success: '#059669',
      warning: '#d97706',
      danger: '#dc2626',
    };
    return {
      c: c,
      list: [c.primary, c.secondary, c.accent, c.success, c.warning, c.danger, '#3b82f6', '#ec4899'],
      softPrimary: c.primary === '#818cf8' ? 'rgba(129, 140, 248, 0.16)' : 'rgba(79, 70, 229, 0.13)',
      softAccent: c.accent === '#22d3ee' ? 'rgba(34, 211, 238, 0.15)' : 'rgba(6, 182, 212, 0.12)',
      lavender: c.primary === '#818cf8' ? 'rgba(129, 140, 248, 0.35)' : '#c7d2fe',
    };
  }

  // Draws "No data" text when a chart has nothing to show.
  var noData = {
    id: 'noData',
    afterDraw: function (chart) {
      var has = chart.data.datasets.some(function (d) { return d.data.some(function (v) { return v > 0; }); });
      if (has) return;
      var ctx = chart.ctx, a = chart.chartArea;
      if (!a) return;
      var p = palette();
      ctx.save(); ctx.textAlign = 'center'; ctx.fillStyle = p.c.text; ctx.font = "500 14px 'Inter', sans-serif";
      ctx.fillText('No data for this selection', (a.left + a.right) / 2, (a.top + a.bottom) / 2);
      ctx.restore();
    }
  };
  Chart.register(noData);

  function make(id, config) {
    var el = document.getElementById(id);
    if (!el) return;
    if (charts[id]) { charts[id].destroy(); }
    charts[id] = new Chart(el, config);
  }

  function openEvent(ids) {
    return function (evt, els) {
      if (els.length) window.location.href = window.ANALYTICS.eventUrl + '/' + ids[els[0].index];
    };
  }
  function pointer() {
    return function (evt, els) { evt.native.target.style.cursor = els.length ? 'pointer' : 'default'; };
  }

  function render(d) {
    lastData = d;
    var p = palette();
    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.color = p.c.text;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;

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
          { label: 'New registrations', data: d.timeline.registered, borderColor: p.c.primary, backgroundColor: p.softPrimary, fill: true, tension: .35, pointRadius: d.timeline.labels.length > 40 ? 0 : 3, borderWidth: 2.5 },
          { label: 'Check-ins', data: d.timeline.attended, borderColor: p.c.accent, backgroundColor: p.softAccent, fill: true, tension: .35, pointRadius: d.timeline.labels.length > 40 ? 0 : 3, borderWidth: 2.5 }
        ]
      },
      options: {
        interaction: { mode: 'index', intersect: false },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: p.c.grid } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } } },
        plugins: { legend: { position: 'bottom' } }
      }
    });

    // 2. Popular events (stacked horizontal)
    var pop = d.popular;
    make('chartPopular', {
      type: 'bar',
      data: { labels: pop.labels, datasets: [
        { label: 'Confirmed', data: pop.confirmed, backgroundColor: p.c.primary, borderRadius: 5 },
        { label: 'Waitlisted', data: pop.waitlisted, backgroundColor: p.c.warning, borderRadius: 5 }
      ] },
      options: {
        indexAxis: 'y',
        scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: p.c.grid } }, y: { stacked: true, grid: { display: false } } },
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: {
            title: function (items) { return pop.full_names[items[0].dataIndex]; },
            footer: function (items) { return 'Capacity: ' + pop.capacity[items[0].dataIndex]; }
          } }
        },
        onClick: openEvent(pop.ids), onHover: pointer()
      }
    });

    // 3. Registered vs attended
    var a = d.attendance;
    make('chartAttendance', {
      type: 'bar',
      data: { labels: a.labels, datasets: [
        { label: 'Registered', data: a.registered, backgroundColor: p.lavender, borderRadius: 5 },
        { label: 'Attended', data: a.attended, backgroundColor: p.c.success, borderRadius: 5 }
      ] },
      options: {
        scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: p.c.grid } }, x: { grid: { display: false } } },
        plugins: {
          legend: { position: 'bottom' },
          tooltip: { callbacks: {
            title: function (items) { return a.full_names[items[0].dataIndex]; },
            footer: function (items) {
              var i = items[0].dataIndex; return a.registered[i] ? 'Attendance: ' + Math.round(a.attended[i] / a.registered[i] * 100) + '%' : '';
            }
          } }
        },
        onClick: openEvent(a.ids), onHover: pointer()
      }
    });

    // 4. Category doughnut
    var c = d.categories;
    make('chartCategory', {
      type: 'doughnut',
      data: { labels: c.labels, datasets: [{ data: c.registrations, backgroundColor: p.list, borderWidth: 2, borderColor: p.c.surface }] },
      options: { cutout: '60%', plugins: { legend: { position: 'bottom' } } }
    });

    renderCategoryBar();
  }

  function renderCategoryBar() {
    if (!lastData) return;
    var p = palette();
    var c = lastData.categories;
    var rate = document.getElementById('metricRate').checked;
    var datasets = rate
      ? [{ label: 'Attendance rate (%)', data: c.attendance_rate, backgroundColor: p.c.success, borderRadius: 5 }]
      : [
          { label: 'Events', data: c.events, backgroundColor: p.lavender, borderRadius: 5 },
          { label: 'Registrations', data: c.registrations, backgroundColor: p.c.primary, borderRadius: 5 },
          { label: 'Attended', data: c.attended, backgroundColor: p.c.accent, borderRadius: 5 }
        ];
    make('chartCategoryBar', {
      type: 'bar',
      data: { labels: c.labels, datasets: datasets },
      options: {
        scales: { y: { beginAtZero: true, max: rate ? 100 : undefined, ticks: { precision: 0 }, grid: { color: p.c.grid } }, x: { grid: { display: false } } },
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
  window.addEventListener('cems:themechange', function () { if (lastData) render(lastData); });
  load();
})();
