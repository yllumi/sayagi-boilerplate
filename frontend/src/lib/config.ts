export const APP_NAME = import.meta.env.VITE_APP_NAME ?? 'Sayagi Svelte'
export const PANEL_URL = '/panel'
export const LANDING_URL = '/'
export const WEB_URL = '/dashboard'

/**
 * Base path the SPA is mounted on ('/' in dev, '/spa/' in production).
 * Framework7 uses it to build hash-style deep links (`#!/dashboard/`).
 */
export const BASE_PATH = import.meta.env.BASE_URL ?? '/'
