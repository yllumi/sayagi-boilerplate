import { afterEach, describe, expect, it, vi } from 'vitest'
import { registerServiceWorker } from '../src/lib/pwa'

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('service worker registration', () => {
  it('is a no-op outside production builds', () => {
    const register = vi.fn()
    vi.stubGlobal('navigator', { serviceWorker: { register } })

    registerServiceWorker()

    expect(register).not.toHaveBeenCalled()
  })

  it('does not throw when the browser has no service worker support', () => {
    vi.stubGlobal('navigator', {})

    expect(() => registerServiceWorker()).not.toThrow()
  })
})
