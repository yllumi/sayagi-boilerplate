import { getToken } from './storage'

const API_BASE = (import.meta.env.VITE_API_BASE_URL ?? '/api').replace(/\/+$/, '')

export type FieldErrors = Record<string, string[]>

export interface ApiErrorOptions {
  code?: string | null
  traceId?: string | null
  errors?: FieldErrors
}

export class ApiError extends Error {
  status: number
  code: string | null
  traceId: string | null
  errors?: FieldErrors

  constructor(message: string, status: number, options: ApiErrorOptions = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = options.code ?? null
    this.traceId = options.traceId ?? null
    this.errors = options.errors
  }
}

type RequestOptions = Omit<RequestInit, 'body'> & {
  body?: unknown
}

function fieldErrors(value: unknown): FieldErrors | undefined {
  if (typeof value !== 'object' || value === null) {
    return undefined
  }

  const result: FieldErrors = {}

  for (const [field, messages] of Object.entries(value as Record<string, unknown>)) {
    if (Array.isArray(messages)) {
      result[field] = messages.map((message) => String(message))
    }
  }

  return Object.keys(result).length > 0 ? result : undefined
}

async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const headers = new Headers(options.headers)
  headers.set('Accept', 'application/json')

  let body: BodyInit | undefined

  if (typeof FormData !== 'undefined' && options.body instanceof FormData) {
    body = options.body
  } else if (options.body !== undefined) {
    headers.set('Content-Type', 'application/json')
    body = JSON.stringify(options.body)
  }

  const token = getToken()

  if (token) {
    headers.set('Authorization', `Bearer ${token}`)
  }

  const response = await fetch(`${API_BASE}${path.startsWith('/') ? path : `/${path}`}`, {
    ...options,
    headers,
    body,
  })

  const text = await response.text()
  let payload: Record<string, unknown> | null = null

  if (text !== '') {
    try {
      payload = JSON.parse(text) as Record<string, unknown>
    } catch {
      payload = null
    }
  }

  if (!response.ok || payload?.success === false) {
    throw new ApiError(
      typeof payload?.message === 'string'
        ? payload.message
        : `Permintaan gagal (HTTP ${response.status}).`,
      response.status,
      {
        code: typeof payload?.code === 'string' ? payload.code : null,
        traceId:
          typeof payload?.trace_id === 'string'
            ? payload.trace_id
            : response.headers.get('X-Request-Id'),
        errors: fieldErrors(payload?.errors),
      },
    )
  }

  return (payload?.data ?? null) as T
}

export const api = {
  get: <T>(path: string, options?: RequestOptions) =>
    request<T>(path, { ...options, method: 'GET' }),
  post: <T>(path: string, body?: unknown, options?: RequestOptions) =>
    request<T>(path, { ...options, method: 'POST', body }),
  put: <T>(path: string, body?: unknown, options?: RequestOptions) =>
    request<T>(path, { ...options, method: 'PUT', body }),
  patch: <T>(path: string, body?: unknown, options?: RequestOptions) =>
    request<T>(path, { ...options, method: 'PATCH', body }),
  delete: <T>(path: string, options?: RequestOptions) =>
    request<T>(path, { ...options, method: 'DELETE' }),
}

export function apiBase(): string {
  return API_BASE
}
