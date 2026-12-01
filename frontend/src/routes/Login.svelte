<script lang="ts">
  import { Block, BlockTitle, Button, List, ListInput, Link, Navbar, Page } from 'framework7-svelte'
  import StateBlock from '../lib/components/StateBlock.svelte'
  import { auth } from '../lib/auth.svelte'
  import { PANEL_URL } from '../lib/config'

  let { f7router }: { f7router?: { navigate: (url: string, options?: object) => void } } = $props()

  let username = $state('')
  let password = $state('')
  let fieldErrors = $state<Record<string, string[]>>({})

  async function submit() {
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
      f7router?.navigate('/dashboard/', { replaceState: true })

      return
    }

    fieldErrors = auth.lastFieldErrors
  }
</script>

<Page name="login">
  <Navbar title="Masuk" backLink="Kembali" />

  {#if auth.isAuthenticated}
    <Block>
      <p>
        Anda sudah masuk sebagai <b>{auth.user?.name ?? auth.user?.username ?? 'pengguna'}</b>.
      </p>
      <Button large fill raised href="/dashboard/">Buka dashboard</Button>
    </Block>
  {:else}
    <Block>
      <p>
        Gunakan akun panel sayagi. Akun dibuat lewat <code>composer setup</code> atau
        <code>php webman sayagi:user:create</code>.
      </p>
    </Block>

    <List strong inset>
      <ListInput
        label="Username atau email"
        type="text"
        placeholder="admin"
        clearButton
        autocapitalize="none"
        autocorrect="off"
        spellcheck="false"
        onInput={(event) => (username = (event.target as HTMLInputElement).value)}
      />
      {#if fieldErrors.username}
        <p class="sayagi-field-error">{fieldErrors.username.join(' ')}</p>
      {/if}
      <ListInput
        label="Password"
        type="password"
        placeholder="••••••••"
        onInput={(event) => (password = (event.target as HTMLInputElement).value)}
        onkeyup={(event) => {
          if (event.key === 'Enter') void submit()
        }}
      />
      {#if fieldErrors.password}
        <p class="sayagi-field-error">{fieldErrors.password.join(' ')}</p>
      {/if}
    </List>

    {#if auth.lastError}
      <StateBlock state="error" error={auth.lastError} actionLabel="Coba lagi" onAction={submit} />
    {/if}

    <Block>
      <Button
        large
        fill
        raised
        type="button"
        preloader={auth.loading}
        disabled={auth.loading}
        onclick={submit}
      >
        Masuk
      </Button>
    </Block>

    <BlockTitle>Atau</BlockTitle>
    <List strong inset>
      <Link class="item-link" href={PANEL_URL} external>
        <div class="item-content">
          <div class="item-inner">
            <div class="item-title">Buka panel admin sayagi</div>
          </div>
        </div>
      </Link>
    </List>
  {/if}
</Page>
