import type { MaybeRefOrGetter } from "vue";
import type { ScanResult, UnknownScan } from "~/components/Scan/types";

export type ScanStatus = "idle" | "loading" | "success" | "warning" | "error";

interface UseScanSessionOptions {
  /** The document being scanned. Only its `id` is required; null until loaded. */
  doc: MaybeRefOrGetter<{ id: number } | null>;
  /** Whether scanning is currently allowed (e.g. the document is OPEN). */
  enabled: MaybeRefOrGetter<boolean>;
  /** The scan mutation — posts a barcode and returns the updated scan item. */
  scan: (args: { id: number | string; barcode: string }) => Promise<ScanResult>;
}

/**
 * The shared scan engine behind every transaction-type scan page.
 *
 * Wires the global USB-scanner capture to a document's scan mutation and tracks
 * the live feedback state: last-scanned line (for row highlighting), unknown
 * barcodes (for the misscan panel), and an audible siren on any misscan.
 * Transaction-specific pages supply only `doc`, `enabled`, and `scan`.
 *
 * ```ts
 * const { scan, post, isPosting } = usePicklistMutations()
 * const { lastScannedItemId, unknownScans, clearUnknownScans } = useScanSession({
 *   doc: () => picklist.value,
 *   enabled: () => isOpen.value,
 *   scan,
 * })
 * ```
 */
export function useScanSession(options: UseScanSessionOptions) {
  const { doc, enabled, scan } = options;

  const scanStatus = ref<ScanStatus>("idle");
  const statusMessage = ref("Ready to scan");
  const lastScannedItemId = ref<number | null>(null);
  /** Bind to a manual-entry input's focus so scanner capture pauses while typing. */
  const manualInputFocused = ref(false);
  const unknownScans = ref<UnknownScan[]>([]);

  const { play: playMisscanSiren, muted: sirenMuted } = useMisscanSiren();

  let statusResetTimer: ReturnType<typeof setTimeout> | null = null;
  function resetStatusAfterDelay() {
    if (statusResetTimer) clearTimeout(statusResetTimer);
    statusResetTimer = setTimeout(() => {
      if (scanStatus.value !== "loading") {
        scanStatus.value = "idle";
        statusMessage.value = "Ready to scan";
        lastScannedItemId.value = null;
      }
    }, 3000);
  }

  const scanEnabled = computed(() => toValue(enabled) && !manualInputFocused.value);

  const { buffer } = useBarcodeScanner({ enabled: scanEnabled }, (barcode) => handleScan(barcode));

  async function handleScan(barcode: string) {
    const record = toValue(doc);
    if (!record || !toValue(enabled)) return;

    scanStatus.value = "loading";
    statusMessage.value = "Looking up item...";

    try {
      const result = await scan({ id: record.id, barcode });
      const item = result.scan_item;
      lastScannedItemId.value = item.id;

      if (result.warning) {
        scanStatus.value = "warning";
        statusMessage.value = result.warning;
        playMisscanSiren();
      } else {
        scanStatus.value = "success";
        statusMessage.value = `Scanned: ${item.item_description} (${item.scanned_qty}/${item.ordered_qty})`;
      }
    } catch (err: any) {
      scanStatus.value = "error";
      statusMessage.value = err?.data?.message || "Scan failed — item not found on this document";
      lastScannedItemId.value = null;
      recordUnknownScan(barcode);
      playMisscanSiren();
    }

    resetStatusAfterDelay();
  }

  function recordUnknownScan(barcode: string) {
    const existing = unknownScans.value.find((u) => u.barcode === barcode);
    if (existing) existing.count += 1;
    else unknownScans.value.push({ barcode, count: 1 });
  }

  function clearUnknownScans() {
    unknownScans.value = [];
  }

  onScopeDispose(() => {
    if (statusResetTimer) clearTimeout(statusResetTimer);
  });

  return {
    /** Live scanner buffer (for debugging / on-screen echo). */
    buffer,
    scanStatus,
    statusMessage,
    statusIndicatorClass: computed(() => STATUS_INDICATOR_CLASS[scanStatus.value]),
    statusTextClass: computed(() => STATUS_TEXT_CLASS[scanStatus.value]),
    lastScannedItemId,
    manualInputFocused,
    unknownScans,
    clearUnknownScans,
    /** Manually feed a barcode (e.g. from a manual-entry input). */
    handleScan,
    sirenMuted,
  };
}

const STATUS_INDICATOR_CLASS: Record<ScanStatus, string> = {
  idle: "bg-zinc-100 text-black/40",
  loading: "bg-blue-50 text-blue-500",
  success: "bg-emerald-50 text-emerald-600",
  warning: "bg-amber-50 text-amber-600",
  error: "bg-red-50 text-red-500",
};

const STATUS_TEXT_CLASS: Record<ScanStatus, string> = {
  idle: "text-black/60",
  loading: "text-blue-600",
  success: "text-emerald-600",
  warning: "text-amber-600",
  error: "text-red-500",
};
