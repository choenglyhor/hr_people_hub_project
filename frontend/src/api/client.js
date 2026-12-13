export const tokenKey = 'peoplehub-token';
const defaultApiBase = import.meta.env.PROD
  ? 'https://hr-people-hub-project.onrender.com/api'
  : '/api';
const apiBase = (import.meta.env.VITE_API_BASE_URL || defaultApiBase).replace(/\/$/, '');

export function backendAssetUrl(path) {
  if (!path) return null;
  const backendRoot = new URL(apiBase, window.location.origin);
  return new URL(path, backendRoot).toString();
}

export async function api(path, options = {}) {
  const token = localStorage.getItem(tokenKey);
  const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
  const headers = { Accept: 'application/json', ...(options.body && !isFormData ? { 'Content-Type': 'application/json' } : {}), ...options.headers };
  if (token) headers.Authorization = `Bearer ${token}`;
  let response;
  try {
    response = await fetch(`${apiBase}${path}`, { ...options, headers });
  } catch {
    const error = new Error('PeopleHub could not reach the backend. Check that it is running and try again.');
    error.status = 0;
    error.errors = {};
    throw error;
  }
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    if (response.status === 401) {
      localStorage.removeItem(tokenKey);
      window.dispatchEvent(new Event('peoplehub:unauthorized'));
    }
    const message = response.status >= 500
      ? 'The server could not complete this request. Please try again.'
      : data.message || 'The request could not be completed.';
    const error = new Error(message);
    error.status = response.status;
    error.errors = data.errors || {};
    error.data = data;
    throw error;
  }
  return data;
}
