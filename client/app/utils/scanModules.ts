import {
  PhArrowArcLeft,
  PhArrowUDownLeft,
  PhHandshake,
  PhListChecks,
  PhVan,
  PhWarehouse,
} from "@phosphor-icons/vue";
import { format, parseISO } from "date-fns";
import type { ScanModule } from "~/components/Scan/types";
import type { DocumentStatus } from "~/composables/api/types/common";

/**
 * The doc statuses a document can be scanned against. Scanning is warehouse
 * floor work: a document is posted to release it to the crew and printed to
 * hand it over — an OPEN one is still a draft being assembled. Mirrors
 * PicklistController::SCANNABLE_STATUSES; the picker asks the backend for the
 * same set via `scannable=1`.
 */
export const SCANNABLE_DOC_STATUSES: DocumentStatus[] = ["POSTED", "PRINTED"];

function formatDate(d: string | null | undefined) {
  if (!d) return "—";
  try {
    return format(parseISO(d), "MMM d, yyyy");
  } catch {
    return d;
  }
}

function normalizeItemScan(raw: Record<string, any>) {
  return {
    id: raw.id,
    doc_status_name: raw.doc_status_name,
    scan_completed_at: raw.scan_completed_at,
    scan_items: (raw.items ?? []).map((line: Record<string, any>) => ({
      ...line,
      ordered_qty: Number(line.qty),
      scanned_qty: Number(line.scan_qty ?? 0),
    })),
  };
}

/**
 * The single source of truth for scan transaction types. Drives both the
 * /scan picker grid and the dynamic /scan/[type]/[id] page. Adding a type =
 * one entry here (+ its backend scan endpoints); no new page file.
 */
export const SCAN_MODULES: Record<string, ScanModule[]> = {
  Sales: [
    {
      type: "picklist",
      endpoint: "picklists",
      label: "Picklist",
      icon: PhListChecks,
      shortcut: "1",
      groupBy: "supplier",
      ready: true,
      requiresTeamLead: true,
      release: {
        label: "Release to WRR",
        confirm:
          "This closes the pick and creates the Warehouse Release Report from what was scanned. Unscanned quantities stay outstanding on their order slips.",
        path: (id) => `/warehouse-manifests/from-picklist/${id}`,
        next: (wrr) => `/transactions/wrr/${wrr.id}`,
      },
      labelFor: (r) => `#${r.id} · ${formatDate(r.picklist_date)} · ${r.picker ?? "—"}`,
    },
    {
      // The load check (legacy TSM055): the crew scans what goes onto the
      // truck against the loading document, before release() moves the stock.
      // Van loadings keep state on a plain `status`, so the document is
      // normalized here: lines are the scan targets (loaded qty = ordered).
      type: "van-loading",
      endpoint: "van-loadings",
      label: "Van Loading",
      icon: PhVan,
      shortcut: "2",
      groupBy: "supplier",
      ready: true,
      scannableStatuses: ["OPEN", "LOADING"],
      normalizeDocument: (raw) => ({
        id: raw.id,
        doc_status_name: raw.status,
        scan_items: (raw.lines ?? []).map((l: Record<string, any>) => ({
          id: l.id,
          item_id: l.item_id,
          item_description: l.item_description,
          uom: l.uom,
          ordered_qty: Number(l.qty),
          scanned_qty: Number(l.scanned_qty),
          item: l.item ?? null,
        })),
      }),
      labelFor: (r) => `VL #${r.id} · ${formatDate(r.delivery_date)} · ${r.salesman?.name ?? "—"}`,
    },
  ],
  Returns: [
    {
      type: "customer-returns",
      endpoint: "credit-memos",
      label: "Customer Return",
      ready: true,
      scannableStatuses: ["OPEN"],
      normalizeDocument: normalizeItemScan,
      icon: PhArrowUDownLeft,
      shortcut: "3",
      groupBy: "supplier",
      labelFor: (r) => `CM #${r.id} — ${r.customer?.name ?? "—"}`,
    },
    {
      type: "returns-to-supplier",
      endpoint: "damage-memos",
      label: "Return to Supplier",
      ready: true,
      scannableStatuses: ["OPEN"],
      normalizeDocument: normalizeItemScan,
      icon: PhArrowArcLeft,
      shortcut: "4",
      labelFor: (r) => `DM #${r.id} — ${r.supplier?.name ?? "—"}`,
    },
  ],
  Supplier: [
    {
      type: "stock-receiving",
      endpoint: "stock-receivings",
      label: "Stock Receiving",
      ready: true,
      startsFromPo: true,
      finishTo: "/transactions/stock-receiving",
      scannableStatuses: ["OPEN"],
      normalizeDocument: normalizeItemScan,
      icon: PhWarehouse,
      shortcut: "5",
      labelFor: (r) => `SR #${r.id} — ${r.supplier?.name ?? "—"}${r.ref_no ? ` · Invoice ${r.ref_no}` : ""}`,
    },
    {
      // Servicing lives in `servicing-orders` (the canonical consignment table,
      // supplier + customer + service charge). Its scan flow is the legacy
      // two-actor TSM063 model: a picker opens a session and counts by barcode
      // (scan-to-create — the doc has no pre-built lines), then hands off to the
      // office to price + complete. Scannable only while SCAN_STAGED.
      type: "supplier-servicing",
      endpoint: "servicing-orders",
      label: "Supplier Servicing",
      icon: PhHandshake,
      shortcut: "6",
      ready: true,
      scanToCreate: true,
      scannableStatuses: ["SCAN_STAGED", "LOADING"],
      normalizeDocument: (raw) => ({
        id: raw.order.id,
        doc_status_name: raw.order.doc_status_name,
        scan_to_create: raw.order.source === "scan",
        scan_items: (raw.order.lines ?? []).map((l: Record<string, any>) => ({
          id: l.id,
          item_id: l.item_id,
          item_description: l.item_description,
          uom: l.uom,
          // Scan-built line: no ordered target, so ordered mirrors scanned (the
          // shared table/progress read both; over-scan never triggers).
          ordered_qty: Number(raw.order.source === "scan" ? l.scanned_qty : l.qty),
          scanned_qty: Number(l.scanned_qty),
          item: l.item ?? null,
        })),
      }),
      labelFor: (r) =>
        `SVC #${r.id} — ${r.supplier?.name ?? r.supplier_hint ?? "new session"}`,
    },
  ],
};

/** Flat list of every scan module across categories. */
export const SCAN_MODULE_LIST: ScanModule[] = Object.values(SCAN_MODULES).flat();

/** Resolve a scan module by its route slug (the `[type]` param). */
export function scanModuleByType(type: string): ScanModule | undefined {
  return SCAN_MODULE_LIST.find((m) => m.type === type);
}
