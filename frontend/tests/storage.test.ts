import { afterEach, describe, expect, it, vi } from 'vitest'
import { clearToken, getToken, setToken } from '../src/lib/storage'

afterEach(() => {
  vi.unstubAllGlobals()
})

function fakeLocalStorage(initial: Record<string, string> = {}) {
  const values = new Map(Object.entries(initial))

  return {
    getItem: (key: string) => values.get(key) ?? null,
    setItem: (key: string, value: string) => values.set(key, value),
    removeItem: (key: string) => values.delete(key),
    clear: () => values.clear(),
  }
}

describe('token storage', () => {
  it('reads and writes the token', () => {
    const storage = fakeLocalStorage()
    vi.stubGlobal('localStorage', storage)

    expect(getToken()).toBeNull()

    setToken('abc')

    expect(storage.getItem('sayagi.token')).toBe('abc')
    expect(getToken()).toBe('abc')

    clearToken()

    expect(getToken()).toBeNull()
  })

  it('is a no-op without a browser storage', () => {
    vi.stubGlobal('localStorage', undefined)

    expect(() => setToken('abc')).not.toThrow()
    expect(getToken()).toBeNull()
  })
})
