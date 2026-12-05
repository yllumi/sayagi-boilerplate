<script lang="ts">
  import { goto } from '$app/navigation'
  import { resolve } from '$app/paths'
  import StateBlock from '$lib/components/StateBlock.svelte'
  import { auth } from '$lib/auth.svelte'
  import { APP_NAME, PANEL_URL } from '$lib/config'

  const dashboardHref = resolve('/dashboard')

  let username = $state('')
  let password = $state('')
  let fieldErrors = $state<Record<string, string[]>>({})

  async function login(): Promise<void> {
    auth.lastError = null
    const errors: Record<string, string[]> = {}

    if (username.trim() === '') {
      errors.username = ['Username/email wajib diisi.']
    }

    if (password === '') {
      errors.password = ['Password wajib diisi.']
    }

    fieldErrors = errors

    if (Object.keys(errors).length > 0) {
      return
    }

    if (await auth.login(username.trim(), password)) {
      password = ''
      await goto(dashboardHref, { replaceState: true })

      return
    }

    fieldErrors = auth.lastFieldErrors
  }

  function submit(event: SubmitEvent): void {
    event.preventDefault()
    void login()
  }
</script>

<svelte:head>
  <title>Masuk · {APP_NAME}</title>
</svelte:head>

<div class="mx-auto max-w-lg">
  <section class="card bg-base-100 shadow-sm">
    <div class="card-body gap-4">
      <div>
        <h1 class="text-2xl font-bold">Masuk</h1>
        <p class="text-sm text-base-content/60">Gunakan akun panel sayagi.</p>
      </div>

      {#if auth.isAuthenticated}
        <div class="alert alert-success">
          Anda sudah masuk sebagai <b>{auth.user?.name ?? auth.user?.username ?? 'pengguna'}</b>.
        </div>
        <a class="btn btn-primary" href={dashboardHref}>Buka dashboard</a>
      {:else}
        <form class="space-y-4" onsubmit={submit} novalidate>
          <label class="block">
            <span class="mb-1 block text-sm font-medium">Username atau email</span>
            <input
              class="input input-bordered w-full"
              type="text"
              name="username"
              placeholder="admin"
              autocomplete="username"
              autocapitalize="none"
              autocorrect="off"
              spellcheck="false"
              bind:value={username}
            />
            {#if fieldErrors.username}
              <p class="mt-1 text-sm text-error">{fieldErrors.username.join(' ')}</p>
            {/if}
          </label>

          <label class="block">
            <span class="mb-1 block text-sm font-medium">Password</span>
            <input
              class="input input-bordered w-full"
              type="password"
              name="password"
              placeholder="••••••••"
              autocomplete="current-password"
              bind:value={password}
            />
            {#if fieldErrors.password}
              <p class="mt-1 text-sm text-error">{fieldErrors.password.join(' ')}</p>
            {/if}
          </label>

          {#if auth.lastError}
            <StateBlock
              state="error"
              error={auth.lastError}
              actionLabel="Coba lagi"
              onAction={() => void login()}
            />
          {/if}

          <button class="btn btn-primary w-full" type="submit" disabled={auth.loading}>
            {#if auth.loading}
              <span class="loading loading-spinner loading-sm"></span>
            {/if}
            Masuk
          </button>
        </form>

        <div class="divider">Atau</div>
        <a class="btn btn-ghost" href={PANEL_URL} rel="external" data-sveltekit-reload>
          Buka panel admin sayagi
        </a>
      {/if}
    </div>
  </section>

  <p class="mt-4 text-center text-xs text-base-content/60">
    Akun dibuat lewat <code>composer setup</code> atau
    <code>php webman sayagi:user:create</code>.
  </p>
</div>
