import type { ReportSectionLevel } from "~/composables/api/queries/useReports";

/**
 * Grouped presentation for a report page — the client half of the server's
 * App\Services\Reports\ReportSections. Given the page's rows (already ordered
 * by the section keys) and `meta.sections`, produces the display sequence the
 * table renders: a header row when a group opens, the data rows, and a
 * subtotal row when the group closes.
 *
 * Subtotals come from the server (computed over the whole group, keyed by the
 * group's dimension keys joined by a unit separator), so a group that spans
 * pages still totals correctly; its subtotal prints on the page where the
 * group ends, which `ends_on_page` tells us for the page's last group.
 */

export const SECTION_SEPARATOR = "";

export type SectionRow = Record<string, any> & {
  __id: string;
  /** Present on a group header: the header text. */
  __section?: string;
  /** Present on a subtotal row: the label placed in the first non-numeric column. */
  __subtotal?: string;
  __level?: number;
};

export function compositeKey(row: Record<string, any>, keys: string[]): string {
  return keys.map((k) => (row[k] === null || row[k] === undefined ? "" : String(row[k]))).join(SECTION_SEPARATOR);
}

export function interleaveSections(
  rows: Record<string, any>[],
  sections: ReportSectionLevel[],
  format: (row: Record<string, any>, key: string) => string,
  /** Column key that carries the subtotal label. */
  labelColumn: string | null,
): SectionRow[] {
  const out: SectionRow[] = [];
  let n = 0;
  const id = () => `s${n++}`;
  if (!sections.length) return rows.map((r) => ({ ...r, __id: id() }));

  const keys = sections.map((s) => s.key);
  const open: (string | undefined)[] = [];
  const openRow: (Record<string, any> | undefined)[] = [];

  const label = (row: Record<string, any>, level: ReportSectionLevel) => {
    const parts = (level.label_keys?.length ? level.label_keys : [level.label])
      .map((k) => format(row, k).trim())
      .filter((t) => t !== "" && t !== "—");
    return parts.length ? parts.join("  ·  ") : "(none)";
  };

  const close = (from: number, atPageEnd = false) => {
    for (let i = sections.length - 1; i >= from; i--) {
      if (open[i] === undefined) continue;
      const level = sections[i]!;
      if (level.subtotal && (!atPageEnd || level.ends_on_page)) {
        const totals = level.subtotals?.[open[i]!] ?? {};
        const row: SectionRow = { ...totals, __id: id(), __level: i, __subtotal: `${label(openRow[i]!, level)} TOTAL` };
        if (labelColumn) row[labelColumn] = row.__subtotal;
        out.push(row);
      }
      open[i] = undefined;
      openRow[i] = undefined;
    }
  };

  for (const row of rows) {
    let brk: number | null = null;
    for (let i = 0; i < sections.length; i++) {
      if (open[i] !== compositeKey(row, keys.slice(0, i + 1))) {
        brk = i;
        break;
      }
    }
    if (brk !== null) {
      close(brk);
      for (let i = brk; i < sections.length; i++) {
        open[i] = compositeKey(row, keys.slice(0, i + 1));
        openRow[i] = row;
        out.push({ __id: id(), __level: i, __section: label(row, sections[i]!) });
      }
    }
    out.push({ ...row, __id: id() });
  }
  close(0, true);

  return out;
}
