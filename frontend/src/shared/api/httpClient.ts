import type { ApiErrorPayload } from '../types/api.types';

const API_BASE_URL = (
  import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'
).replace(/\/$/, '');
export const SESSION_KEY = 'maiz.session';

export class HttpError extends Error {
  status: number;
  errors: Record<string, string[]>;

  constructor(
    message: string,
    status: number,
    errors: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = 'HttpError';
    this.status = status;
    this.errors = errors;
  }
}

function sessionToken(): string | null {
  try {
    const raw = sessionStorage.getItem(SESSION_KEY);
    if (!raw) return null;
    const session = JSON.parse(raw) as { token?: string; expires_at?: string };
    if (session.expires_at && Date.parse(session.expires_at) <= Date.now()) {
      sessionStorage.removeItem(SESSION_KEY);
      window.dispatchEvent(new CustomEvent('maiz:unauthorized'));
      return null;
    }
    return session.token ?? null;
  } catch {
    sessionStorage.removeItem(SESSION_KEY);
    return null;
  }
}

export async function request<T>(
  path: string,
  options: RequestInit = {},
): Promise<T> {
  const headers = new Headers(options.headers || {});
  headers.set('Accept', 'application/json');
  if (options.body && !(options.body instanceof FormData))
    headers.set('Content-Type', 'application/json');

  const token = sessionToken();
  if (token) headers.set('Authorization', `Bearer ${token}`);

  let response: Response;
  try {
    response = await fetch(
      `${API_BASE_URL}${path.startsWith('/') ? path : `/${path}`}`,
      { ...options, headers },
    );
  } catch {
    throw new HttpError(
      'No fue posible conectar con el servidor. Verifica tu conexión e inténtalo de nuevo.',
      0,
    );
  }

  const payload =
    response.status === 204
      ? null
      : ((await response.json().catch(() => null)) as ApiErrorPayload | null);
  if (response.status === 401) {
    window.dispatchEvent(new CustomEvent('maiz:unauthorized'));
    throw new HttpError(
      payload?.message || 'Tu sesión expiró. Inicia sesión nuevamente.',
      401,
    );
  }
  if (response.status === 403) {
    const message = 'No tienes permiso para realizar esta acción.';
    window.dispatchEvent(
      new CustomEvent('maiz:forbidden', { detail: message }),
    );
    throw new HttpError(message, 403, payload?.errors || {});
  }
  if (!response.ok) {
    const firstValidation = Object.values(payload?.errors || {})[0]?.[0];
    throw new HttpError(
      firstValidation ||
        payload?.message ||
        'Ocurrió un error al procesar la solicitud.',
      response.status,
      payload?.errors || {},
    );
  }
  return payload as T;
}

export function get<T>(path: string): Promise<T> {
  return request<T>(path);
}

export function post<T>(path: string, body: unknown): Promise<T> {
  return request<T>(path, { method: 'POST', body: JSON.stringify(body) });
}

export function put<T>(path: string, body: unknown): Promise<T> {
  return request<T>(path, { method: 'PUT', body: JSON.stringify(body) });
}

export function patch<T>(path: string, body: unknown): Promise<T> {
  return request<T>(path, { method: 'PATCH', body: JSON.stringify(body) });
}

export function remove<T = null>(path: string): Promise<T> {
  return request<T>(path, { method: 'DELETE' });
}

export async function downloadFile(
  path: string,
  fallbackName: string,
): Promise<void> {
  const headers = new Headers({ Accept: 'application/pdf, application/json' });
  const token = sessionToken();
  if (token) headers.set('Authorization', `Bearer ${token}`);
  let response: Response;
  try {
    response = await fetch(
      `${API_BASE_URL}${path.startsWith('/') ? path : `/${path}`}`,
      { headers },
    );
  } catch {
    throw new HttpError(
      'No fue posible conectar con el servidor. Verifica tu conexión e inténtalo de nuevo.',
      0,
    );
  }
  if (!response.ok) {
    const payload = (await response
      .json()
      .catch(() => null)) as ApiErrorPayload | null;
    if (response.status === 401)
      window.dispatchEvent(new CustomEvent('maiz:unauthorized'));
    if (response.status === 403)
      window.dispatchEvent(
        new CustomEvent('maiz:forbidden', { detail: payload?.message }),
      );
    throw new HttpError(
      payload?.message || 'El comprobante todavía no está disponible.',
      response.status,
      payload?.errors || {},
    );
  }
  const disposition = response.headers.get('Content-Disposition') || '';
  const filename =
    disposition.match(/filename="?([^";]+)"?/i)?.[1] || fallbackName;
  const objectUrl = URL.createObjectURL(await response.blob());
  const anchor = document.createElement('a');
  anchor.href = objectUrl;
  anchor.download = filename;
  anchor.click();
  window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
}
