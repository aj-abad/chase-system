/**
 * Shared field-diff helpers for the audit-log popovers.
 *
 * Extracted from `DiffPopover` so the single-event diff and the coalesced
 * `GroupPopover` (see `groupable.ts`) compute "what changed" identically —
 * same hidden-field list, same numeric-equivalence rules, same formatting.
 */

/** Internal bookkeeping columns never worth showing in a diff. */
export const HIDDEN_DIFF_FIELDS = new Set(["updated_by", "doc_status_id"]);

export function toNumber(value: unknown): number | null {
  if (typeof value === "number") return Number.isFinite(value) ? value : null;
  if (typeof value === "string" && value.trim() !== "") {
    const n = Number(value);
    return Number.isFinite(n) ? n : null;
  }
  return null;
}

/**
 * Loose equality that treats `3` and `"3.00"` as the same value — the DB
 * round-trips decimals as strings, so a strict !== would flag no-op "changes".
 */
export function isEquivalent(a: unknown, b: unknown): boolean {
  if (a === b) return true;
  if (a == null && b == null) return true;
  const an = toNumber(a);
  const bn = toNumber(b);
  if (an !== null && bn !== null) return an === bn;
  return false;
}

/** Keys whose value genuinely changed, minus the hidden bookkeeping columns. */
export function changedFields(
  oldValues: Record<string, unknown> | null,
  newValues: Record<string, unknown> | null,
): string[] {
  return Object.keys(newValues ?? {}).filter((field) => {
    if (HIDDEN_DIFF_FIELDS.has(field)) return false;
    return !isEquivalent(oldValues?.[field], newValues?.[field]);
  });
}

export function formatValue(value: unknown): string {
  if (value === null || value === undefined) return "—";
  if (typeof value === "boolean") return value ? "true" : "false";
  if (typeof value === "object") return JSON.stringify(value);
  return String(value);
}
