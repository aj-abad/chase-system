import type { AuditTrailEvent } from "~/composables/api/types/audit-trail";

/**
 * Coalescing dictionary for the audit log.
 *
 * Some actions fire a burst of near-simultaneous rows by one user: every line
 * item written when a document is saved, every scan during a picking session.
 * Left raw they bury the meaningful header events. We collapse a run of
 * same-kind, same-user events within GROUP_WINDOW_MS into ONE summary row with
 * a details popover (see `History/GroupPopover.vue`).
 *
 * ── What counts as a line item ──────────────────────────────────────────────
 * Line-item child rows are detected structurally by morph-class suffix
 * (`…Item` / `…Line`), so a new transactional module's child rows coalesce with
 * no change here — they no longer need to be added to an allowlist. Header
 * lifecycle + domain actions (created on the parent, posted/printed/cancelled/
 * unposted) never match the suffix and always stand alone — they are the events
 * the coalescing is meant to surface.
 *
 * Keep this file the single source of truth for "is this a line item":
 * `isLineItemType` is imported by Item.vue for its single-row labels so the two
 * never diverge.
 */

export type AuditGroupKind = "line-added" | "line-updated" | "line-removed" | "scan";

/**
 * Max gap between two consecutive events for them to stay in one group.
 * Applied neighbour-to-neighbour, so a continuous picking session of scans
 * 2 min apart coalesces into a single row even across 30+ minutes.
 */
export const GROUP_WINDOW_MS = 10 * 60 * 1000;

/**
 * Auditable types whose rows are per-line children, not document headers.
 * Line-item morphs end in "Item"/"Line" (`PurchaseOrderItem`, `VanLoadingLine`,
 * …); no document-header morph does. The leading letter guard excludes the
 * master `App\Models\Item` model, whose preceding char is a namespace backslash.
 */
const LINE_ITEM_RE = /[A-Za-z](?:Item|Line)$/;
const SCAN_ITEM_RE = /PicklistScanItem$/;

export function isLineItemType(auditableType?: string | null): boolean {
  return typeof auditableType === "string" && LINE_ITEM_RE.test(auditableType);
}

/**
 * The groupable kind for an event, or null if it must always stand alone.
 *
 * Note: a scan-item *creation* (rows written when a picklist is built) is a
 * "line-added", not a "scan" — only an *update* to scanned_qty is a scan.
 */
export function groupKindFor(event: AuditTrailEvent): AuditGroupKind | null {
  if (!isLineItemType(event.auditable_type)) return null;

  const isScanItem = SCAN_ITEM_RE.test(event.auditable_type as string);

  switch (event.action) {
    case "created":
      return "line-added";
    case "deleted":
      return "line-removed";
    case "updated":
      return isScanItem ? "scan" : "line-updated";
    default:
      return null;
  }
}

export const GROUP_LABELS: Record<AuditGroupKind, string> = {
  "line-added": "Line item(s) added",
  "line-updated": "Line item(s) updated",
  "line-removed": "Line item(s) removed",
  scan: "Items scanned",
};

/** A single timeline row: either one event, or a coalesced run of them. */
export type AuditRow =
  | { kind: "single"; id: string; event: AuditTrailEvent }
  | {
      kind: "group";
      id: string;
      groupKind: AuditGroupKind;
      events: AuditTrailEvent[];
      user: AuditTrailEvent["user"];
      created_at: string;
    };

/** Same user (treating null as its own bucket) — never merge across users. */
function sameUser(a: AuditTrailEvent, b: AuditTrailEvent): boolean {
  return (a.user?.id ?? null) === (b.user?.id ?? null);
}

/**
 * Collapse a time-descending event list into display rows. A run of ≥2
 * adjacent events sharing kind + user, each within GROUP_WINDOW_MS of the
 * previous, becomes one group row; everything else passes through as a single.
 * Input order is preserved (newest first), so a group lands at the timestamp
 * of its newest member.
 */
export function buildAuditRows(events: AuditTrailEvent[]): AuditRow[] {
  const rows: AuditRow[] = [];
  let i = 0;

  while (i < events.length) {
    const head = events[i]!;
    const kind = groupKindFor(head);

    if (kind === null) {
      rows.push({ kind: "single", id: `s-${head.id}`, event: head });
      i += 1;
      continue;
    }

    const run: AuditTrailEvent[] = [head];
    let j = i + 1;
    while (j < events.length) {
      const next = events[j]!;
      const prev = run[run.length - 1]!;
      const gap = Math.abs(new Date(prev.created_at).getTime() - new Date(next.created_at).getTime());
      if (groupKindFor(next) !== kind || !sameUser(head, next) || gap > GROUP_WINDOW_MS) break;
      run.push(next);
      j += 1;
    }

    if (run.length >= 2) {
      rows.push({
        kind: "group",
        id: `g-${kind}-${head.id}-${run[run.length - 1]!.id}`,
        groupKind: kind,
        events: run,
        user: head.user,
        created_at: head.created_at,
      });
    } else {
      rows.push({ kind: "single", id: `s-${head.id}`, event: head });
    }
    i = j;
  }

  return rows;
}

/**
 * Best-effort one-liner naming a single member inside a group popover.
 * Prefers the item description; falls back to the linked order slip (picklist
 * lines carry no item) and finally an em dash. Field-level diffs for
 * updated/scan members are rendered separately by the popover.
 */
export function memberDescription(event: AuditTrailEvent): string {
  const src = event.new_values ?? event.old_values ?? {};

  const desc = src["item_description"];
  if (typeof desc === "string" && desc.length > 0) return desc;

  const osId = src["order_slip_id"];
  if (osId != null) return `Order Slip #${osId}`;

  return "—";
}
