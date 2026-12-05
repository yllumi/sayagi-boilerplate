<script lang="ts">
  import '../app.css'
  import { onMount } from 'svelte'
  import { goto } from '$app/navigation'
  import { resolve } from '$app/paths'
  import { page } from '$app/state'
  import { auth } from '$lib/auth.svelte'
  import { APP_NAME, BASE_PATH, PANEL_URL, STATUS_URL, WEB_URL } from '$lib/config'
  import { registerServiceWorker } from '$lib/pwa'

  let { children } = $props()

  const homeHref = resolve('/')
  const dashboardHref = resolve('/dashboard')
  const loginHref = resolve('/login')
  const pathname = $derived(page.url.pathname)

  onMount(() => {
    void auth.restore()
    registerServiceWorker(BASE_PATH)
  })

  function isActive(href: string): boolean {
    const strip = (value: string): string => value.replace(/\/+$/, '')

    return strip(pathname) === strip(href)
  }

  function navClass(href: string): string {
    return `btn btn-ghost btn-sm${isActive(href) ? ' btn-active' : ''}`
  }

  function menuClass(href: string): string {
    return isActive(href) ? 'active' : ''
  }

  function logout(): void {
    void auth.logout().then(() => goto(loginHref, { replaceState: true }))
  }
</script>

<svelte:head>
  <title>{APP_NAME}</title>
</svelte:head>

<div class="min-h-dvh bg-base-200">
  <header class="navbar sticky top-0 z-40 border-b border-base-300 bg-base-100 px-3 sm:px-6">
    <div class="navbar-start gap-2">
      <div class="dropdown md:hidden">
        <button class="btn btn-ghost btn-sm" type="button" tabindex="0" aria-label="Buka menu">
          ☰
        </button>
        <ul class="menu dropdown-content z-50 mt-2 w-56 rounded-box bg-base-100 p-2 shadow">
          <li><a class={menuClass(homeHref)} href={homeHref}>Beranda</a></li>
          <li><a class={menuClass(dashboardHref)} href={dashboardHref}>Dashboard</a></li>
          <li>
            <a href={PANEL_URL} rel="external" data-sveltekit-reload>Panel admin</a>
          </li>
          <li>
            <a href={WEB_URL} rel="external" data-sveltekit-reload>Dashboard web (PHP)</a>
          </li>
        </ul>
      </div>

      <a class="btn btn-ghost px-2 text-base font-bold sm:text-lg" href={homeHref}>
        <span class="inline-block size-3 rounded-full bg-primary" aria-hidden="true"></span>
        {APP_NAME}
      </a>
    </div>

    <nav class="navbar-center hidden gap-1 md:flex">
      <a class={navClass(homeHref)} href={homeHref}>Beranda</a>
      <a class={navClass(dashboardHref)} href={dashboardHref}>Dashboard</a>
      <a class="btn btn-ghost btn-sm" href={PANEL_URL} rel="external" data-sveltekit-reload>
        Panel
      </a>
    </nav>

    <div class="navbar-end gap-2">
      {#if auth.isAuthenticated}
        <div class="dropdown dropdown-end">
          <button class="btn btn-ghost btn-sm" type="button" tabindex="0">
            <span
              class="grid size-7 place-items-center rounded-full bg-primary/15 text-xs font-bold text-primary"
            >
              {(auth.user?.name ?? 'U').slice(0, 1).toUpperCase()}
            </span>
            <span class="hidden max-w-32 truncate sm:inline">{auth.user?.name ?? 'Akun'}</span>
          </button>
          <ul class="menu dropdown-content z-50 mt-2 w-56 rounded-box bg-base-100 p-2 shadow">
            <li class="menu-title truncate">
              {auth.user?.email ?? auth.user?.username ?? 'Pengguna'}
            </li>
            <li><a href={dashboardHref}>Dashboard</a></li>
            <li><button type="button" onclick={logout}>Keluar</button></li>
          </ul>
        </div>
      {:else}
        <a class="btn btn-primary btn-sm" href={loginHref}>Masuk</a>
      {/if}
    </div>
  </header>

  <main class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 sm:py-8">
    {@render children()}
  </main>

  <footer class="mx-auto w-full max-w-5xl px-4 pb-8 text-xs text-base-content/60 sm:px-6">
    <p>
      SvelteKit (adapter-static, ssr=false) · Panel <a
        class="link"
        href={PANEL_URL}
        rel="external"
        data-sveltekit-reload
      >
        sayagi
      </a>
      · <a class="link" href={STATUS_URL} rel="external" data-sveltekit-reload>Status layanan</a>
    </p>
  </footer>
</div>
