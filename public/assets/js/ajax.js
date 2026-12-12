window.Ajax = {
  async request(url, { method = 'GET', data = null, headers = {} } = {}) {
    const opts = {
      method,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
        ...headers,
      },
    };
    if (data && method !== 'GET') {
      if (data instanceof FormData) opts.body = data;
      else { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(data); }
    }
    try {
      const res = await fetch(url, opts);
      const json = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(json.message || `HTTP ${res.status}`);
      return json;
    } catch (err) {
      window.Toast?.error(err.message);
      throw err;
    }
  },
  get(url)        { return this.request(url); },
  post(url, data) { return this.request(url, { method: 'POST', data }); },
  put(url, data)  { return this.request(url, { method: 'PUT', data }); },
  delete(url)     { return this.request(url, { method: 'DELETE' }); },
};