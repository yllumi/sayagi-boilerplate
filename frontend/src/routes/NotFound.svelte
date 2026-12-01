<script lang="ts">
  import { link } from 'svelte-spa-router'
</script>

<svelte:head>
  <title>404 · Sayagi Svelte</title>
</svelte:head>

<div class="mx-auto flex w-full max-w-lg flex-col items-center px-4 py-24 text-center">
  <span class="badge badge-warning badge-outline">404</span>
  <h1 class="mt-4 text-3xl font-bold tracking-tight">Halaman tidak ditemukan</h1>
  <p class="mt-2 text-base-content/60">
    Route Svelte yang Anda buka tidak terdaftar di <code class="text-xs">src/App.svelte</code>.
  </p>
  <a class="btn btn-primary mt-6" href="/" use:link>Kembali ke beranda</a>
</div>
