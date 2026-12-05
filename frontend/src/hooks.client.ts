import { base } from '$app/paths'

/**
 * The previous Framework7 example used hash URLs (`/spa/#!/dashboard/`).
 * Redirect legacy bookmarks to the equivalent SvelteKit history route.
 */
function redirectLegacyHash(): void {
  const hash = window.location.hash

  if (!hash.startsWith('#!/')) {
    return
  }

  const [path, search] = hash.slice(3).split('?')
  const target = path.replace(/^\/+/, '').replace(/\/+$/, '')

  if (target === '') {
    return
  }

  window.location.replace(`${base}/${target}${search ? `?${search}` : ''}`)
}

export function init(): void {
  redirectLegacyHash()
  window.addEventListener('hashchange', redirectLegacyHash)
}
