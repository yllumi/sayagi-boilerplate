<script lang="ts">
  import { onMount } from 'svelte'
  import Router, { link, replace } from 'svelte-spa-router'
  import { APP_NAME, PANEL_URL, WEB_URL } from './lib/config'
  import { auth } from './lib/auth.svelte'
  import Dashboard from './routes/Dashboard.svelte'
  import Home from './routes/Home.svelte'
  import Login from './routes/Login.svelte'
  import NotFound from './routes/NotFound.svelte'

  const routes = {
    '/': Home,
    '/login': Login,
    '/dashboard': Dashboard,
    '*': NotFound,
  }

  let dark = $state(false)

  function applyTheme(value: boolean) {
    dark = value
    document.documentElement.dataset.theme = value ? 'dark' : 'light'
    localStorage.setItem('sayagi.theme', value ? 'dark' : 'light')
  }

  async function logout() {
    await auth.logout()
    await replace('/login')
  }

  onMount(() => {
    applyTheme(localStorage.getItem('sayagi.theme') === 'dark')
    void auth.restore()
  })
</script>

<div class="flex min-h-screen flex-col bg-base-200">
  <header class="navbar border-b border-base-300 bg-base-100 px-4 lg:px-8">
    <div class="flex-1">
      <a class="btn btn-ghost gap-2 px-2 text-lg font-bold" href="/" use:link>
        <span class="grid size-8 place-items-center rounded-lg bg-primary text-primary-content">
          S
        </span>
        {APP_NAME}
      </a>
    </div>

    <nav class="flex items-center gap-1">
      <a class="btn btn-ghost btn-sm" href="/" use:link>Beranda</a>

      {#if auth.isAuthenticated}
        <a class="btn btn-ghost btn-sm" href="/dashboard" use:link>Dashboard</a>
        <button class="btn btn-ghost btn-sm" onclick={logout}>Keluar</button>
      {:else}
        <a class="btn btn-primary btn-sm" href="/login" use:link>Masuk</a>
      {/if}

      <a class="btn btn-ghost btn-sm" href={WEB_URL} target="_blank" rel="noreferrer">
        Dashboard Web
      </a>

      <a class="btn btn-ghost btn-sm" href={PANEL_URL} target="_blank" rel="noreferrer">
        Panel Admin
      </a>

      <button
        class="btn btn-ghost btn-sm btn-square"
        aria-label="Ganti tema"
        onclick={() => applyTheme(!dark)}
      >
        {dark ? '☀' : '☾'}
      </button>
    </nav>
  </header>

  <main class="flex-1">
    <Router {routes} />
  </main>

  <footer class="footer footer-center border-t border-base-300 p-4 text-xs text-base-content/60">
    Aplikasi mobile (PWA) · Webman 2 · yllumi/sayagi · Svelte 5
  </footer>
</div>
