<script lang="ts">
  import { Block, Button, Preloader } from 'framework7-svelte'
  import type { ErrorDisplay } from '../errors'

  interface Props {
    state: 'loading' | 'empty' | 'error'
    title?: string
    message?: string
    error?: ErrorDisplay | null
    actionLabel?: string
    onAction?: () => void
  }

  let { state, title, message, error = null, actionLabel, onAction }: Props = $props()

  const resolvedTitle = $derived(
    title ??
      (state === 'loading'
        ? 'Memuat data'
        : state === 'error'
          ? (error?.title ?? 'Terjadi kesalahan')
          : 'Belum ada data'),
  )

  const resolvedMessage = $derived(message ?? (state === 'error' ? (error?.message ?? '') : ''))
</script>

<Block
  class="sayagi-state text-align-center"
  role={state === 'error' ? 'alert' : 'status'}
  aria-live={state === 'error' ? 'assertive' : 'polite'}
>
  {#if state === 'loading'}
    <Preloader size="44" />
  {:else}
    <div class="sayagi-state-icon" aria-hidden="true">
      {state === 'error' ? '!' : '∅'}
    </div>
  {/if}

  <div class="sayagi-state-title">{resolvedTitle}</div>

  {#if resolvedMessage}
    <p class="sayagi-state-message">{resolvedMessage}</p>
  {/if}

  {#if state === 'error' && error?.code}
    <p class="sayagi-state-code">
      Kode error: <code>{error.code}</code>
      {#if error.traceId}
        · trace <code>{error.traceId}</code>
      {/if}
    </p>
  {/if}

  {#if state === 'error' && error && error.troubleshooting.length > 0}
    <ul class="sayagi-state-steps">
      {#each error.troubleshooting as step, index (index)}
        <li>{step}</li>
      {/each}
    </ul>
  {/if}

  {#if actionLabel && onAction}
    <Button class="margin-top" small tonal onclick={onAction}>{actionLabel}</Button>
  {/if}
</Block>
