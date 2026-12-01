import { describe, expect, it } from 'vitest'
import { ApiError } from '../src/lib/api'
import { catalogEntry, describeError, errorMessage, hasFieldErrors } from '../src/lib/errors'

describe('error catalog', () => {
  it('finds a generated catalog entry', () => {
    const entry = catalogEntry('SBZ-AUTH-001')

    expect(entry?.status).toBe(401)
    expect(entry?.message).toContain('password')
    expect(entry?.troubleshooting.length).toBeGreaterThan(0)
  })

  it('falls back for unknown codes', () => {
    expect(catalogEntry('SBZ-NOPE-999')).toBeNull()
    expect(errorMessage('SBZ-NOPE-999', 'fallback')).toBe('fallback')
  })

  it('describes ApiError with code, trace, and field errors', () => {
    const display = describeError(
      new ApiError('Data tidak valid.', 422, {
        code: 'SBZ-VALIDATION-001',
        traceId: 'sbz-1',
        errors: { email: ['Email tidak valid.'] },
      }),
    )

    expect(display.code).toBe('SBZ-VALIDATION-001')
    expect(display.traceId).toBe('sbz-1')
    expect(display.title).toBe('Validasi gagal')
    expect(display.fieldErrors.email).toEqual(['Email tidak valid.'])
    expect(hasFieldErrors(display)).toBe(true)
  })

  it('describes plain errors and unknown values', () => {
    expect(describeError(new Error('boom')).message).toBe('boom')
    expect(describeError('nope').code).toBeNull()
  })
})
