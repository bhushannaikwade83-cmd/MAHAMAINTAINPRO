// Talks to the live PHP admin API. The token from admin-login.php is kept in
// sessionStorage (cleared when the tab closes) and sent on every admin call.
export const API_BASE = 'https://api1.digitrixmedia.com/mahamaintainpro/api';

const TOKEN_KEY = 'maha_admin_token';

export function getToken() {
  try {
    return sessionStorage.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
}

export function setToken(token) {
  try {
    if (token) sessionStorage.setItem(TOKEN_KEY, token);
    else sessionStorage.removeItem(TOKEN_KEY);
  } catch {
    // storage blocked: the user will simply need to log in again
  }
}

export async function api(path, { method = 'GET', body, auth = true } = {}) {
  const headers = { 'Content-Type': 'application/json' };
  const token = getToken();
  if (auth && token) headers.Authorization = `Bearer ${token}`;

  // The server marks API answers as cacheable for a day, so always ask for a fresh answer.
  const response = await fetch(`${API_BASE}/${path}`, {
    method,
    headers,
    cache: 'no-store',
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  let data = {};
  try {
    data = await response.json();
  } catch {
    data = {};
  }

  if (response.status === 401) {
    setToken(null);
    throw new Error('Your admin session has ended. Please log in again.');
  }
  if (!response.ok || data.success === false) {
    throw new Error(data.error || data.message || `Request failed (${response.status})`);
  }
  return data;
}
