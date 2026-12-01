<script lang="ts">
  import { onMount } from 'svelte'
  import { replace } from 'svelte-spa-router'
  import { api } from '../lib/api'
  import { auth } from '../lib/auth.svelte'
  import type { HealthPayload } from '../lib/types'

  let health = $state<HealthPayload | null>(null)
  let healthError = $state<string | null>(null)
  let checking = $state(false)

  async function loadHealth() {
    checking = true
    healthError = null

    try {
      health = await api.get<HealthPayload>('/health?deep=1')
    } catch (error) {
      healthError = error instanceof Error ? error.message : 'Health check gagal.'
    } finally {
      checking = false
    }
  }

  async function logout() {
    await auth.logout()
    await replace('/login')
  }

  $effect(() => {
    if (!auth.isAuthenticated && !auth.restoring) {
      void replace('/login')
    }
  })

  onMount(async () => {
    if (!auth.isAuthenticated) {
      await replace('/login')
      return
    }

    if (!auth.user) {
      await auth.refresh()
    }

    if (!auth.isAuthenticated) {
      await replace('/login')
      return
    }

    void loadHealth()
  })
</script>

<svelte:head>
  <title>Dashboard · Sayagi Svelte</title>
</svelte:head>

<div class="mx-auto w-full max-w-6xl px-4 py-10 lg:px-8">
  {#if !auth.user}
    <div class="flex items-center gap-3 text-base-content/70">
      <span class="loading loading-spinner loading-sm"></span>
      Memuat profil...
    </div>
  {:else}
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-sm uppercase tracking-wide text-base-content/50">Dashboard</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight">{auth.user.name}</h1>
        <p class="text-sm text-base-content/60">
          @{auth.user.username ?? '-'} · {auth.user.email ?? 'email belum diisi'}
        </p>
      </div>

      <div class="flex gap-2">
        <button class="btn btn-outline btn-sm" onclick={loadHealth} disabled={checking}>
          {checking ? 'Memeriksa...' : 'Refresh health'}
        </button>
        <button class="btn btn-error btn-sm" onclick={logout}>Keluar</button>
      </div>
    </div>

    <div class="mt-8 grid gap-4 lg:grid-cols-3">
      <section class="card border border-base-300 bg-base-100 lg:col-span-1">
        <div class="card-body">
          <h2 class="card-title text-base">Profil</h2>
          <ul class="space-y-2 text-sm">
            <li class="flex justify-between gap-4">
              <span class="text-base-content/60">User ID</span>
              <span class="font-mono">{auth.user.id}</span>
            </li>
            <li class="flex justify-between gap-4">
              <span class="text-base-content/60">Status</span>
              <span class="badge badge-success badge-sm">{auth.user.status}</span>
            </li>
            <li class="flex justify-between gap-4">
              <span class="text-base-content/60">Role</span>
              <span>{auth.role?.name ?? '-'}</span>
            </li>
            <li class="flex justify-between gap-4">
              <span class="text-base-content/60">Super</span>
              <span>{auth.isSuper ? 'Ya' : 'Tidak'}</span>
            </li>
            <li class="flex justify-between gap-4">
              <span class="text-base-content/60">Login terakhir</span>
              <span>{auth.user.last_login ?? '-'}</span>
            </li>
          </ul>
        </div>
      </section>

      <section class="card border border-base-300 bg-base-100 lg:col-span-2">
        <div class="card-body">
          <h2 class="card-title text-base">Health check</h2>
          <p class="text-sm text-base-content/70">
            Endpoint <code class="text-xs">/api/health?deep=1</code> memeriksa database dan Redis.
          </p>

          {#if health}
            <div class="mt-3 flex flex-wrap items-center gap-2">
              <span class="badge {health.status === 'ok' ? 'badge-success' : 'badge-warning'}">
                {health.status}
              </span>
              <span class="text-xs text-base-content/60">PHP {health.php}</span>
              <span class="text-xs text-base-content/60">{health.time}</span>
            </div>

            <div class="mt-4 grid gap-2 sm:grid-cols-3">
              {#each Object.entries(health.checks) as [name, value] (name)}
                <div class="rounded-xl bg-base-200 p-3">
                  <div class="text-xs uppercase tracking-wide text-base-content/50">{name}</div>
                  <div
                    class="mt-1 font-mono text-sm {value === 'ok' ? 'text-success' : 'text-error'}"
                  >
                    {value}
                  </div>
                </div>
              {/each}
            </div>
          {:else if healthError}
            <div class="alert alert-error mt-4 text-sm">{healthError}</div>
          {:else}
            <div class="mt-4 text-sm text-base-content/60">Memuat...</div>
          {/if}
        </div>
      </section>

      <section class="card border border-base-300 bg-base-100 lg:col-span-1">
        <div class="card-body">
          <h2 class="card-title text-base">Privileges</h2>
          <p class="text-sm text-base-content/70">
            Dari tabel sayagi, diekspos lewat <code class="text-xs">/api/auth/me</code>.
          </p>
          <pre
            class="mt-3 max-h-64 overflow-auto rounded-xl bg-base-200 p-3 text-xs">{JSON.stringify(
              auth.privileges,
              null,
              2,
            )}</pre>
        </div>
      </section>

      <section class="card border border-base-300 bg-base-100 lg:col-span-2">
        <div class="card-body">
          <h2 class="card-title text-base">JWT claims</h2>
          <p class="text-sm text-base-content/70">
            Token disimpan di <code class="text-xs">localStorage</code> dan dikirim sebagai
            <code class="text-xs">Authorization: Bearer</code>.
          </p>
          <pre
            class="mt-3 max-h-64 overflow-auto rounded-xl bg-base-200 p-3 text-xs">{JSON.stringify(
              auth.claims,
              null,
              2,
            )}</pre>
        </div>
      </section>
    </div>
  {/if}
</div>
