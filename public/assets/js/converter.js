/* OWH Time — timezone converter page.
   GET /api/v1/convert is authoritative (server IANA database); results are
   also rendered server-side for no-JS visitors. This script upgrades the
   form to instant conversion and keeps the URL a shareable permalink. */
(function () {
  'use strict';

  var form = document.querySelector('[data-converter-form]');
  if (!form) return;
  var OWH = window.OWH || {};
  var base = OWH.base || '';
  var basePath = OWH.basePath || '';

  var fromSel = form.querySelector('[data-converter-from]');
  var localInput = form.querySelector('[data-converter-local]');
  var toInput = form.querySelector('[data-converter-to]');
  var resultsBox = document.querySelector('[data-converter-results]');
  var permalinkEl = form.querySelector('[data-converter-permalink]');

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  function render(data) {
    if (!resultsBox || !data) return;
    resultsBox.innerHTML = '';

    (data.warnings || []).forEach(function (w) {
      var alert = el('div', 'alert alert-warning', w);
      alert.setAttribute('role', 'alert');
      resultsBox.appendChild(alert);
    });

    var src = data.source;
    var heading = el('h2', 'section-title-lg');
    heading.appendChild(document.createTextNode(src.time_12h + ' '));
    var abbr = el('span', 'mono', src.abbreviation); heading.appendChild(abbr);
    heading.appendChild(document.createTextNode(' in ' + src.iana));
    var sub = el('span', 'result-sub', src.weekday + ', ' + src.date);
    heading.appendChild(sub);
    resultsBox.appendChild(heading);

    var rows = el('div', 'result-rows');
    (data.results || []).forEach(function (row) {
      var art = el('article', 'result-row');
      var main = el('div', 'result-main');
      main.appendChild(el('span', 'result-tz mono', row.iana));
      main.appendChild(el('span', 'result-time mono', row.time_12h + ' ' + row.abbreviation));
      if (row.day_label) main.appendChild(el('span', 'day-label', row.day_label));
      var meta = el('div', 'result-meta',
        row.weekday + ', ' + row.date + ' · UTC' + row.offset +
        ' · ' + (row.offset_diff_minutes >= 0 ? '+' : '') + row.offset_diff_minutes +
        ' min vs source' + (row.is_dst ? ' · DST' : ''));
      var btn = el('button', 'btn btn-sm btn-ghost', 'Copy');
      btn.type = 'button';
      btn.addEventListener('click', function () {
        OWH.copyText(row.time_12h + ' ' + row.abbreviation + ' (' + row.iana + ')' + (row.day_label ? ' ' + row.day_label : ''), btn);
      });
      art.appendChild(main); art.appendChild(meta); art.appendChild(btn);
      rows.appendChild(art);
    });
    resultsBox.appendChild(rows);

    if (data.permalink && permalinkEl) permalinkEl.textContent = data.permalink;
    if (data.permalink && history.replaceState) {
      try { history.replaceState(null, '', basePath + data.permalink); } catch (e) { /* API returned path */ }
    }
  }

  function renderError(message) {
    if (!resultsBox) return;
    resultsBox.innerHTML = '';
    var alert = el('div', 'alert alert-danger', message);
    alert.setAttribute('role', 'alert');
    resultsBox.appendChild(alert);
  }

  function convert() {
    var fromTz = fromSel.value;
    var wall = localInput.value;
    var tos = toInput.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    if (!wall || !tos.length) { renderError('Enter a date/time and at least one target timezone.'); return; }
    var url = base + '/api/v1/convert?from=' + encodeURIComponent(wall) +
      '&from_tz=' + encodeURIComponent(fromTz) +
      '&to=' + encodeURIComponent(tos.join(','));
    OWH.fetchJson(url).then(function (res) {
      if (!res.ok) { renderError((res.data && res.data.error) || 'Conversion failed.'); return; }
      render(res.data);
      if (window.Toast) Toast.success('Converted to ' + tos.length + ' timezone(s)');
    }).catch(function () { renderError('Conversion failed — check your connection and try again.'); });
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); convert(); });

  // City chips append their IANA zone to the target list.
  form.querySelectorAll('[data-converter-add]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var tz = chip.getAttribute('data-converter-add');
      var current = toInput.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
      if (current.indexOf(tz) === -1) current.push(tz);
      toInput.value = current.join(', ');
      convert();
    });
  });

  var nowBtn = form.querySelector('[data-converter-now]');
  if (nowBtn) nowBtn.addEventListener('click', function () {
    var tz = fromSel.value;
    var parts = {};
    new Intl.DateTimeFormat('en-CA', { timeZone: tz, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
      .formatToParts(new Date()).forEach(function (p) { parts[p.type] = p.value; });
    localInput.value = parts.year + '-' + parts.month + '-' + parts.day + 'T' + parts.hour + ':' + parts.minute;
    convert();
  });
})();
