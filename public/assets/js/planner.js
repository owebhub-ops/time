/* OWH Time — meeting planner.
   Server renders the initial grid; this script adds live "now" line,
   column hover readout, instant re-gridding via /api/v1/planner,
   best-slot surfacing, share-URL copy and PNG export (html2canvas if loaded). */
(function () {
  'use strict';

  var gridEl = document.querySelector('[data-plan-grid]');
  if (!gridEl) return;
  var OWH = window.OWH || {};
  var base = OWH.base || '';
  var basePath = OWH.basePath || '';

  var form = document.querySelector('[data-plan-form]');
  var citiesInput = document.querySelector('[data-plan-cities]');
  var startSel = document.querySelector('[data-plan-start]');
  var endSel = document.querySelector('[data-plan-end]');
  var dateInput = document.querySelector('[data-plan-date]');
  var chipsBox = document.querySelector('[data-plan-chips]');
  var searchInput = document.querySelector('[data-plan-search]');
  var searchResults = document.querySelector('[data-plan-results]');
  var hoverEl = document.querySelector('[data-plan-hover]');
  var bestPanel = document.querySelector('[data-plan-best-results]');
  var overlapBox = document.querySelector('[data-plan-overlap]');
  var saveCitiesInput = document.querySelector('[data-plan-save-cities]');

  var statusIcon = { business: '●', borderline: '◐', night: '☾', outside: '○' };
  var statusLabel = { business: 'Business hours', borderline: 'Edge of business hours', night: 'Nighttime', outside: 'Outside business hours' };
  var lastGrid = null;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function slugs() {
    return citiesInput ? citiesInput.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean) : [];
  }
  function setSlugs(list) {
    if (citiesInput) citiesInput.value = list.join(',');
    if (saveCitiesInput) saveCitiesInput.value = list.join(',');
  }

  function renderChips() {
    if (!chipsBox || !lastGrid) return;
    chipsBox.innerHTML = '';
    lastGrid.cities.forEach(function (city) {
      var chip = el('span', 'city-chip plan-chip');
      chip.appendChild(document.createTextNode(city.name + ' '));
      var btn = el('button', null, '×');
      btn.type = 'button';
      btn.setAttribute('aria-label', 'Remove ' + city.name);
      btn.addEventListener('click', function () {
        setSlugs(slugs().filter(function (s) { return s !== city.slug; }));
        fetchGrid();
      });
      chip.appendChild(btn);
      chipsBox.appendChild(chip);
    });
  }

  function renderGrid(data) {
    lastGrid = data;
    gridEl.innerHTML = '';
    gridEl.dataset.anchorDate = data.anchor_date;

    gridEl.appendChild(el('div', 'plan-corner', 'UTC →'));
    data.columns.forEach(function (col) {
      var h = el('div', 'plan-hour mono', String(col.utc_hour).padStart(2, '0'));
      h.setAttribute('role', 'columnheader');
      h.dataset.planHour = String(col.utc_hour);
      gridEl.appendChild(h);
    });

    data.cities.forEach(function (city, ci) {
      var label = el('div', 'plan-city-label');
      label.setAttribute('role', 'rowheader');
      var link = el('a', null, city.name);
      link.href = base + '/city/' + encodeURIComponent(city.slug);
      var tz = el('span', 'plan-city-tz mono', city.iana);
      label.appendChild(link); label.appendChild(tz);
      gridEl.appendChild(label);

      data.columns.forEach(function (col) {
        var cellData = col.per_city[ci];
        var cell = el('div', 'plan-cell cell-' + cellData.status + (col.all_business ? ' cell-all-business' : ''));
        cell.setAttribute('role', 'gridcell');
        cell.tabIndex = 0;
        cell.dataset.utcHour = String(col.utc_hour);
        cell.dataset.city = city.slug;
        cell.dataset.status = cellData.status;
        cell.dataset.localTime = cellData.time;
        cell.dataset.localDate = cellData.date;
        cell.setAttribute('aria-label',
          city.name + ' at ' + cellData.time + ' ' + cellData.abbreviation +
          ' (UTC hour ' + String(col.utc_hour).padStart(2, '0') + '): ' + statusLabel[cellData.status]);
        cell.appendChild(el('span', null, statusIcon[cellData.status] || ''));
        gridEl.appendChild(cell);
      });
    });

    var line = el('div', 'plan-now-line');
    line.setAttribute('data-plan-now-line', '');
    line.setAttribute('aria-hidden', 'true');
    gridEl.appendChild(line);

    renderOverlap(data);
    renderChips();
    positionNowLine();
    if (bestPanel) bestPanel.hidden = true;
  }

  function renderOverlap(data) {
    if (!overlapBox) return;
    overlapBox.innerHTML = '';
    if (data.has_common) {
      overlapBox.appendChild(el('h2', 'section-title', 'Common business hours'));
      var ul = el('ul', 'overlap-list');
      data.overlap_ranges.forEach(function (r) {
        var li = el('li', 'mono', r.label);
        ul.appendChild(li);
      });
      overlapBox.appendChild(ul);
    } else if (data.closest_window) {
      overlapBox.appendChild(el('h2', 'section-title', 'No common slot for everyone'));
      var p = el('p');
      p.appendChild(document.createTextNode('Closest 1-hour window: '));
      var strong = el('strong', 'mono', data.closest_window.label);
      strong.setAttribute('data-plan-closest', '');
      p.appendChild(strong);
      p.appendChild(document.createTextNode(' (' + data.closest_window.business_count + ' of ' + data.cities.length +
        ' cities in business hours; it minimises how many people are at night.)'));
      overlapBox.appendChild(p);
    }
    var best = el('div', 'best-slots');
    best.setAttribute('data-plan-best-results', '');
    best.hidden = true;
    best.appendChild(el('h3', null, 'Best slots'));
    var ol = el('ol');
    (data.best_slots || []).forEach(function (slot) {
      var li = el('li');
      li.appendChild(el('span', 'mono', slot.utc_label + ' UTC'));
      li.appendChild(document.createTextNode(' — ' + slot.business_count + '/' + data.cities.length + ' in business hours '));
      var times = el('span', 'best-times mono',
        slot.per_city.map(function (c) { return c.time; }).join(' · '));
      li.appendChild(times);
      ol.appendChild(li);
    });
    best.appendChild(ol);
    overlapBox.appendChild(best);
    bestPanel = best;
  }

  function fetchGrid() {
    var list = slugs();
    if (list.length < 2) {
      if (window.Toast) Toast.error('Pick at least two cities for the planner.');
      return Promise.resolve();
    }
    if (list.length > 8) list = list.slice(0, 8);
    var params = '?cities=' + encodeURIComponent(list.join(',')) +
      '&start=' + encodeURIComponent(startSel.value) +
      '&end=' + encodeURIComponent(endSel.value) +
      (dateInput && dateInput.value ? '&date=' + encodeURIComponent(dateInput.value) : '');
    return OWH.fetchJson(base + '/api/v1/planner' + params)
      .then(function (res) {
        if (!res.ok) { if (window.Toast) Toast.error((res.data && res.data.error) || 'Could not build the grid.'); return; }
        renderGrid(res.data);
        var share = '?cities=' + list.join(',') + '&hours=' + startSel.value + '-' + endSel.value +
          (dateInput && dateInput.value ? '&date=' + dateInput.value : '');
        if (history.replaceState) { try { history.replaceState(null, '', basePath + '/plan' + share); } catch (e) { /* ignore */ } }
      })
      .catch(function () { if (window.Toast) Toast.error('Planner request failed — check your connection.'); });
  }

  // ---------- now line ----------
  function positionNowLine() {
    var line = gridEl.querySelector('[data-plan-now-line]');
    if (!line || !gridEl.offsetWidth) return;
    var anchor = gridEl.dataset.anchorDate;
    var now = new Date();
    if (anchor) {
      var anchorDate = new Date(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate());
      var gridStart = new Date(anchor + 'T00:00:00Z').getTime();
      var frac = (now.getTime() - gridStart) / 86400000;
      if (frac < 0 || frac > 1) {
        // Grid is for another UTC day: use the current UTC time-of-day fraction.
        frac = (now.getUTCHours() + now.getUTCMinutes() / 60 + now.getUTCSeconds() / 3600) / 24;
        void anchorDate;
      }
      var labelW = 168;
      var corner = gridEl.querySelector('.plan-corner');
      if (corner) labelW = corner.offsetWidth;
      var w = gridEl.offsetWidth - labelW;
      line.style.left = (labelW + frac * w) + 'px';
      line.style.display = '';
    }
  }
  window.addEventListener('resize', positionNowLine);
  setInterval(positionNowLine, 30000);

  // ---------- hover / focus readout ----------
  function describeHour(utcHour) {
    var cells = gridEl.querySelectorAll('[data-utc-hour="' + utcHour + '"]');
    if (!cells.length) return;
    var parts = [];
    cells.forEach(function (cell) {
      parts.push(cell.dataset.city + ' ' + cell.dataset.localTime + ' (' + (statusLabel[cell.dataset.status] || '') + ')');
    });
    var label = String(utcHour).padStart(2, '0') + ':00 UTC — ' + parts.join(' · ');
    if (hoverEl) hoverEl.textContent = label;
    gridEl.querySelectorAll('.cell-hovered').forEach(function (c) { c.classList.remove('cell-hovered'); });
    cells.forEach(function (c) { c.classList.add('cell-hovered'); });
  }
  gridEl.addEventListener('mouseover', function (e) {
    var cell = e.target.closest ? e.target.closest('[data-utc-hour]') : null;
    if (cell) describeHour(cell.dataset.utcHour);
  });
  gridEl.addEventListener('focusin', function (e) {
    var cell = e.target.closest ? e.target.closest('[data-utc-hour]') : null;
    if (cell) describeHour(cell.dataset.utcHour);
  });

  // ---------- toolbar ----------
  var bestBtn = document.querySelector('[data-plan-best]');
  if (bestBtn) bestBtn.addEventListener('click', function () {
    if (bestPanel) {
      bestPanel.hidden = false;
      bestPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    if (lastGrid) {
      gridEl.querySelectorAll('.cell-best').forEach(function (c) { c.classList.remove('cell-best'); });
      lastGrid.best_slots.forEach(function (slot) {
        gridEl.querySelectorAll('[data-utc-hour="' + slot.utc_hour + '"]').forEach(function (c) { c.classList.add('cell-best'); });
      });
    }
    if (window.Toast) Toast.success('Best slots highlighted in the grid.');
  });

  var copyBtn = document.querySelector('[data-plan-copy-url]');
  if (copyBtn) copyBtn.addEventListener('click', function () { OWH.copyText(location.href, copyBtn); });

  var imgBtn = document.querySelector('[data-plan-image]');
  if (imgBtn) imgBtn.addEventListener('click', function () {
    var target = document.getElementById('plan-grid');
    if (!target) return;
    if (window.html2canvas) {
      window.html2canvas(target, { backgroundColor: '#ffffff' }).then(function (canvas) {
        var a = document.createElement('a');
        a.download = 'owh-plan.png';
        a.href = canvas.toDataURL('image/png');
        a.click();
      }).catch(function () { if (window.Toast) Toast.error('Image export failed — use Print instead.'); });
    } else {
      if (window.Toast) Toast.warning('Image export unavailable (library blocked?) — use Print / Save as PDF.');
      window.print();
    }
  });

  // ---------- form + picker ----------
  if (form) {
    form.addEventListener('submit', function (e) { e.preventDefault(); fetchGrid(); });
  }
  if (chipsBox) {
    chipsBox.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-plan-remove]') : null;
      if (!btn) return;
      setSlugs(slugs().filter(function (s) { return s !== btn.getAttribute('data-plan-remove'); }));
      fetchGrid();
    });
  }
  if (searchInput && searchResults && OWH.attachPicker) {
    OWH.attachPicker(searchInput, searchResults, function (city) {
      var list = slugs();
      if (list.indexOf(city.slug) === -1) list.push(city.slug);
      setSlugs(list.slice(0, 8));
      fetchGrid();
    });
  }

  positionNowLine();
  // Re-position after fonts/layout settle.
  window.addEventListener('load', positionNowLine);
})();
