<script lang="ts">
  import { Block, Button, Navbar, Page } from 'framework7-svelte'
</script>

<Page name="notfound">
  <Navbar title="Tidak ditemukan" backLink="Kembali" />

  <Block class="text-align-center">
    <div
      class="display-flex flex-direction-column justify-content-center align-items-center"
      style="min-height: 60vh"
    >
      <div style="font-size: 64px; font-weight: 800; letter-spacing: -0.04em">404</div>
      <p style="max-width: 280px">Halaman yang Anda tuju tidak terdaftar di router aplikasi ini.</p>
      <Button fill raised href="/">Kembali ke beranda</Button>
    </div>
  </Block>
</Page>
