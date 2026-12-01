import { afterEach, describe, expect, it, vi } from 'vitest'
import { api, ApiError } from '../src/lib/api'

function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

function fakeLocalStorage(initial: Record<string, string> = {}) {
  const values = new Map(Object.entries(initial))

  return {
    getItem: (key: string) => values.get(key) ?? null,
    setItem: (key: string, value: string) => values.set(key, value),
    removeItem: (key: string) => values.delete(key),
    clear: () => values.clear(),
  }
}

afterEach(() => {
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
})

describe('api client', () => {
  it('unwraps the success envelope', async () => {
    const fetchMock = vi.fn().mockResolvedValue(
      jsonResponse({
        success: true,
        message: 'OK',
        data: { status: 'ok' },
      }),
    )
    vi.stubGlobal('fetch', fetchMock)

    const health = await api.get<{ status: string }>('/health')

    expect(health).toEqual({ status: 'ok' })
    expect(fetchMock).toHaveBeenCalledWith(
      '/api/health',
      expect.objectContaining({ method: 'GET' }),
    )
  })

  it('throws ApiError with the server message', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        jsonResponse(
          {
            success: false,
            message: 'Username/email atau password salah.',
          },
          401,
        ),
      ),
    )

    await expect(api.post('/auth/login', { username: 'x', password: 'y' })).rejects.toMatchObject({
      name: 'ApiError',
      status: 401,
      message: 'Username/email atau password salah.',
    })
  })

  it('exposes the error code, trace id, and field errors', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        jsonResponse(
          {
            success: false,
            code: 'SBZ-VALIDATION-001',
            message: 'Data yang dikirim belum valid.',
            trace_id: 'sbz-abc123',
            errors: { username: ['Username wajib diisi.'] },
          },
          422,
        ),
      ),
    )

    try {
      await api.post('/auth/login', {})
      expect.unreachable('request should fail')
    } catch (error) {
      expect(error).toBeInstanceOf(ApiError)
      expect((error as ApiError).code).toBe('SBZ-VALIDATION-001')
      expect((error as ApiError).traceId).toBe('sbz-abc123')
      expect((error as ApiError).errors).toEqual({ username: ['Username wajib diisi.'] })
    }
  })

  it('sends the bearer token when one is stored', async () => {
    vi.stubGlobal('localStorage', fakeLocalStorage({ 'sayagi.token': 'test-token' }))

    const fetchMock = vi.fn().mockResolvedValue(
      jsonResponse({
        success: true,
        data: { user: { id: 1 } },
      }),
    )
    vi.stubGlobal('fetch', fetchMock)

    await api.get('/auth/me')

    const init = fetchMock.mock.calls[0][1] as RequestInit
    const headers = init.headers as Headers

    expect(headers.get('Authorization')).toBe('Bearer test-token')
  })

  it('rejects non-JSON error bodies with a generic message', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(new Response('<h1>Bad Gateway</h1>', { status: 502 })),
    )

    try {
      await api.get('/health')
      expect.unreachable('request should fail')
    } catch (error) {
      expect(error).toBeInstanceOf(ApiError)
      expect((error as ApiError).status).toBe(502)
      expect((error as ApiError).message).toContain('HTTP 502')
    }
  })
})
