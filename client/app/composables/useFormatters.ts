import { format, isValid, parseISO } from "date-fns";

export function useFormatters() {
  function formatCurrency(val: number | null | undefined) {
    if (val === null || val === undefined) return "—";
    return (
      "P" + Number(val).toLocaleString("en", { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    );
  }

  /**
   * Plain number with grouping separators and no currency symbol — for count,
   * quantity, and ledger-money columns. Defaults to 0–2 fraction digits; pass
   * `{ minimumFractionDigits: 2 }` for money-style two-decimal output.
   */
  function formatNumber(
    val: number | string | null | undefined,
    opts: { minimumFractionDigits?: number; maximumFractionDigits?: number } = {},
  ) {
    if (val === null || val === undefined || val === "") return "—";
    const n = typeof val === "number" ? val : Number(val);
    if (!Number.isFinite(n)) return "—";
    const minimumFractionDigits = opts.minimumFractionDigits ?? 0;
    const maximumFractionDigits = opts.maximumFractionDigits ?? Math.max(2, minimumFractionDigits);
    return n.toLocaleString("en", { minimumFractionDigits, maximumFractionDigits });
  }

  function formatDate(val: string | null | undefined) {
    if (!val) return "—";
    const date = parseISO(val);
    if (!isValid(date)) return val;
    return format(date, "MMM d, yyyy");
  }

  function formatPercentage(val: string | number | null | undefined) {
    if (val === "" || val === 0) return "";
    if (val === null || val === undefined) return "";
    return (
      Number(val).toLocaleString("en", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + "%"
    );
  }

  function formatDateTime(val: string | null | undefined) {
    if (!val) return "—";
    const date = parseISO(val);
    if (!isValid(date)) return val;
    const includeYear = date.getFullYear() !== new Date().getFullYear();
    return format(date, includeYear ? "MMM d, yyyy, h:mm a" : "MMM d, h:mm a");
  }

  return { formatCurrency, formatNumber, formatDate, formatDateTime, formatPercentage };
}
