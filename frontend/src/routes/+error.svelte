<script lang="ts">
  import { resolve } from '$app/paths'
  import { page } from '$app/state'
  import { ERROR_CATALOG } from '$lib/error-catalog.generated'
  import { APP_NAME, STATUS_URL } from '$lib/config'

  const entry = ERROR_CATALOG['SBZ-HTTP-001']
  const homeHref = resolve('/')
</script>

<svelte:head>
  <title>Tidak ditemukan · {APP_NAME}</title>
</svelte:head>

<section class="hero min-h-[60vh]">
  <div class="hero-content text-center">
    <div class="max-w-md">
      <p class="text-6xl font-black tracking-tighter">{page.status}</p>
      <h1 class="mt-2 text-2xl font-bold">{entry?.title ?? 'Halaman tidak ditemukan'}</h1>
      <p class="mt-2 text-base-content/70">
        {entry?.message ??
          page.error?.message ??
          'Halaman yang Anda tuju tidak terdaftar di router aplikasi ini.'}
      </p>
      <p class="mt-3 text-xs text-base-content/60">
        Kode error: <code class="text-primary">{entry?.code ?? 'SBZ-HTTP-001'}</code>
      </p>
      <div class="mt-6 flex flex-wrap justify-center gap-2">
        <a class="btn btn-primary" href={homeHref}>Kembali ke beranda</a>
        <a class="btn btn-ghost" href={STATUS_URL} rel="external" data-sveltekit-reload>
          Status layanan
        </a>
      </div>
    </div>
  </div>
</section>
