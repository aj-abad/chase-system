import { CalendarDate } from "@internationalized/date";
import type { DateRange } from "reka-ui";

interface UseDateRangeParamOptions {
  /** Params key holding the start date (ISO YYYY-MM-DD). Defaults to `date_from`. */
  fromKey?: string;
  /** Params key holding the end date (ISO YYYY-MM-DD). Defaults to `date_to`. */
  toKey?: string;
  /**
   * When true (default), changing the date range resets `params.page` to 1.
   * Matches the behavior of the other filter watchers.
   */
  resetPageOnChange?: boolean;
}

/**
 * Two-way bridge between a `DateRange` for a `<UIDateRangePicker>` and a pair
 * of ISO date strings on a params ref.
 *
 * - On setup, hydrates the range from the current params (useful when params
 *   were just rehydrated from the URL by `useUrlSyncedParams`, or when a
 *   saved view was applied).
 * - On change, serializes back to params in the same format the old inline
 *   watcher used (`YYYY-MM-DD`), so backend contracts are untouched.
 *
 * Malformed strings are logged and treated as empty — a bad URL won't break
 * the page.
 *
 * @example
 * const params = useUrlSyncedParams({ date_from: '', date_to: '', ... })
 * const dateRange = useDateRangeParam(params)
 * // <UIDateRangePicker v-model="dateRange" />
 */
export function useDateRangeParam(
  params: Ref<Record<string, any>>,
  opts: UseDateRangeParamOptions = {},
): Ref<DateRange> {
  const fromKey = opts.fromKey ?? "date_from";
  const toKey = opts.toKey ?? "date_to";
  const resetPage = opts.resetPageOnChange ?? true;

  const initial: DateRange = {
    start: parseIsoToCalendarDate(params.value[fromKey]),
    end: parseIsoToCalendarDate(params.value[toKey]),
  };

  const dateRange = ref<DateRange>(initial) as Ref<DateRange>;

  watch(
    dateRange,
    (val) => {
      const next = {
        ...params.value,
        [fromKey]: val.start ? formatCalendarDate(val.start) : "",
        [toKey]: val.end ? formatCalendarDate(val.end) : "",
      };
      if (resetPage) next.page = 1;
      params.value = next;
    },
    { deep: true },
  );

  return dateRange;
}

// ── Helpers ────────────────────────────────────────────────────────────────

function parseIsoToCalendarDate(v: unknown): CalendarDate | undefined {
  if (typeof v !== "string" || v === "") return undefined;
  // Match the YYYY-MM-DD shape the backend uses; reject anything else.
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(v);
  if (!m) {
    console.warn(`[useDateRangeParam] ignoring malformed date param: ${v}`);
    return undefined;
  }
  const [, y, mo, d] = m;
  try {
    return new CalendarDate(Number(y), Number(mo), Number(d));
  } catch (e) {
    console.warn(`[useDateRangeParam] could not construct CalendarDate for ${v}`, e);
    return undefined;
  }
}

function formatCalendarDate(d: { year: number; month: number; day: number }): string {
  return `${d.year}-${String(d.month).padStart(2, "0")}-${String(d.day).padStart(2, "0")}`;
}
