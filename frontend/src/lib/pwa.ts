/**
 * Registers the service worker in production builds only.
 * Development keeps HMR untouched and avoids stale caches.
 */
export function registerServiceWorker(basePath: string = import.meta.env.BASE_URL ?? '/'): void {
  if (
    !import.meta.env.PROD ||
    typeof navigator === 'undefined' ||
    !('serviceWorker' in navigator)
  ) {
    return
  }

  const register = (): void => {
    const base = basePath.replace(/\/+$/, '')
    const url = `${base}/sw.js`

    navigator.serviceWorker.register(url, { scope: `${base}/` }).catch(() => {
      // A missing service worker must never break the app.
    })
  }

  if (document.readyState === 'complete') {
    register()
  } else {
    window.addEventListener('load', register, { once: true })
  }
}
