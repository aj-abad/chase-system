import { toRef, toValue, computed } from 'vue'
import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import type { MaybeRef } from 'vue'

/**
 * Data-driven report layer. The backend exposes the whole catalogue as data:
 *   GET /api/reports        → every definition (schema: filters + columns)
 *   GET /api/reports/{slug} → run one report → { data, meta }
 * The dynamic page reports/[slug].vue renders entirely from these.
 */

export interface ReportColumn {
  key: string
  label: string
  /** currency | number | percent | date | mono | index | text */
  format?: string
  width?: string
  /** The column names a sectioned dimension: its group header carries the value, so the table hides it. */
  section?: boolean
}

/**
 * One grouping level of a sectioned report (meta.sections): the row key it
 * groups on, the columns composing its header, the subtotals for the groups
 * on this page (keyed by the group's keys joined by ""), and whether
 * the page's last group ends on this page. See useReportSections.ts.
 */
export interface ReportSectionLevel {
  dimension: string
  key: string
  label: string
  label_keys: string[]
  subtotal: boolean
  subtotals?: Record<string, Record<string, number>>
  ends_on_page: boolean
}

export interface ReportFilterOption {
  value: string | number
  label: string
}

export interface ReportFilterDef {
  key: string
  /** date_range | status | lookup_multi | select | boolean | text | number | date | stock_sign */
  type: string
  label?: string
  /** lookup endpoint for lookup_multi (e.g. "suppliers") */
  source?: string
  options?: ReportFilterOption[]
  default?: string | number
}

export interface ReportDefinition {
  slug: string
  title: string
  /** Phosphor canonical icon name (e.g. "chart-bar"); resolved via reportIcon(). */
  icon?: string
  code?: string
  category?: string
  description?: string
  builder: string
  columns: ReportColumn[]
  filters: ReportFilterDef[]
  totals?: string[]
}

export interface ReportRunMeta {
  report: string | null
  slug: string
  title: string
  category?: string
  /** Rows on this page (`data.length`). For the size of the whole run see `total`. */
  count: number
  columns: ReportColumn[]
  filters: ReportFilterDef[]
  start_date?: string
  end_date?: string
  /** Sums across the entire result set — every page, not just the one in `data`. */
  totals?: Record<string, number>
  /** Grouping levels for a sectioned report; absent for a flat one. */
  sections?: ReportSectionLevel[]
  note?: string

  // ── Paging window ────────────────────────────────────────────────────────
  page: number
  per_page: number
  /** Rows reachable by paging (i.e. `matched`, after any cap). */
  total: number
  last_page: number
  from: number | null
  to: number | null
  /** False for reports answered as one fixed set (and for exports). */
  paginated: boolean

  // ── Truncation ───────────────────────────────────────────────────────────
  /** Rows the filters actually match, before any cap. */
  matched: number
  /** The cap applied to the whole result set (a Top-N, or the export safety limit). */
  row_limit: number | null
  /** True when a cap hides rows — `matched` exceeds `total`. */
  truncated: boolean
}

export interface ReportRunResponse {
  data: Record<string, any>[]
  meta: ReportRunMeta
}

/** The full report catalogue (definitions). Cached for the session. */
export function useReportsRegistry() {
  const { $api } = useNuxtApp()
  return useQuery<ReportDefinition[]>({
    queryKey: ['reports', 'registry'],
    queryFn: () => $api<{ data: ReportDefinition[] }>('/reports').then((r) => r.data),
    staleTime: Infinity,
  })
}

/** Run one report. `filters` is a flat param bag (arrays are sent CSV-joined). */
export function useReportData(
  slug: MaybeRef<string>,
  filters: MaybeRef<Record<string, any>>,
  enabled: MaybeRef<boolean> = true,
) {
  const { $api } = useNuxtApp()
  const resolvedSlug = toRef(slug)
  const resolvedFilters = toRef(filters)
  const resolvedEnabled = toRef(enabled)

  return useQuery<ReportRunResponse>({
    queryKey: ['reports', 'data', resolvedSlug, resolvedFilters],
    queryFn: () => {
      const params: Record<string, string> = {}
      for (const [key, value] of Object.entries(toValue(resolvedFilters))) {
        if (value === '' || value === null || value === undefined) continue
        if (Array.isArray(value)) {
          if (value.length === 0) continue
          params[key] = value.join(',')
        } else if (typeof value === 'boolean') {
          if (value) params[key] = '1'
        } else {
          params[key] = String(value)
        }
      }
      const qs = new URLSearchParams(params).toString()
      return $api<ReportRunResponse>(`/reports/${toValue(resolvedSlug)}${qs ? '?' + qs : ''}`)
    },
    enabled: computed(() => toValue(resolvedEnabled) && !!toValue(resolvedSlug)),
    // Turning a page keeps the current rows on screen (and the table's column
    // widths) while the next page loads, rather than flashing the skeleton.
    placeholderData: keepPreviousData,
  })
}
