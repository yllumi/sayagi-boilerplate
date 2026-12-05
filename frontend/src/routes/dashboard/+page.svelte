<script lang="ts">
  import { goto } from '$app/navigation'
  import { resolve } from '$app/paths'
  import StateBlock from '$lib/components/StateBlock.svelte'
  import { api } from '$lib/api'
  import { auth } from '$lib/auth.svelte'
  import { APP_NAME, PANEL_URL, WEB_URL } from '$lib/config'
  import { describeError, type ErrorDisplay } from '$lib/errors'
  import type { FeatureFlags } from '$lib/features'
  import type { HealthPayload } from '$lib/types'

  const loginHref = resolve('/login')

  let health = $state<HealthPayload | null>(null)
  let healthError = $state<ErrorDisplay | null>(null)
  let checking = $state(false)
  let features = $state<FeatureFlags | null>(null)
  let featuresError = $state<ErrorDisplay | null>(null)
  let loaded = $state(false)
  let redirecting = $state(false)

  async function loadHealth(): Promise<void> {
    checking = true
    healthError = null

    try {
      health = await api.get<HealthPayload>('/health?deep=1')
    } catch (error) {
      health = null
      healthError = describeError(error)
    } finally {
      checking = false
    }
  }

  async function loadFeatures(): Promise<void> {
    featuresError = null

    try {
      features = await api.get<FeatureFlags>('/features')
    } catch (error) {
      features = null
      featuresError = describeError(error)
    }
  }

  function logout(): void {
    void auth.logout().then(() => goto(loginHref, { replaceState: true }))
  }

  $effect(() => {
    if (!auth.isAuthenticated && !auth.restoring && !redirecting) {
      redirecting = true
      void goto(loginHref, { replaceState: true })
    }
  })

  $effect(() => {
    if (!loaded && auth.isAuthenticated && auth.user) {
      loaded = true
      void Promise.all([loadHealth(), loadFeatures()])
    }
  })
</script>

<svelte:head>
  <title>Dashboard · {APP_NAME}</title>
</svelte:head>

{#if !auth.user}
  <div class="card bg-base-100 shadow-sm">
    <div class="card-body">
      {#if auth.restoring}
        <StateBlock state="loading" title="Memuat profil" />
      {:else}
        <StateBlock
          state="empty"
          title="Belum masuk"
          message="Silakan masuk untuk membuka dashboard."
          actionLabel="Masuk"
          onAction={() => goto(loginHref, { replaceState: true })}
        />
      {/if}
    </div>
  </div>
{:else}
  <div class="space-y-6">
    <section class="card bg-base-100 shadow-sm">
      <div class="card-body gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
          <div
            class="grid size-14 place-items-center rounded-full bg-primary/15 text-xl font-bold text-primary"
            aria-hidden="true"
          >
            {(auth.user.name ?? 'U').slice(0, 1).toUpperCase()}
          </div>
          <div>
            <h1 class="text-2xl font-bold">{auth.user.name}</h1>
            <p class="text-sm text-base-content/60">
              @{auth.user.username ?? '-'} · {auth.user.email ?? 'email belum diisi'}
            </p>
            <div class="mt-1 flex flex-wrap gap-1">
              <span class="badge badge-outline badge-sm">{auth.user.status}</span>
              <span class="badge badge-outline badge-sm">{auth.role?.name ?? 'tanpa role'}</span>
              {#if auth.isSuper}
                <span class="badge badge-warning badge-sm">superadmin</span>
              {/if}
            </div>
          </div>
        </div>
        <div class="flex flex-wrap gap-2">
          <button
            class="btn btn-outline btn-sm"
            type="button"
            disabled={checking}
            onclick={() => void Promise.all([loadHealth(), loadFeatures()])}
          >
            {#if checking}<span class="loading loading-spinner loading-xs"></span>{/if}
            Muat ulang
          </button>
          <button class="btn btn-error btn-sm" type="button" onclick={logout}>Keluar</button>
        </div>
      </div>
    </section>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div class="stat rounded-box bg-base-100 shadow-sm">
        <div class="stat-title">User ID</div>
        <div class="stat-value text-2xl">{auth.user.id}</div>
      </div>
      <div class="stat rounded-box bg-base-100 shadow-sm">
        <div class="stat-title">Role</div>
        <div class="stat-value text-2xl">{auth.role?.name ?? '-'}</div>
      </div>
      <div class="stat rounded-box bg-base-100 shadow-sm">
        <div class="stat-title">Status</div>
        <div class="stat-value text-2xl">{auth.user.status}</div>
      </div>
      <div class="stat rounded-box bg-base-100 shadow-sm">
        <div class="stat-title">Login terakhir</div>
        <div class="stat-value text-base">{auth.user.last_login ?? '-'}</div>
      </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
      <section class="card bg-base-100 shadow-sm">
        <div class="card-body">
          <h2 class="card-title text-base">Health check</h2>
          {#if healthError}
            <StateBlock
              state="error"
              error={healthError}
              actionLabel="Coba lagi"
              onAction={() => void loadHealth()}
            />
          {:else if checking && !health}
            <StateBlock state="loading" title="Memeriksa dependensi" />
          {:else if health}
            <ul class="divide-y divide-base-200">
              {#each Object.entries(health.checks) as [name, value] (name)}
                <li class="flex items-center justify-between gap-3 py-2 text-sm">
                  <span>{name}</span>
                  <span class="badge {value === 'ok' ? 'badge-success' : 'badge-error'} badge-sm">
                    {value}
                  </span>
                </li>
              {/each}
              <li class="flex items-center justify-between gap-3 py-2 text-sm">
                <span>PHP</span>
                <span class="font-medium">{health.php}</span>
              </li>
            </ul>
          {:else}
            <StateBlock
              state="empty"
              title="Belum ada data"
              actionLabel="Periksa sekarang"
              onAction={() => void loadHealth()}
            />
          {/if}
        </div>
      </section>

      <section class="card bg-base-100 shadow-sm">
        <div class="card-body">
          <h2 class="card-title text-base">Fitur aktif</h2>
          {#if featuresError}
            <StateBlock
              state="error"
              error={featuresError}
              actionLabel="Coba lagi"
              onAction={() => void loadFeatures()}
            />
          {:else if features}
            <ul class="divide-y divide-base-200">
              {#each Object.entries(features) as [name, enabled] (name)}
                <li class="flex items-center justify-between gap-3 py-2 text-sm">
                  <span>{name}</span>
                  <span class="badge {enabled ? 'badge-success' : 'badge-ghost'} badge-sm">
                    {enabled ? 'aktif' : 'nonaktif'}
                  </span>
                </li>
              {/each}
            </ul>
          {:else}
            <StateBlock state="loading" title="Memuat fitur" />
          {/if}
        </div>
      </section>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
      <section class="card bg-base-100 shadow-sm">
        <div class="card-body">
          <h2 class="card-title text-base">Privileges</h2>
          <pre class="sayagi-pre rounded-box bg-base-200 p-3 text-xs">{JSON.stringify(
              auth.privileges,
              null,
              2,
            )}</pre>
        </div>
      </section>

      <section class="card bg-base-100 shadow-sm">
        <div class="card-body">
          <h2 class="card-title text-base">JWT claims</h2>
          <pre class="sayagi-pre rounded-box bg-base-200 p-3 text-xs">{JSON.stringify(
              auth.claims,
              null,
              2,
            )}</pre>
        </div>
      </section>
    </div>

    <section class="card bg-base-100 shadow-sm">
      <div class="card-body">
        <h2 class="card-title text-base">Tautan</h2>
        <div class="flex flex-wrap gap-2">
          <a class="btn btn-outline btn-sm" href={WEB_URL} rel="external" data-sveltekit-reload>
            Dashboard web (sayagi)
          </a>
          <a class="btn btn-outline btn-sm" href={PANEL_URL} rel="external" data-sveltekit-reload>
            Panel admin
          </a>
        </div>
      </div>
    </section>
  </div>
{/if}
