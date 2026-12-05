<script lang="ts">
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

  const iconClass = $derived(
    state === 'error' ? 'bg-error/10 text-error' : 'bg-base-200 text-base-content/60',
  )
</script>

<div
  class="py-8 text-center"
  role={state === 'error' ? 'alert' : 'status'}
  aria-live={state === 'error' ? 'assertive' : 'polite'}
>
  {#if state === 'loading'}
    <span class="loading loading-spinner loading-lg text-primary" aria-hidden="true"></span>
  {:else}
    <div
      class="mx-auto mb-3 grid size-12 place-items-center rounded-full text-xl font-black {iconClass}"
      aria-hidden="true"
    >
      {state === 'error' ? '!' : '∅'}
    </div>
  {/if}

  <h2 class="text-base font-bold">{resolvedTitle}</h2>

  {#if resolvedMessage}
    <p class="mx-auto mt-1 max-w-md text-sm text-base-content/70">{resolvedMessage}</p>
  {/if}

  {#if state === 'error' && error?.code}
    <p class="mt-2 text-xs text-base-content/60">
      Kode error: <code class="text-primary">{error.code}</code>
      {#if error.traceId}
        · trace <code class="text-primary">{error.traceId}</code>
      {/if}
    </p>
  {/if}

  {#if state === 'error' && error && error.troubleshooting.length > 0}
    <ul
      class="mx-auto mt-3 max-w-md list-disc space-y-1 pl-5 text-left text-sm text-base-content/70"
    >
      {#each error.troubleshooting as step, index (index)}
        <li>{step}</li>
      {/each}
    </ul>
  {/if}

  {#if actionLabel && onAction}
    <button class="btn btn-outline btn-sm mt-4" type="button" onclick={onAction}>
      {actionLabel}
    </button>
  {/if}
</div>
