/* OWH Time — shared utilities: base URL, API fetch, copy buttons,
   accessible city picker (native combobox; works without jQuery/Select2),
   directory filter, city-page mini converter. */
(function () {
  'use strict';

  var base = (document.body && document.body.dataset.baseUrl) || '';
  base = base.replace(/\/$/, '');
  // Path-only prefix for history URLs ('' in production root, '/time' locally).
  var basePath = '';
  try { basePath = new URL(base || location.origin).pathname.replace(/\/$/, ''); if (basePath === '/') basePath = ''; } catch (e) { basePath = ''; }

  function debounce(fn, ms) {
    var t = null;
    return function () { var args = arguments, ctx = this; clearTimeout(t); t = setTimeout(function () { fn.apply(ctx, args); }, ms); };
  }

  function fetchJson(url) {
    return fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, status: r.status, data: data }; }); });
  }

  function csrfToken() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  function flagEmoji(code) {
    if (!code || code.length !== 2) return '';
    return code.toUpperCase().split('').map(function (ch) {
      return String.fromCodePoint(127397 + ch.charCodeAt(0));
    }).join('');
  }

  function copyText(text, btn) {
    function done() { if (window.Toast) Toast.success('Copied to clipboard'); }
    function fallback() {
      var ta = document.createElement('textarea');
      ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy'); done(); } catch (e) { if (window.Toast) Toast.error('Copy failed — select the text manually'); }
      ta.remove();
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done, fallback);
    } else { fallback(); }
    if (btn) { var old = btn.textContent; btn.textContent = 'Copied'; setTimeout(function () { btn.textContent = old; }, 1500); }
  }

  /**
   * Attach an accessible combobox picker to (input, listEl).
   * onPick(cityObject) fires with the full /api/v1/cities row.
   */
  function attachPicker(input, listEl, onPick) {
    if (!input || !listEl) return;
    var items = [], active = -1;

    function render(rows) {
      items = rows; active = -1;
      listEl.innerHTML = '';
      rows.forEach(function (city, idx) {
        var li = document.createElement('li');
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', 'false');
        li.dataset.idx = String(idx);
        li.textContent = flagEmoji(city.country_code) + ' ' + city.name + ' — ' + city.country_name + ' (' + city.iana_timezone + ')';
        li.addEventListener('mousedown', function (ev) { ev.preventDefault(); choose(idx); });
        listEl.appendChild(li);
      });
      input.setAttribute('aria-expanded', rows.length ? 'true' : 'false');
    }
    function setActive(idx) {
      active = idx;
      Array.prototype.forEach.call(listEl.children, function (li, i) {
        li.setAttribute('aria-selected', i === idx ? 'true' : 'false');
      });
    }
    function choose(idx) {
      var city = items[idx];
      if (!city) return;
      listEl.innerHTML = ''; items = []; active = -1;
      input.setAttribute('aria-expanded', 'false');
      input.value = '';
      onPick(city);
    }
    var search = debounce(function () {
      var q = input.value.trim();
      if (q.length < 1) { render([]); return; }
      fetchJson(base + '/api/v1/cities?q=' + encodeURIComponent(q) + '&limit=12')
        .then(function (res) { if (res.ok) render(res.data.results || []); })
        .catch(function () { render([]); });
    }, 200);

    input.addEventListener('input', search);
    input.addEventListener('focus', function () { if (input.value.trim()) search(); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); setActive(Math.min(active + 1, items.length - 1)); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(Math.max(active - 1, 0)); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); choose(active); }
      else if (e.key === 'Escape') { listEl.innerHTML = ''; items = []; input.setAttribute('aria-expanded', 'false'); }
    });
  }

  window.OWH = {
    base: base,
    basePath: basePath,
    fetchJson: fetchJson,
    debounce: debounce,
    attachPicker: attachPicker,
    copyText: copyText,
    flagEmoji: flagEmoji,
    csrfToken: csrfToken
  };

  document.addEventListener('DOMContentLoaded', function () {
    // Copy-to-clipboard buttons anywhere ([data-copy])
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
      btn.addEventListener('click', function () { copyText(btn.getAttribute('data-copy') || '', btn); });
    });

    // Directory live filter (cities page): typing filters cards; Enter still submits to /search.
    var grid = document.querySelector('.directory-grid');
    if (grid) {
      var input = document.querySelector('.directory-grid') && document.querySelector('form[role="search"] input[name="q"]');
      var emptyNote = document.querySelector('[data-directory-empty]');
      if (input) {
        input.addEventListener('input', function () {
          var q = input.value.trim().toLowerCase();
          var visible = 0;
          grid.querySelectorAll('[data-city-card]').forEach(function (card) {
            var match = !q || (card.dataset.search || '').indexOf(q) !== -1;
            card.hidden = !match;
            if (match) visible++;
          });
          if (emptyNote) emptyNote.hidden = visible !== 0;
        });
      }
    }

    // City page mini-converter (browser Intl — same tz database rules as server)
    var mini = document.querySelector('[data-city-converter]');
    if (mini) {
      var localInput = mini.querySelector('[data-city-local]');
      var targetSel = mini.querySelector('[data-city-target]');
      var out = mini.querySelector('[data-city-result]');
      var btn = mini.querySelector('[data-city-convert]');
      var ianaEl = document.querySelector('[data-city-live]');
      var fromTz = ianaEl ? ianaEl.getAttribute('data-iana') : null;
      function wallToInstant(wall, tz) {
        // Interpret wall time in tz by iterative offset correction (Intl-based).
        var utcGuess = new Date(wall + ':00Z').getTime();
        if (isNaN(utcGuess)) utcGuess = new Date(wall).getTime();
        function offsetAt(ts) {
          var parts = new Intl.DateTimeFormat('en-US', { timeZone: tz, hour12: false, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' }).formatToParts(new Date(ts));
          var m = {};
          parts.forEach(function (p) { m[p.type] = p.value; });
          var asUTC = Date.UTC(+m.year, +m.month - 1, +m.day, +m.hour % 24, +m.minute, +m.second);
          return asUTC - Math.floor(ts / 1000) * 1000;
        }
        var ts = utcGuess - offsetAt(utcGuess);
        var ts2 = utcGuess - offsetAt(ts);
        return new Date(ts2);
      }
      if (btn && localInput && targetSel && fromTz) {
        btn.addEventListener('click', function () {
          try {
            var instant = wallToInstant(localInput.value, fromTz);
            var fmt = new Intl.DateTimeFormat('en-US', { timeZone: targetSel.value, weekday: 'long', hour: 'numeric', minute: '2-digit', timeZoneName: 'short' });
            out.textContent = localInput.value.replace('T', ' ') + ' ' + fromTz + ' → ' + fmt.format(instant) + ' (' + targetSel.value + ')';
          } catch (err) { out.textContent = 'Could not convert that time.'; }
        });
      }
    }

    // Account page: prefill saved-clocks input from this browser's clock list.
    var accInput = document.querySelector('[data-account-cities]');
    if (accInput) {
      try {
        var stored = JSON.parse(localStorage.getItem('owh.cities.v1') || 'null');
        if (Array.isArray(stored) && stored.length) accInput.value = stored.join(',');
      } catch (e) { /* ignore */ }
    }
  });
})();
