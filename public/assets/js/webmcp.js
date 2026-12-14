/* OWH Time — WebMCP tools for in-browser agents.
   Registers tools with navigator.modelContext when available (Chrome WebMCP);
   silently no-ops in browsers without it. Tools call the public JSON API. */
(function () {
  'use strict';

  var modelContext = window.navigator && navigator.modelContext;
  if (!modelContext) return;

  var base = (window.OWH && window.OWH.base) || (document.body && document.body.dataset.baseUrl) || '';
  base = base.replace(/\/$/, '');

  function unwrap(arg) {
    if (!arg || typeof arg !== 'object') return {};
    return arg.input || arg.args || arg.arguments || arg;
  }

  function api(path, params) {
    var qs = new URLSearchParams();
    Object.keys(params || {}).forEach(function (k) {
      if (params[k] !== undefined && params[k] !== null && params[k] !== '') qs.set(k, String(params[k]));
    });
    var url = base + path + (qs.toString() ? '?' + qs.toString() : '');
    if (window.OWH && typeof window.OWH.fetchJson === 'function') {
      return window.OWH.fetchJson(url).then(function (res) { return res.data; });
    }
    return fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); });
  }

  function textResult(data) {
    return { content: [{ type: 'text', text: typeof data === 'string' ? data : JSON.stringify(data) }] };
  }

  function joinList(value) {
    if (Array.isArray(value)) return value.join(',');
    return value || '';
  }

  var tools = [
    {
      name: 'get_world_time',
      description: 'Get the current local time, UTC offset, abbreviation and DST status for an IANA timezone (e.g. Asia/Tokyo, America/New_York, Europe/London).',
      inputSchema: {
        type: 'object',
        properties: {
          timezone: { type: 'string', description: 'IANA timezone identifier, e.g. "Asia/Tokyo".' }
        },
        required: ['timezone']
      },
      execute: function (arg) {
        var input = unwrap(arg);
        return api('/api/v1/now', { tz: input.timezone }).then(textResult);
      }
    },
    {
      name: 'convert_timezone',
      description: 'Convert a local datetime from one IANA timezone to one or more target timezones. DST gaps roll forward and folds resolve to the first occurrence; both are flagged in the response.',
      inputSchema: {
        type: 'object',
        properties: {
          from_datetime: { type: 'string', description: 'Local datetime in the source timezone, e.g. "2026-06-15T15:00".' },
          from_timezone: { type: 'string', description: 'Source IANA timezone, e.g. "Asia/Kolkata".' },
          to_timezones: {
            type: 'string',
            description: 'Comma-separated target IANA timezones, e.g. "America/Los_Angeles,Europe/London,Asia/Tokyo".'
          }
        },
        required: ['from_datetime', 'from_timezone', 'to_timezones']
      },
      execute: function (arg) {
        var input = unwrap(arg);
        return api('/api/v1/convert', {
          from: input.from_datetime,
          from_tz: input.from_timezone,
          to: joinList(input.to_timezones)
        }).then(textResult);
      }
    },
    {
      name: 'search_cities',
      description: 'Search the OWH Time directory of 320 cities by name, country or IANA timezone. Returns city slugs usable in the meeting planner.',
      inputSchema: {
        type: 'object',
        properties: {
          query: { type: 'string', description: 'Search text, e.g. "tok" or "york".' },
          limit: { type: 'integer', description: 'Maximum results (default 12, max 50).' }
        },
        required: ['query']
      },
      execute: function (arg) {
        var input = unwrap(arg);
        return api('/api/v1/cities', { q: input.query, limit: input.limit || 12 }).then(textResult);
      }
    },
    {
      name: 'find_meeting_slots',
      description: 'Find meeting slots across 2–8 cities: a 24-hour UTC planner grid, the common business-hours overlap (or closest window), and the 3 best slots. Business hours are local [start, end).',
      inputSchema: {
        type: 'object',
        properties: {
          cities: {
            type: 'string',
            description: 'Comma-separated city slugs, e.g. "new-york,london,delhi,tokyo". Use search_cities to find slugs.'
          },
          business_start: { type: 'integer', description: 'Business day start hour in local time (default 9).' },
          business_end: { type: 'integer', description: 'Business day end hour in local time (default 18).' },
          date: { type: 'string', description: 'Reference date, YYYY-MM-DD (default today UTC).' }
        },
        required: ['cities']
      },
      execute: function (arg) {
        var input = unwrap(arg);
        return api('/api/v1/planner', {
          cities: joinList(input.cities),
          start: input.business_start || 9,
          end: input.business_end || 18,
          date: input.date || ''
        }).then(textResult);
      }
    }
  ];

  tools.forEach(function (tool) {
    try {
      if (typeof modelContext.registerTool === 'function') {
        modelContext.registerTool(tool);
      } else if (typeof modelContext.registerTools === 'function') {
        modelContext.registerTools([tool]);
      }
    } catch (e) { /* registration is best-effort; page remains fully usable without WebMCP */ }
  });
})();
