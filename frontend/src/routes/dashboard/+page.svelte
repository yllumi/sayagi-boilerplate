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
  import StateBlock from '../lib/components/StateBlock.svelte'
  import { api } from '../lib/api'
  import { auth } from '../lib/auth.svelte'
  import { PANEL_URL, WEB_URL } from '../lib/config'
  import { describeError, type ErrorDisplay } from '../lib/errors'
  import type { FeatureFlags } from '../lib/features'
  import type { HealthPayload } from '../lib/types'

  let { f7router }: { f7router?: { navigate: (url: string, options?: object) => void } } = $props()

  let health = $state<HealthPayload | null>(null)
  let healthError = $state<ErrorDisplay | null>(null)
  let checking = $state(false)
  let features = $state<FeatureFlags | null>(null)
  let featuresError = $state<ErrorDisplay | null>(null)

  async function loadHealth() {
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

  async function loadFeatures() {
    featuresError = null

    try {
      features = await api.get<FeatureFlags>('/features')
    } catch (error) {
      features = null
      featuresError = describeError(error)
    }
  }

  function onPtrRefresh(done: () => void) {
    Promise.all([loadHealth(), loadFeatures()]).finally(done)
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
        await Promise.all([loadHealth(), loadFeatures()])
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
      <StateBlock state="loading" title="Memuat profil" />
    {:else}
      <StateBlock
        state="empty"
        title="Belum masuk"
        message="Silakan masuk untuk membuka dashboard."
        actionLabel="Masuk"
        onAction={() => f7router?.navigate('/login/', { replaceState: true })}
      />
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
    {#if healthError}
      <StateBlock state="error" error={healthError} actionLabel="Coba lagi" onAction={loadHealth} />
    {:else if checking && !health}
      <StateBlock state="loading" title="Memeriksa dependensi" />
    {:else if health}
      <List strong inset dividers>
        {#each Object.entries(health.checks) as [name, value] (name)}
          <ListItem title={name} after={value}>
            {#snippet media()}
              <span class="sayagi-status-dot {value === 'ok' ? '' : 'is-error'}"></span>
            {/snippet}
          </ListItem>
        {/each}
        <ListItem title="PHP" after={health.php} />
      </List>
      <Block>
        <Button tonal small onclick={loadHealth} disabled={checking}>Refresh health</Button>
      </Block>
    {:else}
      <StateBlock
        state="empty"
        title="Belum ada data"
        message="Tarikan ke bawah untuk memuat ulang."
        actionLabel="Periksa sekarang"
        onAction={loadHealth}
      />
    {/if}

    <BlockTitle>Fitur aktif</BlockTitle>
    {#if featuresError}
      <StateBlock
        state="error"
        error={featuresError}
        actionLabel="Coba lagi"
        onAction={loadFeatures}
      />
    {:else if features}
      <List strong inset dividers>
        {#each Object.entries(features) as [name, enabled] (name)}
          <ListItem title={name} after={enabled ? 'aktif' : 'nonaktif'}>
            {#snippet media()}
              <span class="sayagi-status-dot {enabled ? '' : 'is-error'}"></span>
            {/snippet}
          </ListItem>
        {/each}
      </List>
    {:else}
      <StateBlock state="loading" title="Memuat fitur" />
    {/if}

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
