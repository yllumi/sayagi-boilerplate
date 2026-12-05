/*
 * Service worker for the Framework7 PWA served from /spa/.
 *
 * Strategy:
 * - Navigations: network-first, fallback to the cached app shell, and refresh
 *   the shell copy whenever the network responds.
 * - Same-origin static assets: stale-while-revalidate, capped so hashed build
 *   artifacts from previous releases cannot grow the cache forever.
 * - /api/* and cross-origin requests are never cached.
 */
const SHELL_CACHE = 'sayagi-spa-shell-v1'
const RUNTIME_CACHE = 'sayagi-spa-runtime-v1'
const RUNTIME_MAX_ENTRIES = 40
const APP_SHELL = ['./', './index.html', './manifest.json']

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches
      .open(SHELL_CACHE)
      .then((cache) => cache.addAll(APP_SHELL))
      .then(() => self.skipWaiting()),
  )
})

self.addEventListener('activate', (event) => {
  const keep = [SHELL_CACHE, RUNTIME_CACHE]

  event.waitUntil(
    caches
      .keys()
      .then((keys) =>
        Promise.all(keys.filter((key) => !keep.includes(key)).map((key) => caches.delete(key))),
      )
      .then(() => self.clients.claim()),
  )
})

async function trimRuntimeCache() {
  const cache = await caches.open(RUNTIME_CACHE)
  const keys = await cache.keys()

  if (keys.length <= RUNTIME_MAX_ENTRIES) {
    return
  }

  await Promise.all(
    keys.slice(0, keys.length - RUNTIME_MAX_ENTRIES).map((key) => cache.delete(key)),
  )
}

self.addEventListener('fetch', (event) => {
  const request = event.request

  if (request.method !== 'GET') {
    return
  }

  const url = new URL(request.url)

  if (url.origin !== self.location.origin || url.pathname.includes('/api/')) {
    return
  }

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((response) => {
          if (response.ok) {
            const copy = response.clone()
            caches.open(SHELL_CACHE).then((cache) => cache.put('./index.html', copy))
          }

          return response
        })
        .catch(() => caches.match('./index.html').then((cached) => cached ?? Response.error())),
    )
    return
  }

  event.respondWith(
    caches.open(RUNTIME_CACHE).then(async (cache) => {
      const cached = await cache.match(request)

      const network = fetch(request)
        .then((response) => {
          if (response.ok) {
            cache.put(request, response.clone()).then(trimRuntimeCache)
          }

          return response
        })
        .catch(() => cached ?? Response.error())

      return cached ?? network
    }),
  )
})
