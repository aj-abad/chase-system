interface ConfirmOptions {
  title: string
  description?: string
  confirmLabel?: string
  cancelLabel?: string
  /**
   * Optional async work to run after the user clicks Confirm. The modal
   * dismisses immediately when Confirm is clicked — the action runs in the
   * background and its result is awaited via the returned promise. If the
   * action throws, the error is left to the global MutationCache.onError
   * toast (see app/plugins/01.vue-query.ts) and the promise resolves false.
   */
  action?: () => Promise<unknown>
  /**
   * If provided alongside `action`, a loading toast with this message is
   * shown while the action runs and dismissed when it settles. Gives the
   * user feedback that their click registered without keeping the modal
   * open. Example: "Posting document...".
   */
  feedbackToast?: string
}

interface ConfirmState {
  title: string
  description?: string
  confirmLabel: string
  cancelLabel: string
  action?: () => Promise<unknown>
  feedbackToast?: string
  resolve: (ok: boolean) => void
}

// Module-scoped singleton: only one confirm modal is visible at a time. The
// ConfirmModalHost component (mounted once in the default layout) reads this
// via useConfirmHost() and renders the actual UIModal.
const state = ref<ConfirmState | null>(null)

/**
 * Imperative confirm dialog, like a nicer window.confirm.
 *
 * ```ts
 * const confirm = useConfirm()
 *
 * // Pure prompt — resolves true/false:
 * if (!(await confirm({ title: 'Discard changes?' }))) return
 *
 * // With an integrated mutation — modal closes on click, toast shows while
 * // the mutation runs, promise resolves when it settles:
 * await confirm({
 *   title: 'Post Order Slip',
 *   description: `Post '${os.document_no}'?`,
 *   confirmLabel: 'Post',
 *   action: () => postOrderSlip(os.id),
 *   feedbackToast: 'Posting document...',
 * })
 * ```
 */
export function useConfirm() {
  return (opts: ConfirmOptions) =>
    new Promise<boolean>((resolve) => {
      state.value = {
        title: opts.title,
        description: opts.description,
        confirmLabel: opts.confirmLabel ?? 'Confirm',
        cancelLabel: opts.cancelLabel ?? 'Cancel',
        action: opts.action,
        feedbackToast: opts.feedbackToast,
        resolve,
      }
    })
}

/**
 * Internal helper consumed by ConfirmModalHost.vue only. Exposed from the
 * same module so it shares the singleton `state` ref above.
 */
export function useConfirmHost() {
  const { $toast } = useNuxtApp()

  async function onConfirm() {
    const s = state.value
    if (!s) return

    // Pure prompt — resolve and close synchronously.
    if (!s.action) {
      s.resolve(true)
      state.value = null
      return
    }

    // With an action: close the modal immediately so the user isn't stuck
    // staring at a disabled button, surface a feedback toast if requested,
    // and resolve the caller's promise only when the action settles. `s` is
    // captured in this closure, so s.resolve stays reachable after we clear
    // state.value.
    state.value = null
    const toastId = s.feedbackToast ? $toast.loading(s.feedbackToast) : null
    try {
      await s.action()
      s.resolve(true)
    } catch {
      // Error already surfaced by the global MutationCache.onError toast.
      s.resolve(false)
    } finally {
      if (toastId != null) $toast.dismiss(toastId)
    }
  }

  function close(ok: boolean) {
    state.value?.resolve(ok)
    state.value = null
  }

  return { state, onConfirm, close }
}
