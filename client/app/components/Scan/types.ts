import type { Component } from "vue";
import type { DocumentStatus } from "~/composables/api/types/common";

export interface ScanModule {
  /** Route slug — the `[type]` param in /scan/[type]/[id]. */
  type: string;
  endpoint: string;
  label: string;
  icon: Component;
  shortcut: string;
  /** Items-table grouping on the scan page (default: flat list). */
  groupBy?: "supplier" | null;
  /** Backend scan endpoints built? When false the page shows a placeholder. */
  ready?: boolean;
  /**
   * Doc statuses in which this document accepts scans. Defaults to the
   * committed set (POSTED/PRINTED) — the picklist model, where scanning happens
   * after a document is released to the floor. Scan-to-create modules override
   * it (e.g. servicing scans only while SCAN_STAGED).
   */
  scannableStatuses?: DocumentStatus[];
  /**
   * Scan-builds-the-document mode. Unlike picklists (which scan against a
   * pre-built, pre-quantified line set), these documents start empty and each
   * new item+UOM is created on first scan. Implies: no ordered target (no
   * progress bar / over-scan gate), a "start new session" entry in the picker
   * (POST /{endpoint}/scan-session), and a "finish scanning" hand-off on the
   * scan page (POST /{endpoint}/{id}/finish-scan).
   */
  scanToCreate?: boolean;
  startsFromPo?: boolean;
  finishTo?: string;
  /**
   * Map a raw GET /{endpoint}/{id} response into the shared ScanDocument shape.
   * Defaults to identity (the picklist returns ScanDocument directly). Servicing
   * wraps its document in `{ order, summary }` with `order.lines`, so it maps
   * that into `{ id, doc_status_name, scan_items }`.
   */
  normalizeDocument?: (raw: any) => ScanDocument;
  /**
   * Ask for the team leader before the first beep and refuse to scan until the
   * document carries one (POST /{endpoint}/{id}/team-lead). Legacy prompts the
   * same way: the leader is who answers for the goods that leave.
   */
  requiresTeamLead?: boolean;
  /**
   * What closing the scan produces. Picklists release into a WRR, which is the
   * document the office invoices — without it a finished scan had nowhere to go.
   */
  release?: {
    /** Action label, e.g. "Release to WRR". */
    label: string;
    /** One line of confirm-modal copy. */
    confirm: string;
    /** POST path that closes the scan, given the scanned document's id. */
    path: (id: number | string) => string;
    /** Where the picker lands afterwards, given the created document. */
    next: (created: { id: number }) => string;
  };
  labelFor: (record: Record<string, any>) => string;
}

/** Supplier nested on a scan item (present on supplier-grouped transaction types). */
export interface ScanItemSupplier {
  id: number;
  code: string | null;
  name: string;
}

/**
 * The common shape of a scannable line across every transaction type
 * (picklists, van loadings, returns, stock receivings, …). Per-entity item
 * types (e.g. PicklistScanItem) are structurally compatible supersets, so they
 * pass straight into the shared Scan components without casting.
 */
export interface ScanItem {
  id: number;
  item_id: number;
  item_description: string;
  uom: string;
  ordered_qty: number;
  scanned_qty: number;
  item?: {
    code: string;
    supplier_id?: number | null;
    supplier?: ScanItemSupplier | null;
  } | null;
}

/**
 * The minimal document shape the shared scan page needs: identity, status, and
 * its scannable lines. Per-entity document types (Picklist, etc.) are
 * structurally compatible supersets, so the generic query can read them.
 *
 * `doc_status_name` is the broad union rather than a per-entity type: the page
 * is generic across transaction types whose vocabularies differ, and even the
 * picklist's own reaches beyond SimpleDocStatus (print() moves it to PRINTED).
 */
export interface ScanDocument {
  id: number;
  doc_status_name: DocumentStatus | null;
  scan_items: ScanItem[];
  /** Present on documents that name a team leader (see ScanModule.requiresTeamLead). */
  team_lead_id?: number | null;
  team_lead_name?: string | null;
  scan_completed_at?: string | null;
  scan_to_create?: boolean;
}

/** Response from a `POST /{endpoint}/{id}/scan` call. */
export interface ScanResult {
  scan_item: ScanItem;
  /** Set when the scan succeeded but is noteworthy (e.g. over-quantity). */
  warning?: string;
}

/** A barcode that scanned but matched no line on the document. */
export interface UnknownScan {
  barcode: string;
  count: number;
}
