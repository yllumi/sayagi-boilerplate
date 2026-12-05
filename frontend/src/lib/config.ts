import { base } from '$app/paths'

export const APP_NAME = import.meta.env.VITE_APP_NAME ?? 'Sayagi Svelte'

// PHP pages live outside the SvelteKit base. In dev they are served by Webman
// on :8989; in production they share the origin with the SPA.
const configuredOrigin = (import.meta.env.VITE_WEB_ORIGIN ?? '').trim()
const WEB_ORIGIN =
  configuredOrigin !== ''
    ? configuredOrigin.replace(/\/+$/, '')
    : import.meta.env.DEV
      ? 'http://127.0.0.1:8989'
      : ''

export const PANEL_URL = `${WEB_ORIGIN}/panel`
export const LANDING_URL = `${WEB_ORIGIN}/`
export const WEB_URL = `${WEB_ORIGIN}/dashboard`
export const STATUS_URL = `${WEB_ORIGIN}/status`

/**
 * Base path SvelteKit is mounted on ('' in dev, '/spa' in production).
 * Use `resolve()` from `$app/paths` for every internal link or `goto()` call.
 */
export const BASE_PATH = base
