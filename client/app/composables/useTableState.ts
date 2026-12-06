import type {
  ColumnSizingInfoState,
  ColumnSizingState,
  OnChangeFn,
  PaginationState,
  RowSelectionState,
  SortingState,
  Updater,
  VisibilityState,
} from '@tanstack/vue-table'

export interface TableStateParams {
  page?: number
  per_page?: number
  sort_by?: string
  sort_direction?: string
  [key: string]: any
}

export interface UseTableStateOptions {
  /** Stable identifier used as the localStorage key for column visibility. */
  tableId: string
  /** Default page size when params.per_page is unset. */
  defaultPageSize?: number
}

/**
 * Bridges a server-driven `params` ref with TanStack Vue Table's internal state.
 *
 * - `sorting` / `pagination` are computed from params; change handlers write back.
 * - `columnVisibility` is persisted per-table to localStorage (keyed by tableId).
 * - `rowSelection` is a record keyed by `getRowId` (typically the DB id), so
 *   selection survives refetches and page navigation when ids are stable.
 * - `selectionMode` distinguishes "selected rows on the current page" from
 *   "all rows matching current filters". Consumers that implement bulk actions
 *   against a backend should read this flag to decide whether to send ids or
 *   filter params.
 */
export function useTableState(
  params: Ref<TableStateParams>,
  opts: UseTableStateOptions,
) {
  const defaultPageSize = opts.defaultPageSize ?? 100

  // ── sorting ────────────────────────────────────────────────────────────
  const sorting = computed<SortingState>(() =>
    params.value.sort_by
      ? [{ id: params.value.sort_by, desc: params.value.sort_direction === 'desc' }]
      : [],
  )

  const onSortingChange: OnChangeFn<SortingState> = (updater: Updater<SortingState>) => {
    const next = typeof updater === 'function' ? updater(sorting.value) : updater
    const first = next[0]
    params.value = {
      ...params.value,
      sort_by: first?.id ?? '',
      sort_direction: first ? (first.desc ? 'desc' : 'asc') : '',
      page: 1,
    }
  }

  // ── pagination (TanStack is 0-indexed; our API is 1-indexed) ───────────
  const pagination = computed<PaginationState>(() => ({
    pageIndex: Math.max(0, (params.value.page ?? 1) - 1),
    pageSize: params.value.per_page ?? defaultPageSize,
  }))

  const onPaginationChange: OnChangeFn<PaginationState> = (updater: Updater<PaginationState>) => {
    const next = typeof updater === 'function' ? updater(pagination.value) : updater
    params.value = {
      ...params.value,
      page: next.pageIndex + 1,
      per_page: next.pageSize,
    }
  }

  // ── column visibility (persisted per table) ────────────────────────────
  const columnVisibility = useLocalStorage<VisibilityState>(
    `chase-rms:table.${opts.tableId}.visibility`,
    {},
  )

  const onColumnVisibilityChange: OnChangeFn<VisibilityState> = (
    updater: Updater<VisibilityState>,
  ) => {
    columnVisibility.value =
      typeof updater === 'function' ? updater(columnVisibility.value) : updater
  }

  // ── column sizing (persisted per table; info is transient drag state) ──
  const columnSizing = useLocalStorage<ColumnSizingState>(
    `chase-rms:table.${opts.tableId}.sizing`,
    {},
  )

  const onColumnSizingChange: OnChangeFn<ColumnSizingState> = (
    updater: Updater<ColumnSizingState>,
  ) => {
    columnSizing.value =
      typeof updater === 'function' ? updater(columnSizing.value) : updater
  }

  const columnSizingInfo = ref<ColumnSizingInfoState>({
    startOffset: null,
    startSize: null,
    deltaOffset: null,
    deltaPercentage: null,
    isResizingColumn: false,
    columnSizingStart: [],
  })

  const onColumnSizingInfoChange: OnChangeFn<ColumnSizingInfoState> = (
    updater: Updater<ColumnSizingInfoState>,
  ) => {
    columnSizingInfo.value =
      typeof updater === 'function' ? updater(columnSizingInfo.value) : updater
  }

  // ── per-column auto-resize flag (persisted; refit-on-data when true) ───
  const columnAutoResize = useLocalStorage<Record<string, boolean>>(
    `chase-rms:table.${opts.tableId}.autoresize`,
    {},
  )

  function setColumnAutoResize(id: string, value: boolean) {
    columnAutoResize.value = { ...columnAutoResize.value, [id]: value }
  }

  // ── row selection + cross-page selection mode ──────────────────────────
  const rowSelection = ref<RowSelectionState>({})
  const selectionMode = ref<'page' | 'all-filtered'>('page')

  const onRowSelectionChange: OnChangeFn<RowSelectionState> = (
    updater: Updater<RowSelectionState>,
  ) => {
    rowSelection.value = typeof updater === 'function' ? updater(rowSelection.value) : updater
    // Any manual change to the selection record drops us back to page mode.
    if (selectionMode.value === 'all-filtered') selectionMode.value = 'page'
  }

  /** Ids of selected rows. Returns `null` when selection spans all filtered rows. */
  const selectedIds = computed<string[] | null>(() => {
    if (selectionMode.value === 'all-filtered') return null
    return Object.keys(rowSelection.value).filter((k) => rowSelection.value[k])
  })

  function clearSelection() {
    rowSelection.value = {}
    selectionMode.value = 'page'
  }

  function selectAllFiltered() {
    selectionMode.value = 'all-filtered'
  }

  return {
    sorting,
    onSortingChange,
    pagination,
    onPaginationChange,
    columnVisibility,
    onColumnVisibilityChange,
    columnSizing,
    onColumnSizingChange,
    columnSizingInfo,
    onColumnSizingInfoChange,
    columnAutoResize,
    setColumnAutoResize,
    rowSelection,
    onRowSelectionChange,
    selectionMode,
    selectedIds,
    clearSelection,
    selectAllFiltered,
  }
}
