let csrfToken = '';

export function setCsrfToken(token) {
  csrfToken = token || '';
}

export function getCsrfToken() {
  return csrfToken;
}

async function request(method, url, body) {
  const headers = { 'Content-Type': 'application/json' };
  if (csrfToken && method !== 'GET') {
    headers['X-CSRF-Token'] = csrfToken;
  }
  const res = await fetch(url, {
    method,
    credentials: 'same-origin',
    headers,
    body: body ? JSON.stringify(body) : undefined
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const err = new Error(data.message || '请求失败');
    err.status = res.status;
    throw err;
  }
  return data;
}

export const api = {
  login: (payload) => request('POST', '/api/admin/login', payload),
  logout: () => request('POST', '/api/admin/logout'),
  me: () => request('GET', '/api/admin/me'),
  dashboard: () => request('GET', '/api/admin/dashboard'),
  categories: () => request('GET', '/api/admin/categories'),
  products: (params) => request('GET', '/api/admin/products?' + new URLSearchParams(params).toString()),
  product: (id) => request('GET', '/api/admin/products/' + id),
  createProduct: (payload) => request('POST', '/api/admin/products', payload),
  updateProduct: (id, payload) => request('PUT', '/api/admin/products/' + id, payload),
  deleteProduct: (id) => request('DELETE', '/api/admin/products/' + id),
  adjustStock: (id, payload) => request('POST', '/api/admin/products/' + id + '/stock', payload),
  movements: (id) => request('GET', '/api/admin/products/' + id + '/movements'),
  warnings: (params) => request('GET', '/api/admin/warnings?' + new URLSearchParams(params).toString()),
  settings: () => request('GET', '/api/admin/settings'),
  saveSettings: (payload) => request('POST', '/api/admin/settings', payload),
  restoreDefaults: () => request('POST', '/api/admin/settings/restore-defaults'),
  logs: (params) => request('GET', '/api/admin/logs?' + new URLSearchParams(params).toString())
};
