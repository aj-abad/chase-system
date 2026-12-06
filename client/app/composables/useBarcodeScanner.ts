import type { Ref } from 'vue'

interface UseBarcodeScannerOptions {
  /** Max ms between keystrokes to accept as scanner input (default: 100) */
  maxKeystrokeGapMs?: number
  /** Reactive flag to enable/disable the listener (default: true) */
  enabled?: Ref<boolean> | boolean
}

/**
 * Global keystroke capture for USB barcode scanners.
 *
 * Barcode scanners send rapid keystrokes (< 100ms apart) followed by Enter.
 * Manual typing is slower and gets rejected by the speed gate. The composable
 * captures scanner input globally — no need to focus an input element.
 *
 * ```ts
 * const { buffer } = useBarcodeScanner({}, (barcode) => {
 *   console.log('Scanned:', barcode)
 * })
 * ```
 */
export function useBarcodeScanner(
  options: UseBarcodeScannerOptions = {},
  onScan: (barcode: string) => void,
) {
  const { maxKeystrokeGapMs = 100, enabled = true } = options

  const buffer = ref('')
  const lastKeystrokeGap = ref<number | null>(null)

  let lastKeystrokeTime = 0
  let resetTimer: ReturnType<typeof setTimeout> | null = null

  function isEnabled(): boolean {
    return typeof enabled === 'boolean' ? enabled : enabled.value
  }

  function onKeyDown(e: KeyboardEvent) {
    if (!isEnabled()) return

    // Ignore modifier combos and non-printable keys (except Enter)
    if (e.ctrlKey || e.altKey || e.metaKey) return

    if (e.key === 'Enter') {
      if (buffer.value.length > 0) {
        onScan(buffer.value)
        buffer.value = ''
        lastKeystrokeTime = 0
      }
      return
    }

    // Only accept printable single characters
    if (e.key.length !== 1) return

    const now = Date.now()
    const gap = lastKeystrokeTime ? now - lastKeystrokeTime : 0
    lastKeystrokeGap.value = lastKeystrokeTime ? gap : null

    // If gap is too large and buffer already has content, this is manual typing — reset
    if (buffer.value.length > 0 && gap > maxKeystrokeGapMs) {
      buffer.value = ''
    }

    buffer.value += e.key
    lastKeystrokeTime = now

    // Auto-clear buffer if no keystroke follows within timeout
    if (resetTimer) clearTimeout(resetTimer)
    resetTimer = setTimeout(() => {
      buffer.value = ''
      lastKeystrokeGap.value = null
    }, maxKeystrokeGapMs * 3)
  }

  onMounted(() => {
    window.addEventListener('keydown', onKeyDown)
  })

  onUnmounted(() => {
    window.removeEventListener('keydown', onKeyDown)
    if (resetTimer) clearTimeout(resetTimer)
  })

  return { buffer, lastKeystrokeGap }
}
