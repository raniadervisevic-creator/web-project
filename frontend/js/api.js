/**
 * API client — the ONLY place in the frontend that talks to the backend (AJAX with fetch).
 *
 * For every request it:
 *  - adds the login token:  Authorization: Bearer <token>
 *  - sends and receives JSON
 *  - gives up after 10 seconds
 *  - reacts to errors in ONE place:
 *      401 → the login is missing or expired → back to the login page
 *      403 → "You do not have permission to do this."
 *      0   → the backend is not running / no internet
 * Page scripts only call Api.get / post / put / del.
 */
class ApiError extends Error {
  constructor(message, status = 0, data = null) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.data = data;
  }
}

const Api = {
  async request(method, path, body) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), CONFIG.REQUEST_TIMEOUT_MS);
    const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
    const token = Auth.getToken();
    if (token) headers.Authorization = `Bearer ${token}`;

    let res;
    try {
      res = await fetch(CONFIG.API_BASE_URL + path, {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined,
        signal: controller.signal
      });
    } catch (err) {
      // status 0: no answer at all
      throw new ApiError(err.name === 'AbortError'
        ? 'The server is taking too long to answer. Please try again.'
        : 'Cannot reach the server. Is the backend running?', 0);
    } finally {
      clearTimeout(timer);
    }

    const status = res.status;
    let data = null;
    try { data = await res.json(); } catch { data = null; }
    const message = (data && (data.message || data.error)) || `Something went wrong (error ${status}).`;

    // 401 with a token = our token is expired or invalid → log out and go to the login page.
    // (401 WITHOUT a token, e.g. a wrong password on the login page, is shown by that page.)
    if (status === 401 && token) {
      Auth.handleExpired();
      throw new ApiError(message, 401, data);
    }
    // 403 = logged in, but not allowed
    if (status === 403) {
      Utils.toast(message || 'You do not have permission to do this.', 'error');
      throw new ApiError(message, 403, data);
    }
    if (status < 200 || status >= 300) {
      throw new ApiError(message, status, data);
    }
    return data;
  },

  get(path) { return this.request('GET', path); },
  post(path, body) { return this.request('POST', path, body); },
  put(path, body) { return this.request('PUT', path, body); },
  del(path) { return this.request('DELETE', path); }
};
