import type { MaybeRefOrGetter } from "vue";
import type { ScanItem, UnknownScan } from "~/components/Scan/types";

/** An over-scanned line: scanned quantity exceeds what the document ordered. */
export interface ExceededRow {
  id: number;
  description: string;
  legacyCode: string;
  uom: string;
  ordered: number;
  scanned: number;
  over: number;
}

/**
 * Derives misscan state from a document's scan lines plus the session's unknown
 * scans. A "misscan" is either an over-quantity line (scanned > ordered) or a
 * barcode that matched no line on the document. Shared by the inline misscan
 * panel and the blocking gate so both agree on exactly when scanning must stop.
 */
export function useMisscans(
  items: MaybeRefOrGetter<ScanItem[]>,
  unknownScans: MaybeRefOrGetter<UnknownScan[]>,
) {
  const exceededItems = computed<ExceededRow[]>(() => {
    const out: ExceededRow[] = [];
    for (const si of toValue(items)) {
      const o = Number(si.ordered_qty) || 0;
      const s = Number(si.scanned_qty) || 0;
      if (s > o) {
        out.push({
          id: si.id,
          description: si.item_description,
          legacyCode: si.item?.code ?? "—",
          uom: si.uom,
          ordered: o,
          scanned: s,
          over: s - o,
        });
      }
    }
    return out;
  });

  const hasMisscans = computed(
    () => toValue(unknownScans).length > 0 || exceededItems.value.length > 0,
  );

  return { exceededItems, hasMisscans };
}
