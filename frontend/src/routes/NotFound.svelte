<script lang="ts">
  import { Block, Button, Navbar, Page } from 'framework7-svelte'
  import { ERROR_CATALOG } from '../lib/error-catalog.generated'

  const entry = ERROR_CATALOG['SBZ-HTTP-001']
</script>

<Page name="notfound">
  <Navbar title="Tidak ditemukan" backLink="Kembali" />

  <Block class="text-align-center">
    <div
      class="display-flex flex-direction-column justify-content-center align-items-center"
      style="min-height: 60vh"
    >
      <div style="font-size: 64px; font-weight: 800; letter-spacing: -0.04em">404</div>
      <p style="max-width: 280px">
        {entry?.message ?? 'Halaman yang Anda tuju tidak terdaftar di router aplikasi ini.'}
      </p>
      <p class="sayagi-state-code">Kode error: <code>{entry?.code ?? 'SBZ-HTTP-001'}</code></p>
      <Button class="margin-top" fill raised href="/">Kembali ke beranda</Button>
      <Button class="margin-top" href="/status">Status layanan</Button>
    </div>
  </Block>
</Page>
