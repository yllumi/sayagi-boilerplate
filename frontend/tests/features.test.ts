import { describe, expect, it } from 'vitest'
import { isFeatureEnabled } from '../src/lib/features'

describe('feature flags', () => {
  it('reads a boolean flag from the API payload', () => {
    expect(isFeatureEnabled({ audit_log: true }, 'audit_log')).toBe(true)
    expect(isFeatureEnabled({ audit_log: false }, 'audit_log')).toBe(false)
  })

  it('treats missing payloads and flags as disabled', () => {
    expect(isFeatureEnabled(null, 'audit_log')).toBe(false)
    expect(isFeatureEnabled({}, 'audit_log')).toBe(false)
  })
})
