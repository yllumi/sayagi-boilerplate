<script lang="ts">
  import { onMount } from 'svelte'
  import { resolve } from '$app/paths'
  import StateBlock from '$lib/components/StateBlock.svelte'
  import { api } from '$lib/api'
  import { auth } from '$lib/auth.svelte'
  import { APP_NAME, PANEL_URL, WEB_URL } from '$lib/config'
  import { describeError, type ErrorDisplay } from '$lib/errors'
  import type { HealthPayload } from '$lib/types'

  const dashboardHref = resolve('/dashboard')
  const loginHref = resolve('/login')

  let health = $state<HealthPayload | null>(null)
  let healthError = $state<ErrorDisplay | null>(null)
  let checking = $state(false)

  async function checkHealth(deep = false): Promise<void> {
    checking = true
    healthError = null

    try {
      health = await api.get<HealthPayload>(`/health${deep ? '?deep=1' : ''}`)
    } catch (error) {
      health = null
      healthError = describeError(error)
    } finally {
      checking = false
    }
  }

  onMount(() => {
    void checkHealth()
  })
</script>

<svelte:head>
  <title>Beranda · {APP_NAME}</title>
</svelte:head>

<div class="space-y-6">
  <section class="card bg-base-100 shadow-sm">
    <div class="card-body gap-4">
      <div class="flex flex-wrap gap-2">
        <span class="badge badge-primary">SvelteKit</span>
        <span class="badge badge-outline">adapter-static</span>
        <span class="badge badge-outline">ssr=false</span>
        <span class="badge badge-outline">PWA</span>
      </div>
      <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Webman + Sayagi + SvelteKit</h1>
      <p class="max-w-3xl text-base-content/70">
        Contoh antarmuka daisyUI + Tailwind untuk aplikasi web. Panel <b>/panel</b> dipakai untuk
        administrasi, dashboard pengguna versi PHP dirender halaman sayagi di <b>/dashboard</b>, dan
        aplikasi ini adalah SPA SvelteKit yang dilayani di <b>/spa/</b>.
      </p>
      <div class="card-actions">
        <a class="btn btn-primary" href={dashboardHref}>Buka dashboard aplikasi</a>
        {#if !auth.isAuthenticated}
          <a class="btn btn-ghost" href={loginHref}>Masuk</a>
        {/if}
      </div>
    </div>
  </section>

  <div class="grid gap-4 lg:grid-cols-2">
    <section class="card bg-base-100 shadow-sm">
      <div class="card-body">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="card-title text-base">Status API</h2>
            <p class="text-sm text-base-content/60">GET /api/health</p>
          </div>
          <span class="badge {health?.status === 'ok' ? 'badge-success' : 'badge-error'} badge-sm">
            {checking ? 'memeriksa' : (health?.status ?? 'tidak tersedia')}
          </span>
        </div>

        {#if healthError}
          <StateBlock
            state="error"
            error={healthError}
            actionLabel="Coba lagi"
            onAction={() => checkHealth(true)}
          />
        {:else if checking && !health}
          <StateBlock state="loading" title="Memeriksa API" />
        {:else if health}
          <dl class="grid grid-cols-2 gap-3 text-sm">
            <div>
              <dt class="text-base-content/60">Aplikasi</dt>
              <dd class="font-medium">{health.app}</dd>
            </div>
            <div>
              <dt class="text-base-content/60">Environment</dt>
              <dd class="font-medium">{health.env}</dd>
            </div>
            <div>
              <dt class="text-base-content/60">Versi</dt>
              <dd class="font-medium">{health.version}</dd>
            </div>
            <div>
              <dt class="text-base-content/60">PHP</dt>
              <dd class="font-medium">{health.php}</dd>
            </div>
          </dl>
        {:else}
          <StateBlock
            state="empty"
            title="Belum ada data"
            actionLabel="Periksa sekarang"
            onAction={() => checkHealth(true)}
          />
        {/if}

        <div class="card-actions justify-end">
          <button
            class="btn btn-outline btn-sm"
            type="button"
            disabled={checking}
            onclick={() => checkHealth(true)}
          >
            {#if checking}<span class="loading loading-spinner loading-xs"></span>{/if}
            Cek database
          </button>
        </div>
      </div>
    </section>

    <section class="card bg-base-100 shadow-sm">
      <div class="card-body">
        <h2 class="card-title text-base">Peruntukan permukaan</h2>
        <ul class="space-y-3 text-sm">
          <li class="rounded-box border border-base-300 p-3">
            <a class="link link-hover font-semibold" href={dashboardHref}>Aplikasi SvelteKit</a>
            <p class="text-base-content/60">
              SPA/PWA ini: routing SvelteKit, login JWT, offline shell.
            </p>
          </li>
          <li class="rounded-box border border-base-300 p-3">
            <a
              class="link link-hover font-semibold"
              href={PANEL_URL}
              rel="external"
              data-sveltekit-reload
            >
              Panel admin
            </a>
            <p class="text-base-content/60">
              Backoffice sayagi: user, role, privilege, setting, CMS.
            </p>
          </li>
          <li class="rounded-box border border-base-300 p-3">
            <a
              class="link link-hover font-semibold"
              href={WEB_URL}
              rel="external"
              data-sveltekit-reload
            >
              Dashboard web (PHP)
            </a>
            <p class="text-base-content/60">Halaman sayagi/SSR untuk pengalaman desktop.</p>
          </li>
        </ul>
      </div>
    </section>
  </div>

  <section class="card bg-base-100 shadow-sm">
    <div class="card-body">
      <h2 class="card-title text-base">Status layanan</h2>
      {#if health}
        <ul class="divide-y divide-base-200">
          {#each Object.entries(health.checks) as [name, value] (name)}
            <li class="flex items-center justify-between gap-3 py-2 text-sm">
              <span>{name}</span>
              <span class="badge {value === 'ok' ? 'badge-success' : 'badge-error'} badge-sm">
                {value}
              </span>
            </li>
          {/each}
        </ul>
      {:else}
        <p class="text-sm text-base-content/60">
          {checking ? 'Memeriksa dependensi...' : 'Jalankan pengecekan untuk melihat status.'}
        </p>
      {/if}
    </div>
  </section>
</div>
