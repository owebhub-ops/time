/* OWH Time — live world clock.
   Ticks client-side with Intl.DateTimeFormat (browser IANA database).
   Server time is synced every 60s via /api/v1/now and interpolated between
   syncs — no per-second requests. Selections persist in localStorage. */
(function () {
  'use strict';

  var grid = document.querySelector('[data-clock-grid]');
  var liveEls = Array.prototype.slice.call(document.querySelectorAll('[data-city-live]'));
  var directoryEls = Array.prototype.slice.call(document.querySelectorAll('[data-directory-time]'));
  var nowLocalEl = document.querySelector('[data-now-local]');
  var nowLocalTzEl = document.querySelector('[data-now-local-tz]');
  var nowUtcEl = document.querySelector('[data-now-utc]');
  if (!grid && !liveEls.length && !directoryEls.length && !nowLocalEl) return;

  var OWH = window.OWH || { base: '', fetchJson: function () { return Promise.reject(); }, attachPicker: function () {}, flagEmoji: function () { return ''; } };
  var skewMs = 0; // server time − client time, learned from /api/v1/now

  function now() { return new Date(Date.now() + skewMs); }
  function syncServerTime() {
    return OWH.fetchJson(OWH.base + '/api/v1/now?tz=UTC')
      .then(function (res) {
        if (res.ok && res.data && typeof res.data.server_ts === 'number') {
          skewMs = res.data.server_ts * 1000 - Date.now();
        }
      })
      .catch(function () { /* keep ticking on local time */ });
  }

  // ---------- formatters (cached per timezone) ----------
  var fmtCache = {};
  function getFormatter(tz, use12h) {
    var key = tz + '|' + (use12h ? '12' : '24');
    if (!fmtCache[key]) {
      fmtCache[key] = {
        time: new Intl.DateTimeFormat('en-US', { timeZone: tz, hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: use12h }),
        date: new Intl.DateTimeFormat('en-US', { timeZone: tz, weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }),
        hour: new Intl.DateTimeFormat('en-US', { timeZone: tz, hour: '2-digit', hourCycle: 'h23' }),
        abbr: new Intl.DateTimeFormat('en-US', { timeZone: tz, timeZoneName: 'short', hour: '2-digit' }),
        offset: new Intl.DateTimeFormat('en-US', { timeZone: tz, timeZoneName: 'longOffset', hour: '2-digit' }),
        parts: new Intl.DateTimeFormat('en-US', { timeZone: tz, hour12: false, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' })
      };
    }
    return fmtCache[key];
  }
  function localHour(tz, date) {
    var parts = getFormatter(tz, true).parts.formatToParts(date);
    var h = 0, m = 0;
    parts.forEach(function (p) { if (p.type === 'hour') h = parseInt(p.value, 10) % 24; if (p.type === 'minute') m = parseInt(p.value, 10); });
    return h + m / 60;
  }
  function abbrOf(tz, date) {
    var name = '';
    getFormatter(tz, true).abbr.formatToParts(date).forEach(function (p) { if (p.type === 'timeZoneName') name = p.value; });
    return name || tz;
  }
  function offsetOf(tz, date) {
    var name = '';
    getFormatter(tz, true).offset.formatToParts(date).forEach(function (p) { if (p.type === 'timeZoneName') name = p.value; });
    return name ? 'UTC' + name.replace('GMT', '') : '';
  }
  function statusOf(hour) {
    if (hour >= 9 && hour < 18) return 'business';
    if ((hour >= 7 && hour < 9) || (hour >= 18 && hour < 20)) return 'borderline';
    if (hour >= 22 || hour < 7) return 'night';
    return 'outside';
  }
  var statusIcon = { business: '●', borderline: '◐', night: '☾', outside: '○' };
  var statusLabel = { business: 'Business hours', borderline: 'Edge of business hours', night: 'Nighttime', outside: 'Outside business hours' };
  var dstCache = {};

  // ---------- preferences ----------
  var use12h = localStorage.getItem('owh.12h') !== '0';
  var bizOnly = localStorage.getItem('owh.bizOnly') === '1';
  var toggle12 = document.querySelector('[data-toggle-12h]');
  var toggleBiz = document.querySelector('[data-toggle-business]');

  // ---------- city state ----------
  var metaCache = {};
  try { metaCache = JSON.parse(localStorage.getItem('owh.cityMeta.v1') || '{}'); } catch (e) { metaCache = {}; }
  function saveMeta(city) {
    metaCache[city.slug] = city;
    try { localStorage.setItem('owh.cityMeta.v1', JSON.stringify(metaCache)); } catch (e) { /* private mode */ }
  }
  function currentSlugs() {
    return Array.prototype.slice.call(grid.querySelectorAll('.clock-card')).map(function (c) { return c.dataset.slug; });
  }
  function persistSlugs() {
    try { localStorage.setItem('owh.cities.v1', JSON.stringify(currentSlugs())); } catch (e) { /* ignore */ }
  }
  function applyBizFilter() {
    var anyVisible = false;
    grid.querySelectorAll('.clock-card').forEach(function (card) {
      var show = !bizOnly || card.dataset.status === 'business';
      card.hidden = !show;
      if (show) anyVisible = true;
    });
    var empty = document.querySelector('[data-clock-empty]');
    if (empty) empty.hidden = anyVisible;
  }

  function paintCard(card, date) {
    var tz = card.dataset.iana;
    if (!tz) return;
    var f = getFormatter(tz, use12h);
    var hour = localHour(tz, date);
    var status = statusOf(hour);
    card.dataset.status = status;
    var timeEl = card.querySelector('[data-clock-time]');
    if (timeEl) {
      // Keep the abbr span, replace the leading text node content via spans:
      var abbrEl = timeEl.querySelector('.clock-abbr');
      var formatted = f.time.format(date);
      if (abbrEl) { timeEl.childNodes[0].textContent = formatted + ' '; abbrEl.textContent = abbrOf(tz, date); }
      else { timeEl.textContent = formatted + ' ' + abbrOf(tz, date); }
    }
    var dateEl = card.querySelector('[data-clock-date]');
    if (dateEl) dateEl.textContent = f.date.format(date);
    var offEl = card.querySelector('[data-clock-offset]');
    if (offEl) offEl.textContent = offsetOf(tz, date);
    var dstEl = card.querySelector('[data-clock-dst]');
    if (dstEl) {
      // DST status from the zone's own seasonal offsets (Jan vs Jul), cached per day.
      if (!dstCache[tz] || dstCache[tz].day !== date.toDateString()) {
        try {
          var janTs = Date.UTC(date.getUTCFullYear(), 0, 15, 12);
          var julTs = Date.UTC(date.getUTCFullYear(), 6, 15, 12);
          var janOff = offsetOf(tz, new Date(janTs));
          var julOff = offsetOf(tz, new Date(julTs));
          dstCache[tz] = { day: date.toDateString(), observes: janOff !== julOff, janOff: janOff, julOff: julOff };
        } catch (e) { dstCache[tz] = { day: date.toDateString(), observes: false }; }
      }
      var info = dstCache[tz];
      if (!info.observes) dstEl.textContent = 'No DST';
      else {
        var nowOff = offsetOf(tz, date);
        // DST offset is the larger of the two seasonal offsets (clocks forward).
        var dstOff = info.janOff > info.julOff ? info.janOff : info.julOff;
        dstEl.textContent = nowOff === dstOff ? 'DST active' : 'Standard time';
      }
    }
    var dot = card.querySelector('.biz-dot');
    if (dot) { dot.className = 'biz-dot biz-' + status; dot.textContent = statusIcon[status]; dot.title = statusLabel[status]; dot.setAttribute('aria-label', statusLabel[status]); }
  }

  function tick(announce) {
    var date = now();
    if (grid) {
      var cards = grid.querySelectorAll('.clock-card');
      cards.forEach(function (card) { paintCard(card, date); });
      applyBizFilter();
      if (announce) {
        var announceEl = document.querySelector('[data-clock-announce]');
        if (announceEl && cards.length) {
          var first = cards[0];
          var f = getFormatter(first.dataset.iana, use12h);
          announceEl.textContent = first.dataset.name + ' ' + f.time.format(date);
        }
      }
    }
    liveEls.forEach(function (el) {
      var tz = el.getAttribute('data-iana');
      if (!tz) return;
      var f = getFormatter(tz, use12h);
      var abbrSpan = el.querySelector('.city-abbr');
      if (abbrSpan) { el.childNodes[0].textContent = f.time.format(date) + ' '; abbrSpan.textContent = abbrOf(tz, date); }
      else el.textContent = f.time.format(date) + ' ' + abbrOf(tz, date);
    });
    if (nowLocalEl) {
      var localTz = Intl.DateTimeFormat().resolvedOptions().timeZone || 'Local';
      nowLocalEl.textContent = getFormatter(localTz, use12h).time.format(date);
      if (nowLocalTzEl) nowLocalTzEl.textContent = localTz + ' · ' + abbrOf(localTz, date);
    }
    if (nowUtcEl) nowUtcEl.textContent = date.toISOString().replace('T', ' ').slice(0, 19);
  }

  function tickDirectory() {
    var date = now();
    directoryEls.forEach(function (el) {
      var tz = el.getAttribute('data-iana');
      if (!tz) return;
      try { el.textContent = getFormatter(tz, use12h).time.format(date) + ' ' + abbrOf(tz, date); } catch (e) { /* invalid tz from data */ }
    });
  }

  // ---------- card add/remove ----------
  function buildCard(city) {
    var card = document.createElement('article');
    card.className = 'clock-card';
    card.dataset.slug = city.slug; card.dataset.iana = city.iana_timezone;
    card.dataset.name = city.name; card.dataset.country = city.country_name;

    var remove = document.createElement('button');
    remove.type = 'button'; remove.className = 'clock-remove'; remove.setAttribute('data-remove-city', '');
    remove.setAttribute('aria-label', 'Remove ' + city.name); remove.textContent = '×';

    var head = document.createElement('div'); head.className = 'clock-card-head';
    var flag = document.createElement('span'); flag.className = 'clock-flag'; flag.setAttribute('aria-hidden', 'true');
    flag.textContent = OWH.flagEmoji(city.country_code);
    var h = document.createElement('h3'); h.className = 'clock-city';
    var a = document.createElement('a'); a.href = OWH.base + '/city/' + encodeURIComponent(city.slug); a.textContent = city.name;
    h.appendChild(a);
    var dot = document.createElement('span'); dot.className = 'biz-dot biz-outside'; dot.textContent = '○';
    head.appendChild(flag); head.appendChild(h); head.appendChild(dot);

    var time = document.createElement('p'); time.className = 'clock-time mono'; time.setAttribute('data-clock-time', '');
    var abbr = document.createElement('span'); abbr.className = 'clock-abbr'; time.appendChild(document.createTextNode('— ')); time.appendChild(abbr);

    var dateEl = document.createElement('p'); dateEl.className = 'clock-date'; dateEl.setAttribute('data-clock-date', '');
    var meta = document.createElement('p'); meta.className = 'clock-meta mono';
    var off = document.createElement('span'); off.setAttribute('data-clock-offset', '');
    var dst = document.createElement('span'); dst.setAttribute('data-clock-dst', ''); dst.textContent = '—';
    meta.appendChild(off); meta.appendChild(document.createTextNode(' · ')); meta.appendChild(dst);
    var meta2 = document.createElement('p'); meta2.className = 'clock-meta';
    var tzLink = document.createElement('a'); tzLink.href = OWH.base + '/timezone/' + city.iana_timezone; tzLink.textContent = city.iana_timezone;
    meta2.appendChild(tzLink);

    card.appendChild(remove); card.appendChild(head); card.appendChild(time);
    card.appendChild(dateEl); card.appendChild(meta); card.appendChild(meta2);
    saveMeta(city);
    return card;
  }

  function addCity(city) {
    if (!city || !city.slug) return;
    if (currentSlugs().indexOf(city.slug) !== -1) { if (window.Toast) Toast.info(city.name + ' is already on your clock'); return; }
    grid.appendChild(buildCard(city));
    persistSlugs(); tick(false);
  }

  // Restore server cards into meta cache + honour a stored list from a past session.
  function initState() {
    if (!grid) return;
    grid.querySelectorAll('.clock-card').forEach(function (card) {
      var dstEl = card.querySelector('[data-clock-dst]');
      if (dstEl) card.dataset.serverDst = dstEl.textContent;
      if (!metaCache[card.dataset.slug]) {
        metaCache[card.dataset.slug] = {
          slug: card.dataset.slug, name: card.dataset.name, country_name: card.dataset.country,
          iana_timezone: card.dataset.iana,
          country_code: (function () {
            var flag = card.dataset.flag || '';
            // Derive ISO code back from regional indicators when possible.
            var codes = [];
            for (var i = 0; i < flag.length; i++) { var cp = flag.codePointAt(i); if (cp >= 127397 && cp <= 127422) codes.push(String.fromCharCode(cp - 127397 + 65)); if (cp > 0xFFFF) i++; }
            return codes.join('') || '';
          })()
        };
      }
    });
    var stored = null;
    try { stored = JSON.parse(localStorage.getItem('owh.cities.v1') || 'null'); } catch (e) { stored = null; }
    if (Array.isArray(stored) && stored.length) {
      var missing = stored.filter(function (s) { return currentSlugs().indexOf(s) === -1; });
      // Rebuild in stored order when the stored list differs from the server render.
      var metaLoaded = Promise.all(stored.map(function (slug) {
        if (metaCache[slug]) return Promise.resolve(metaCache[slug]);
        return OWH.fetchJson(OWH.base + '/api/v1/cities?q=' + encodeURIComponent(slug) + '&limit=10')
          .then(function (res) {
            var hit = res.ok ? (res.data.results || []).filter(function (c) { return c.slug === slug; })[0] : null;
            if (hit) saveMeta(hit);
            return hit || null;
          }).catch(function () { return null; });
      }));
      metaLoaded.then(function () {
        // Remove server cards not in stored list, append missing in order.
        grid.querySelectorAll('.clock-card').forEach(function (card) {
          if (stored.indexOf(card.dataset.slug) === -1) card.remove();
        });
        stored.forEach(function (slug) {
          if (currentSlugs().indexOf(slug) === -1 && metaCache[slug]) grid.appendChild(buildCard(metaCache[slug]));
        });
        // Reorder to stored order.
        stored.forEach(function (slug) {
          var el = grid.querySelector('[data-slug="' + slug + '"]');
          if (el) grid.appendChild(el);
        });
        if (missing.length || grid.querySelectorAll('.clock-card').length !== stored.length) persistSlugs();
        tick(false);
      });
    }
  }

  // ---------- wire controls ----------
  function paintToggleStates() {
    if (toggle12) { toggle12.setAttribute('aria-pressed', use12h ? 'true' : 'false'); toggle12.textContent = use12h ? '12-hour' : '24-hour'; }
    if (toggleBiz) toggleBiz.setAttribute('aria-pressed', bizOnly ? 'true' : 'false');
  }
  if (toggle12) toggle12.addEventListener('click', function () {
    use12h = !use12h;
    try { localStorage.setItem('owh.12h', use12h ? '1' : '0'); } catch (e) { /* ignore */ }
    fmtCache = {};
    paintToggleStates(); tick(false); tickDirectory();
  });
  if (toggleBiz) toggleBiz.addEventListener('click', function () {
    bizOnly = !bizOnly;
    try { localStorage.setItem('owh.bizOnly', bizOnly ? '1' : '0'); } catch (e) { /* ignore */ }
    paintToggleStates(); applyBizFilter();
  });

  if (grid) {
    grid.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-remove-city]') : null;
      if (!btn) return;
      var card = btn.closest('.clock-card');
      if (card) { card.remove(); persistSlugs(); if (window.Toast) Toast.success('City removed'); }
    });

    var addBtn = document.querySelector('[data-add-city]');
    var pickerBox = document.querySelector('[data-picker]');
    var searchInput = document.querySelector('#home-city-search');
    var results = document.querySelector('#home-city-results');
    if (addBtn && pickerBox && searchInput && results) {
      OWH.attachPicker(searchInput, results, addCity);
      addBtn.addEventListener('click', function () {
        var opening = pickerBox.hidden;
        pickerBox.hidden = !opening;
        if (opening) searchInput.focus();
      });
      searchInput.addEventListener('keydown', function (e) { if (e.key === 'Escape') pickerBox.hidden = true; });
    }
  }

  // ---------- run ----------
  paintToggleStates();
  initState();
  tick(false);
  tickDirectory();
  syncServerTime().then(function () { tick(false); });
  setInterval(function () { tick(false); }, 1000);
  setInterval(function () { tick(true); }, 60000); // aria-live summary, max 1/min
  setInterval(function () { tickDirectory(); }, 30000);
  setInterval(function () { syncServerTime(); }, 60000);
})();
