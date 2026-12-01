import { ApiError, type FieldErrors } from './api'
import { ERROR_CATALOG, type ErrorCatalogEntry } from './error-catalog.generated'

export interface ErrorDisplay {
  title: string
  message: string
  code: string | null
  traceId: string | null
  status: number | null
  fieldErrors: FieldErrors
  troubleshooting: string[]
}

const FALLBACK_MESSAGE = 'Terjadi kesalahan. Silakan coba lagi.'

export function catalogEntry(code?: string | null): ErrorCatalogEntry | null {
  if (!code) {
    return null
  }

  return ERROR_CATALOG[code] ?? null
}

export function errorMessage(code: string, fallback = FALLBACK_MESSAGE): string {
  return catalogEntry(code)?.message ?? fallback
}

export function describeError(error: unknown): ErrorDisplay {
  if (error instanceof ApiError) {
    const entry = catalogEntry(error.code)

    return {
      title: entry?.title ?? 'Permintaan gagal',
      message: error.message,
      code: error.code,
      traceId: error.traceId,
      status: error.status,
      fieldErrors: error.errors ?? {},
      troubleshooting: entry?.troubleshooting ?? [],
    }
  }

  if (error instanceof Error) {
    return {
      title: 'Terjadi kesalahan',
      message: error.message,
      code: null,
      traceId: null,
      status: null,
      fieldErrors: {},
      troubleshooting: [],
    }
  }

  return {
    title: 'Terjadi kesalahan',
    message: FALLBACK_MESSAGE,
    code: null,
    traceId: null,
    status: null,
    fieldErrors: {},
    troubleshooting: [],
  }
}

export function hasFieldErrors(error: ErrorDisplay | null): boolean {
  return error !== null && Object.keys(error.fieldErrors).length > 0
}
