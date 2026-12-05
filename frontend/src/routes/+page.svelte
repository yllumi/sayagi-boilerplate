<script lang="ts">
  import { onMount } from 'svelte'
  import {
    Block,
    BlockTitle,
    Button,
    Card,
    CardContent,
    Chip,
    Fab,
    FabButton,
    Icon,
    Link,
    List,
    ListItem,
    Navbar,
    Page,
  } from 'framework7-svelte'
  import { api } from '../lib/api'
  import { auth } from '../lib/auth.svelte'
  import { APP_NAME, PANEL_URL, WEB_URL } from '../lib/config'
  import { describeError, type ErrorDisplay } from '../lib/errors'
  import type { HealthPayload } from '../lib/types'

  let health = $state<HealthPayload | null>(null)
  let healthError = $state<ErrorDisplay | null>(null)
  let checking = $state(false)

  async function checkHealth(deep = false) {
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

  function onPtrRefresh(done: () => void) {
    checkHealth(true).finally(done)
  }

  onMount(() => {
    void checkHealth()
  })
</script>

<Page name="home" class="sayagi-has-fab" ptr {onPtrRefresh}>
  <Navbar title={APP_NAME}>
    {#snippet left()}
      <Link panelOpen="left" iconF7="bars" aria-label="Buka menu" />
    {/snippet}
    {#snippet right()}
      {#if auth.isAuthenticated}
        <Link href="/dashboard/" iconF7="person_crop_circle" aria-label="Dashboard" />
      {:else}
        <Link href="/login/" iconF7="lock" aria-label="Masuk" />
      {/if}
    {/snippet}
  </Navbar>

  <Block class="sayagi-hero">
    <Chip text="Aplikasi Svelte · PWA" color="orange" />
    <h1 class="margin-top-half">Webman + Sayagi + Svelte</h1>
    <p>
      Contoh antarmuka Framework7 untuk pengalaman mobile. Panel <b>/panel</b> dipakai untuk
      administrasi, sedangkan dashboard pengguna versi web dirender halaman sayagi di
      <b>/dashboard</b>.
    </p>
  </Block>

  <Card>
    <CardContent>
      <div class="row justify-content-between align-items-center">
        <div>
          <div class="sayagi-status">
            <span class="sayagi-status-dot {health?.status === 'ok' ? '' : 'is-error'}"></span>
            {#if checking}
              Memeriksa API...
            {:else if health}
              API {health.status} · v{health.version}
            {:else}
              API tidak tersedia
            {/if}
          </div>
          <div class="block-footer no-margin-top no-padding-top">
            {health
              ? `${health.app} · ${health.env}`
              : (healthError?.message ?? 'Tarikan ke bawah untuk memuat ulang.')}
          </div>
          {#if healthError?.code}
            <div class="block-footer no-margin-top no-padding-top">
              Kode <code>{healthError.code}</code>
              {#if healthError.traceId}
                · trace <code>{healthError.traceId}</code>
              {/if}
            </div>
          {/if}
        </div>
        <Button small tonal onclick={() => checkHealth(true)} disabled={checking}>Cek DB</Button>
      </div>
    </CardContent>
  </Card>

  <BlockTitle>Peruntukan fitur</BlockTitle>
  <List strong inset dividers>
    <ListItem
      link={PANEL_URL}
      external
      title="Administrasi"
      subtitle="Panel sayagi: user, role, privilege, setting, Redis"
      after="Panel"
    />
    <ListItem
      link={WEB_URL}
      external
      title="Dashboard pengguna (web)"
      subtitle="Halaman PHP/SSR untuk pengalaman desktop"
      after="Web"
    />
    <ListItem
      link="/dashboard/"
      title="Aplikasi Svelte"
      subtitle="Contoh Framework7 untuk mobile, login JWT"
      after="Aktif"
    />
  </List>

  <BlockTitle>Status layanan</BlockTitle>
  <List strong inset dividers>
    {#if health}
      {#each Object.entries(health.checks) as [name, value] (name)}
        <ListItem title={name} after={value}>
          {#snippet media()}
            <span class="sayagi-status-dot {value === 'ok' ? '' : 'is-error'}"></span>
          {/snippet}
        </ListItem>
      {/each}
    {:else}
      <ListItem
        title="Belum ada data"
        subtitle={checking
          ? 'Memeriksa dependensi...'
          : 'Jalankan pengecekan untuk melihat status.'}
      />
    {/if}
  </List>

  <Block>
    <Button large fill raised href="/login/" disabled={auth.isAuthenticated}>
      {auth.isAuthenticated ? 'Sudah masuk' : 'Masuk ke aplikasi'}
    </Button>
    <Button large tonal class="margin-top" href="/dashboard/">
      {auth.isAuthenticated ? 'Buka dashboard' : 'Lihat dashboard'}
    </Button>
  </Block>

  <Fab position="right-bottom">
    <FabButton onclick={() => checkHealth(true)} aria-label="Muat ulang status">
      <Icon f7="arrow_clockwise" />
    </FabButton>
  </Fab>
</Page>
