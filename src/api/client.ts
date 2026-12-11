export type ApiError = Error & { status?: number; details?: Record<string, string[]> }

export class ApiNetworkError extends TypeError {
  constructor() {
    super('We could not reach the server. Check your connection and try again.')
    this.name = 'ApiNetworkError'
  }
}

const API_URL = (import.meta.env.VITE_API_URL || (import.meta.env.DEV ? 'http://127.0.0.1:8001/api' : '/api')).replace(/\/$/, '')
const TOKEN_KEY = 'click-and-earn.token'

export function getToken(): string | null {
  return window.localStorage.getItem(TOKEN_KEY)
}

export function setToken(token: string | null): void {
  if (token) window.localStorage.setItem(TOKEN_KEY, token)
  else window.localStorage.removeItem(TOKEN_KEY)
}

export type ClientErrorPayload = {
  kind: 'render' | 'error' | 'unhandled_rejection'
  message: string
  stack?: string
  page?: string
}

/**
 * Records a client failure without using apiFetch so diagnostics can never
 * recurse into the normal API error path. Sensitive form data is deliberately
 * not accepted by this helper.
 */
export function reportClientError(payload: ClientErrorPayload): void {
  const token = getToken()
  if (!token) return

  const page = (payload.page || window.location.pathname || '/')
    .replace(/[^A-Za-z0-9/_-]/g, '')
    .slice(0, 255) || '/'

  void fetch(API_URL + '/client-errors', {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      Authorization: 'Bearer ' + token,
    },
    body: JSON.stringify({
      kind: payload.kind,
      message: String(payload.message || 'Unknown client error').slice(0, 1000),
      stack: payload.stack ? String(payload.stack).slice(0, 4000) : undefined,
      page,
    }),
    keepalive: true,
  }).catch(() => undefined)
}

function headers(body?: BodyInit): HeadersInit {
  const token = getToken()
  return {
    Accept: 'application/json',
    ...(body instanceof FormData ? {} : { 'Content-Type': 'application/json' }),
    ...(token ? { Authorization: 'Bearer ' + token } : {}),
  }
}

export async function apiFetch<T>(path: string, options: RequestInit = {}): Promise<T> {
  let response: Response
  try {
    response = await fetch(API_URL + (path.startsWith('/') ? path : '/' + path), {
      ...options,
      headers: { ...headers(options.body ?? undefined), ...(options.headers || {}) },
    })
  } catch (error) {
    if (error instanceof Error && error.name === 'AbortError') throw error
    throw new ApiNetworkError()
  }
  const payload = await response.json().catch(() => ({}))
  if (!response.ok) {
    const error = new Error(payload?.message || 'The request could not be completed.') as ApiError
    error.status = response.status
    error.details = payload?.errors
    throw error
  }
  return payload as T
}

export async function apiDownload(path: string): Promise<Blob> {
  const token = getToken()
  let response: Response
  try {
    response = await fetch(API_URL + (path.startsWith('/') ? path : '/' + path), {
      headers: {
        Accept: 'application/octet-stream',
        ...(token ? { Authorization: 'Bearer ' + token } : {}),
      },
    })
  } catch (error) {
    if (error instanceof Error && error.name === 'AbortError') throw error
    throw new ApiNetworkError()
  }
  if (!response.ok) {
    const payload = await response.json().catch(() => ({}))
    const error = new Error(payload?.message || 'The file could not be downloaded.') as ApiError
    error.status = response.status
    error.details = payload?.errors
    throw error
  }
  return response.blob()
}

export function apiUpload<T>(path: string, body: FormData, onProgress?: (progress: number) => void): Promise<T> {
  return new Promise((resolve, reject) => {
    const request = new XMLHttpRequest()
    request.open('POST', apiUrl(path))
    request.setRequestHeader('Accept', 'application/json')
    const token = getToken()
    if (token) request.setRequestHeader('Authorization', 'Bearer ' + token)
    request.upload.onprogress = (event) => {
      if (event.lengthComputable && event.total > 0) onProgress?.(Math.min(100, Math.round((event.loaded / event.total) * 100)))
    }
    request.onload = () => {
      let payload: { message?: string; errors?: Record<string, string[]> }
      try {
        payload = JSON.parse(request.responseText || '{}') as typeof payload
      } catch {
        reject(new Error('The server returned an invalid response.'))
        return
      }
      if (request.status < 200 || request.status >= 300) {
        const error = new Error(payload?.message || 'The upload could not be completed.') as ApiError
        error.status = request.status
        error.details = payload?.errors
        reject(error)
        return
      }
      resolve(payload as T)
    }
    request.onerror = () => reject(new ApiNetworkError())
    request.onabort = () => reject(new Error('The upload was cancelled.'))
    request.send(body)
  })
}

export function apiUrl(path: string): string {
  return API_URL + (path.startsWith('/') ? path : '/' + path)
}
