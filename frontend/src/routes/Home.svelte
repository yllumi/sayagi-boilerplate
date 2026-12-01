<script lang="ts">
  import { onMount } from 'svelte'
  import { link } from 'svelte-spa-router'
  import { api } from '../lib/api'
  import { APP_NAME, LANDING_URL, PANEL_URL, WEB_URL } from '../lib/config'
  import type { HealthPayload } from '../lib/types'

  let health = $state<HealthPayload | null>(null)
  let healthError = $state<string | null>(null)
  let checking = $state(false)

  async function check(deep = false) {
    checking = true
    healthError = null

    try {
      health = await api.get<HealthPayload>(`/health${deep ? '?deep=1' : ''}`)
    } catch (error) {
      health = null
      healthError = error instanceof Error ? error.message : 'API tidak dapat dihubungi.'
    } finally {
      checking = false
    }
  }

  onMount(() => {
    void check()
  })
</script>

<svelte:head>
  <title>{APP_NAME}</title>
</svelte:head>

<div class="mx-auto w-full max-w-6xl px-4 py-12 lg:px-8">
  <section class="hero rounded-3xl border border-base-300 bg-base-100">
    <div class="hero-content max-w-3xl flex-col items-start py-14 text-left">
      <span class="badge badge-primary badge-outline">Starter project</span>
      <h1 class="mt-4 text-4xl font-black tracking-tight lg:text-6xl">Webman + Sayagi + Svelte</h1>
      <p class="mt-4 max-w-2xl text-base-content/70">
        Ini adalah <strong>aplikasi mobile (PWA)</strong> berbasis Svelte 5. Panel
        <code class="rounded bg-base-200 px-1.5 py-0.5 text-sm">/panel</code> dipakai untuk
        administrasi, sedangkan dashboard pengguna versi web dirender oleh halaman sayagi di
        <code class="rounded bg-base-200 px-1.5 py-0.5 text-sm">/dashboard</code>.
      </p>

      <div class="mt-8 flex flex-wrap gap-3">
        <a class="btn btn-primary" href="/login" use:link>Masuk ke aplikasi</a>
        <a class="btn btn-outline" href={WEB_URL} target="_blank" rel="noreferrer">
          Dashboard Web
        </a>
        <a class="btn btn-ghost" href={PANEL_URL} target="_blank" rel="noreferrer"> Panel Admin </a>
        <a class="btn btn-ghost" href={LANDING_URL}>Beranda</a>
      </div>
    </div>
  </section>

  <section class="mt-8 grid gap-4 md:grid-cols-3">
    <article class="card border border-base-300 bg-base-100">
      <div class="card-body">
        <h2 class="card-title text-base">Administrasi</h2>
        <p class="text-sm text-base-content/70">
          <code class="text-xs">/panel</code> memakai UI bawaan sayagi: user, role, privilege, menu, setting,
          dan Redis browser.
        </p>
      </div>
    </article>

    <article class="card border border-base-300 bg-base-100">
      <div class="card-body">
        <h2 class="card-title text-base">Dashboard pengguna (web)</h2>
        <p class="text-sm text-base-content/70">
          <code class="text-xs">/dashboard</code> dirender page router sayagi dan membaca session panel.
          Gunakan untuk pengalaman web/desktop.
        </p>
      </div>
    </article>

    <article class="card border border-base-300 bg-base-100">
      <div class="card-body">
        <h2 class="card-title text-base">Aplikasi mobile (PWA)</h2>
        <p class="text-sm text-base-content/70">
          SPA di <code class="text-xs">/spa/</code> memakai
          <code class="text-xs">svelte-spa-router</code> dan service worker, sehingga bisa dipasang
          ke home screen. Autentikasi memakai JWT dari <code class="text-xs">/api/*</code>.
        </p>
      </div>
    </article>
  </section>

  <section class="card mt-8 border border-base-300 bg-base-100">
    <div class="card-body">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="card-title text-base">Status API</h2>
          <p class="text-sm text-base-content/70">Cek konektivitas backend dari browser.</p>
        </div>

        <div class="flex gap-2">
          <button class="btn btn-sm btn-outline" disabled={checking} onclick={() => check(false)}>
            {checking ? 'Memeriksa...' : 'Cek dasar'}
          </button>
          <button class="btn btn-sm btn-primary" disabled={checking} onclick={() => check(true)}>
            Cek database & Redis
          </button>
        </div>
      </div>

      {#if health}
        <div class="mt-4 rounded-xl bg-base-200 p-4 font-mono text-xs">
          <div class="mb-2 flex items-center gap-2">
            <span class="badge {health.status === 'ok' ? 'badge-success' : 'badge-warning'}">
              {health.status}
            </span>
            <span class="text-base-content/60">
              {health.app} · v{health.version} · {health.env}
            </span>
          </div>
          <pre class="whitespace-pre-wrap">{JSON.stringify(health.checks, null, 2)}</pre>
        </div>
      {:else if healthError}
        <div class="alert alert-error mt-4 text-sm">{healthError}</div>
      {/if}
    </div>
  </section>
</div>
