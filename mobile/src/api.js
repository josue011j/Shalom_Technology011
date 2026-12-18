import * as SecureStore from 'expo-secure-store';
import { API_PREFIX, DEFAULT_BASE_URL } from './config';

const TOKEN_KEY = 'shalom_token';
const BASE_KEY = 'shalom_base_url';

let baseUrl = DEFAULT_BASE_URL;
let token = null;
let onUnauthorized = null;

export class ApiError extends Error {
  constructor(message, status = 0, errors = null) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export function normalizeUrl(url) {
  let value = String(url || '').trim();

  if (!value) {
    return DEFAULT_BASE_URL;
  }

  if (!/^https?:\/\//i.test(value)) {
    value = `http://${value}`;
  }

  return value.replace(/\/+$/, '');
}

export function getBaseUrl() {
  return baseUrl;
}

export function setBaseUrl(url) {
  baseUrl = normalizeUrl(url);

  return baseUrl;
}

export function setUnauthorizedHandler(handler) {
  onUnauthorized = handler;
}

export async function loadStoredSession() {
  try {
    const [storedUrl, storedToken] = await Promise.all([
      SecureStore.getItemAsync(BASE_KEY),
      SecureStore.getItemAsync(TOKEN_KEY),
    ]);

    if (storedUrl) {
      baseUrl = normalizeUrl(storedUrl);
    }

    token = storedToken || null;
  } catch (error) {
    token = null;
  }

  return { token, baseUrl };
}

export async function persistSession(newToken, url) {
  token = newToken;
  baseUrl = normalizeUrl(url);

  await SecureStore.setItemAsync(TOKEN_KEY, newToken);
  await SecureStore.setItemAsync(BASE_KEY, baseUrl);
}

export async function clearSession() {
  token = null;

  try {
    await SecureStore.deleteItemAsync(TOKEN_KEY);
  } catch (error) {
    // Nothing to clear.
  }
}

function firstValidationError(data) {
  if (!data || !data.errors) {
    return null;
  }

  const keys = Object.keys(data.errors);

  return keys.length > 0 ? data.errors[keys[0]][0] : null;
}

export async function api(path, { method = 'GET', body = null, params = null, auth = true } = {}) {
  let url = `${baseUrl}${API_PREFIX}${path}`;

  if (params) {
    const query = new URLSearchParams();

    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        query.append(key, value);
      }
    });

    const serialized = query.toString();

    if (serialized) {
      url += `?${serialized}`;
    }
  }

  const headers = { Accept: 'application/json' };

  if (body) {
    headers['Content-Type'] = 'application/json';
  }

  if (auth && token) {
    headers.Authorization = `Bearer ${token}`;
  }

  let response;

  try {
    response = await fetch(url, {
      method,
      headers,
      body: body ? JSON.stringify(body) : undefined,
    });
  } catch (error) {
    throw new ApiError(
      'No se pudo conectar con el servidor. Revisa la IP, que estén en la misma red WiFi y que el servidor esté encendido.',
      0,
    );
  }

  const raw = await response.text();
  let data = null;

  try {
    data = raw ? JSON.parse(raw) : null;
  } catch (error) {
    data = null;
  }

  if (!response.ok) {
    if (response.status === 401 && auth) {
      await clearSession();

      if (onUnauthorized) {
        onUnauthorized();
      }
    }

    const message =
      data?.message ||
      firstValidationError(data) ||
      `Ocurrió un error (${response.status}).`;

    throw new ApiError(message, response.status, data?.errors || null);
  }

  return data;
}
