/**
 * Registers the service worker in production builds only.
 * Development keeps HMR untouched and avoids stale caches.
 */
export function registerServiceWorker(): void {
  if (
    !import.meta.env.PROD ||
    typeof navigator === 'undefined' ||
    !('serviceWorker' in navigator)
  ) {
    return
  }

  window.addEventListener('load', () => {
    const base = import.meta.env.BASE_URL ?? '/'
    const url = `${base.replace(/\/+$/, '')}/sw.js`

    navigator.serviceWorker.register(url, { scope: base }).catch(() => {
      // A missing service worker must never break the app.
    })
  })
}
