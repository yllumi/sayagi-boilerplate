<script lang="ts">
  import { onMount } from 'svelte'
  import {
    Block,
    BlockTitle,
    Button,
    Card,
    CardContent,
    Link,
    List,
    ListItem,
    Navbar,
    Page,
  } from 'framework7-svelte'
  import { api } from '../lib/api'
  import { auth } from '../lib/auth.svelte'
  import { PANEL_URL, WEB_URL } from '../lib/config'
  import type { HealthPayload } from '../lib/types'

  let { f7router }: { f7router?: { navigate: (url: string, options?: object) => void } } = $props()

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

  function onPtrRefresh(done: () => void) {
    loadHealth().finally(done)
  }

  function logout() {
    void auth.logout().then(() => f7router?.navigate('/login/', { replaceState: true }))
  }

  $effect(() => {
    if (!auth.isAuthenticated && !auth.restoring) {
      f7router?.navigate('/login/', { replaceState: true })
    }
  })

  onMount(() => {
    void (async () => {
      if (!auth.user && auth.isAuthenticated) {
        await auth.refresh()
      }
      if (auth.isAuthenticated) {
        await loadHealth()
      }
    })()
  })
</script>

<Page name="dashboard" ptr {onPtrRefresh}>
  <Navbar title="Dashboard">
    {#snippet left()}
      <Link panelOpen="left" iconF7="bars" aria-label="Buka menu" />
    {/snippet}
    {#snippet right()}
      {#if auth.isAuthenticated}
        <Link text="Keluar" onclick={logout} />
      {/if}
    {/snippet}
  </Navbar>

  {#if !auth.user}
    {#if auth.restoring}
      <Block>
        <div class="preloader"></div>
      </Block>
    {:else}
      <Block>
        <p>Anda belum masuk. Silakan masuk untuk membuka dashboard.</p>
        <Button large fill raised href="/login/">Masuk</Button>
      </Block>
    {/if}
  {:else}
    <Card>
      <CardContent>
        <div class="row align-items-center">
          <div class="col-20">
            <span class="sayagi-avatar">{(auth.user.name ?? 'U').slice(0, 1).toUpperCase()}</span>
          </div>
          <div class="col-80">
            <div class="item-title"><b>{auth.user.name}</b></div>
            <div class="item-subtitle">
              @{auth.user.username ?? '-'} · {auth.user.email ?? 'email belum diisi'}
            </div>
          </div>
        </div>
      </CardContent>
    </Card>

    <BlockTitle>Profil</BlockTitle>
    <List strong inset dividers>
      <ListItem title="User ID" after={String(auth.user.id)} />
      <ListItem title="Status" after={auth.user.status} />
      <ListItem title="Role" after={auth.role?.name ?? '-'} />
      <ListItem title="Super" after={auth.isSuper ? 'Ya' : 'Tidak'} />
      <ListItem title="Login terakhir" after={auth.user.last_login ?? '-'} />
    </List>

    <BlockTitle>Health check</BlockTitle>
    <List strong inset dividers>
      {#if health}
        {#each Object.entries(health.checks) as [name, value] (name)}
          <ListItem title={name} after={value}>
            {#snippet media()}
              <span class="sayagi-status-dot {value === 'ok' ? '' : 'is-error'}"></span>
            {/snippet}
          </ListItem>
        {/each}
        <ListItem title="PHP" after={health.php} />
      {:else if checking}
        <ListItem title="Memeriksa..." />
      {:else}
        <ListItem
          title="Belum ada data"
          subtitle={healthError ?? 'Tarikan ke bawah untuk memuat ulang.'}
        />
      {/if}
    </List>

    <Block>
      <Button tonal small onclick={loadHealth} disabled={checking}>Refresh health</Button>
    </Block>

    <BlockTitle>Privileges</BlockTitle>
    <Block>
      <pre class="sayagi-pre">{JSON.stringify(auth.privileges, null, 2)}</pre>
    </Block>

    <BlockTitle>JWT claims</BlockTitle>
    <Block>
      <pre class="sayagi-pre">{JSON.stringify(auth.claims, null, 2)}</pre>
    </Block>

    <BlockTitle>Tautan</BlockTitle>
    <List strong inset dividers>
      <ListItem link={WEB_URL} external title="Dashboard web (sayagi)" />
      <ListItem link={PANEL_URL} external title="Panel admin" />
    </List>

    <Block>
      <Button large fill color="red" onclick={logout}>Keluar</Button>
    </Block>
  {/if}
</Page>
