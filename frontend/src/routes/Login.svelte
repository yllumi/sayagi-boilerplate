<script lang="ts">
  import { link, push } from 'svelte-spa-router'
  import { auth } from '../lib/auth.svelte'
  import { PANEL_URL } from '../lib/config'

  let username = $state('')
  let password = $state('')
  let showPassword = $state(false)

  async function submit(event: SubmitEvent) {
    event.preventDefault()

    if (await auth.login(username.trim(), password)) {
      password = ''
      await push('/dashboard')
    }
  }
</script>

<svelte:head>
  <title>Masuk · Sayagi Svelte</title>
</svelte:head>

<div class="mx-auto flex w-full max-w-md flex-col justify-center px-4 py-16">
  <div class="card border border-base-300 bg-base-100 shadow-sm">
    <div class="card-body">
      <h1 class="card-title text-2xl">Masuk</h1>
      <p class="text-sm text-base-content/70">
        Gunakan akun panel sayagi. Akun dibuat lewat <code class="text-xs">composer setup</code>
        atau <code class="text-xs">php webman sayagi:user:create</code>.
      </p>

      {#if auth.isAuthenticated}
        <div class="alert alert-success mt-4 text-sm">
          Anda sudah masuk sebagai <strong>{auth.user?.name ?? auth.user?.username}</strong>.
        </div>
        <a class="btn btn-primary mt-4" href="/dashboard" use:link>Buka dashboard</a>
      {:else}
        <form class="mt-6 space-y-4" onsubmit={submit}>
          <label class="form-control w-full">
            <span class="label-text mb-1.5 font-medium">Username atau email</span>
            <input
              class="input input-bordered w-full"
              name="username"
              autocomplete="username"
              bind:value={username}
              required
            />
          </label>

          <label class="form-control w-full">
            <span class="label-text mb-1.5 font-medium">Password</span>
            <div class="join w-full">
              <input
                class="input input-bordered join-item w-full"
                name="password"
                type={showPassword ? 'text' : 'password'}
                autocomplete="current-password"
                bind:value={password}
                required
              />
              <button
                class="btn btn-outline join-item"
                type="button"
                onclick={() => (showPassword = !showPassword)}
              >
                {showPassword ? 'Sembunyikan' : 'Lihat'}
              </button>
            </div>
          </label>

          {#if auth.error}
            <div class="alert alert-error text-sm">{auth.error}</div>
          {/if}

          <button class="btn btn-primary w-full" type="submit" disabled={auth.loading}>
            {auth.loading ? 'Memproses...' : 'Masuk'}
          </button>
        </form>
      {/if}

      <div class="divider my-4 text-xs">atau</div>

      <a class="btn btn-ghost btn-sm" href={PANEL_URL} target="_blank" rel="noreferrer">
        Buka panel admin sayagi
      </a>
    </div>
  </div>
</div>
