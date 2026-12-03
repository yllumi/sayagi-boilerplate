<script lang="ts">
  import { onMount } from 'svelte'
  import { App, Block, BlockTitle, List, ListItem, Navbar, Panel, View } from 'framework7-svelte'
  import { auth } from './lib/auth.svelte'
  import { APP_NAME, BASE_PATH, LANDING_URL, PANEL_URL, WEB_URL } from './lib/config'
  import DashboardPage from './routes/Dashboard.svelte'
  import HomePage from './routes/Home.svelte'
  import LoginPage from './routes/Login.svelte'
  import NotFoundPage from './routes/NotFound.svelte'

  const routes = [
    { path: '/', component: HomePage },
    { path: '/login/', component: LoginPage },
    { path: '/dashboard/', component: DashboardPage },
    { path: '(.*)', component: NotFoundPage },
  ]

  const f7params = {
    name: APP_NAME,
    theme: 'auto',
    routes,
    view: {
      // Hash-style URLs (`#!/dashboard/`) keep deep links working without any
      // server-side rewrite while still using the Framework7 router.
      browserHistory: true,
      browserHistorySeparator: '#!',
      browserHistoryRoot: BASE_PATH,
      // Keep the transition visuals consistent with a native mobile feel.
      iosSwipeBack: true,
      iosSwipeBackElastic: true,
    },
  }

  onMount(() => {
    void auth.restore()
  })
</script>

<App {...f7params}>
  <Panel left cover>
    <Navbar title={APP_NAME} />

    <Block>
      <p>
        Aplikasi Svelte (PWA). Contoh bawaan memakai Framework7 untuk mobile; project web biasa
        dapat memakai daisyUI. Panel <b>/panel</b> untuk administrasi, dashboard pengguna versi web dirender
        halaman sayagi.
      </p>
    </Block>

    <List inset strong>
      <ListItem link="/" title="Beranda" panelClose />
      <ListItem link="/dashboard/" title="Dashboard aplikasi" panelClose />
    </List>

    <BlockTitle>Di luar aplikasi</BlockTitle>
    <List inset strong>
      <ListItem
        link={WEB_URL}
        title="Dashboard web"
        subtitle="Halaman sayagi (PHP)"
        external
        panelClose
      />
      <ListItem link={PANEL_URL} title="Panel admin" subtitle="yllumi/sayagi" external panelClose />
      <ListItem link={LANDING_URL} title="Situs utama" external panelClose />
    </List>

    <Block>
      <p class="sayagi-status">
        <span class="sayagi-status-dot {auth.isAuthenticated ? '' : 'is-error'}"></span>
        {auth.isAuthenticated ? 'Masuk sebagai ' + (auth.user?.name ?? 'pengguna') : 'Belum masuk'}
      </p>
    </Block>
  </Panel>

  <View main id="main-view" />
</App>
