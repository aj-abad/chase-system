<template>
  <div class="flex flex-col min-h-0 flex-1 pb-2">
    <!-- Toolbar row (filters + actions + column visibility) -->
    <div class="mb-2 flex flex-wrap items-end justify-between gap-3 shrink-0">
      <div class="flex flex-wrap items-end gap-3 flex-1 min-w-0">
        <slot name="toolbar" />
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <slot name="toolbar-actions" />

      </div>
    </div>

    <UIServerDataTableSelectionBar
      v-if="!readonly"
      :selection-mode="selectionMode"
      :selection-count="selectionCount"
      :selected-ids="selectedIds || []"
      :total="pagination?.total ?? 0"
      :rows-length="rows.length"
      :total-label="totalLabel"
      :all-page-selected-with-more="allPageSelectedWithMore"
      @clear="clearSelection"
      @select-all-filtered="selectAllFiltered">
      <template #selection-actions="slotProps">
        <slot name="selection-actions" v-bind="slotProps">
          <TransactionBatchActions :endpoint="tableId" :selected-ids="selectedIds || []" />
        </slot>
      </template>
    </UIServerDataTableSelectionBar>

    <!-- Scrollable table area + sticky pagination footer -->
    <div
      class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1 flex flex-col fill-scroll-content">
      <UIScrollArea class="min-h-0 flex-1 bg-white">
        <div ref="tableEl" role="table" class="flex flex-col text-xs min-w-max bg-white">
          <div role="rowgroup" class="thead">
            <div role="row" class="grid " :style="gridStyle">
              <div
                v-for="(header, idx) in headerRow"
                :key="header.id"
                role="columnheader"
                class="th-base relative border-r border-black/10 min-w-0 overflow-hidden"
                :class="headerClass(header.column)"
                :data-col-id="header.column.id">
                <!-- select-all header checkbox -->
                <template v-if="header.column.id === '__select'">
                  <UICheckbox
                    label=""
                    :model-value="allPageRowsSelected"
                    :indeterminate="somePageRowsSelected && !allPageRowsSelected"
                    @update:model-value="togglePageSelection($event)" />
                </template>
                <!-- sortable header -->
                <UISortHeader
                  v-else-if="canSortColumn(header.column)"
                  :column="header.column.id"
                  :sort-by="(params.sort_by as string | undefined) ?? ''"
                  :sort-direction="(params.sort_direction as string | undefined) ?? ''"
                  :align="headerAlign(header.column)"
                  @sort="onSort">
                  {{ columnLabel(header.column) }}
                </UISortHeader>
                <!-- plain header -->
                <span v-else class="block truncate">
                  {{ columnLabel(header.column) }}
                </span>
                <!-- resize handle -->
                <div
                  v-if="header.column.getCanResize() && idx < headerRow.length - 1"
                  class="absolute top-0 right-0 h-full w-2 cursor-col-resize  touch-none z-10 hover:bg-black/30"
                  :class="{ 'bg-black/40': header.column.getIsResizing() }"
                  @mousedown.stop="onResizeMouseDown(header, $event)"
                  @touchstart.stop="onResizeMouseDown(header, $event)"
                  @dblclick.stop="onResizeDoubleClick(header.column.id)"
                  @click.stop />
              </div>
              <div aria-hidden="true" />
            </div>
            <UILinearProgress :active="isFetching && !isLoading" />
          </div>

          <div role="rowgroup" class="flex flex-col bg-white">
            <!-- Loading skeleton -->
            <template v-if="isLoading">
              <div
                v-for="i in skeletonRowCount"
                :key="`sk-${i}`"
                role="row"
                class="grid border-b border-black/5 last:border-0"
                :style="gridStyle">
                <div v-for="j in visibleColCount" :key="j" role="cell" class="td-base overflow-hidden">
                  <div class="h-3 w-full max-w-[12ch] rounded bg-black/8 animate-pulse" />
                </div>
                <div aria-hidden="true" />
              </div>
            </template>

            <!-- Data rows -->
            <template v-else-if="rows.length > 0">
              <div
                v-for="row in table.getRowModel().rows"
                :key="row.id"
                role="row"
                class="tr grid "
                :class="rowClassResolved(row.original)"
                :style="gridStyle"
                @mousedown="handleRowMouseDown(row, $event)"
                @mouseenter="handleRowMouseEnter(row)"
                @auxclick.middle.prevent="openInNewTab(row.original)">
                <!-- A group header (reports with sections): one cell across every column. -->
                <div
                  v-if="(row.original as any).__section !== undefined"
                  role="cell"
                  class="td-base min-w-0 truncate font-semibold col-span-full"
                  :style="{ paddingLeft: `${0.75 + ((row.original as any).__level ?? 0) * 1.25}rem` }">
                  {{ (row.original as any).__section }}
                </div>
                <template v-else>
                <div
                  v-for="cell in row.getVisibleCells()"
                  :key="cell.id"
                  role="cell"
                  class="td-base min-w-0 truncate"
                  :class="cellClass(cell.column)"
                  :data-col-id="cell.column.id"
                  @mousedown="
                    cell.column.id === '__select' ? $event.stopPropagation() : undefined
                  ">
                  <template v-if="cell.column.id === '__select'">
                    <UICheckbox
                      label=""
                      :model-value="row.getIsSelected()"
                      @update:model-value="row.getToggleSelectedHandler()($event)" />
                  </template>
                  <slot
                    v-else-if="hasCellSlot(cell.column.id)"
                    :name="`cell-${cell.column.id}`"
                    :row="row.original"
                    :value="cell.getValue()" />
                  <FlexRender
                    v-else-if="cell.column.columnDef.cell"
                    :render="cell.column.columnDef.cell"
                    :props="cell.getContext()" />
                  <template v-else>{{ formatFallback(cell.getValue()) }}</template>
                </div>
                </template>
                <div aria-hidden="true" />
              </div>
            </template>

            <!-- Empty state -->
            <div v-else role="row" class="px-4 py-8 text-center text-black/40">
              <slot name="empty">No records found.</slot>
            </div>
          </div>
        </div>
      </UIScrollArea>

      <div
        v-if="showFooter"
        role="rowgroup"
        class="shrink-0 border-t border-black/10 bg-white">
        <div role="row" class="px-3">
          <!-- Pagination skeleton while loading -->
          <div v-if="isLoading" class="flex items-center justify-between py-2">
            <div class="h-3 w-[28ch] rounded bg-black/8 animate-pulse" />
            <div class="h-6 w-[26ch] rounded bg-black/8 animate-pulse" />
          </div>
          <UIPagination
            v-else-if="pagination"
            :current-page="pagination.currentPage"
            :last-page="pagination.lastPage"
            :total="pagination.total"
            :from="pagination.from ?? 0"
            :to="pagination.to ?? 0"
            @update:current-page="onPageChange" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts" generic="T extends Record<string, any>">
import {
  FlexRender,
  getCoreRowModel,
  useVueTable,
  type Column,
  type ColumnDef,
  type Header,
  type Row,
} from "@tanstack/vue-table";
// ColumnMeta augmentation lives in app/types/tanstack-table.d.ts

interface PaginationInfo {
  currentPage: number;
  lastPage: number;
  perPage: number;
  total: number;
  from: number | null;
  to: number | null;
}

const props = withDefaults(
  defineProps<{
    /** Column definitions; widths/alignment can be expressed via `meta.thClass`/`meta.tdClass`. */
    columns: ColumnDef<T, any>[];
    /** Current page of data. */
    rows: T[];
    /** Pagination meta from `useCrud`. */
    pagination?: PaginationInfo | null;
    /** First-load skeleton is shown while true. */
    isLoading?: boolean;
    /** Background refetch progress bar is shown while true. */
    isFetching?: boolean;
    /** Stable id used for persisting column visibility to localStorage. */
    tableId: string;
    /** Override how a row's selection key is derived. Defaults to `String(row.id)`. */
    getRowId?: (row: T) => string;
    /** Extra classes (string or object) applied to each data `<tr>`. */
    rowClass?: (row: T) => string | Record<string, boolean>;
    /** Open handler for a row. Fires on click; the select-cell swallows clicks. */
    onRowClick?: (row: T) => void;
    /** URL builder for a row. Used by mod+click and middle-click to open in a new tab. */
    getRowUrl?: (row: T) => string;
    /** Noun used in the "Select all N {totalLabel}" banner, e.g. "order slips". */
    totalLabel?: string;
    /** Number of skeleton rows while loading. */
    skeletonRowCount?: number;
    /** Disable selection entirely — no select column, no selection bar, no alt-drag. */
    readonly?: boolean;
  }>(),
  {
    pagination: null,
    isLoading: false,
    isFetching: false,
    skeletonRowCount: 25,
    readonly: false,
  },
);

const params = defineModel<Record<string, any>>("params", { required: true });

const tableState = useTableState(params, { tableId: props.tableId });

// Parse a Tailwind width token (e.g. `w-[14ch]`, `w-32`) into px and the
// remaining class string. Grid track owns the column width — fixed width
// utilities on the cell DOM would fight the resize handler.
const WIDTH_TOKEN_RE = /^w-(?:\[(\d+(?:\.\d+)?)(ch|rem|px|em)\]|(\d+(?:\.\d+)?))$/;

function parseWidthClass(cls: string | undefined): {
  size: number | undefined;
  rest: string;
} {
  if (!cls) return { size: undefined, rest: "" };
  const tokens = cls.split(/\s+/).filter(Boolean);
  let size: number | undefined;
  const rest: string[] = [];
  for (const t of tokens) {
    const m = t.match(WIDTH_TOKEN_RE);
    if (!m) {
      rest.push(t);
      continue;
    }
    if (m[1] !== undefined) {
      const num = parseFloat(m[1]);
      const unit = m[2];
      size =
        unit === "px"
          ? num
          : unit === "rem" || unit === "em"
            ? num * 16
            : num * 8; // ch ≈ 8px
    } else if (m[3] !== undefined) {
      size = parseFloat(m[3]) * 4; // Tailwind w-N = N * 0.25rem
    }
  }
  return { size, rest: rest.join(" ") };
}

const headerClassCache = new Map<string, string>();
const cellClassCache = new Map<string, string>();

function strippedClass(cls: string | undefined, cache: Map<string, string>): string {
  const key = cls ?? "";
  const hit = cache.get(key);
  if (hit !== undefined) return hit;
  const { rest } = parseWidthClass(cls);
  cache.set(key, rest);
  return rest;
}

// Inject the __select column at position 0. Lift `w-*` utilities from
// `meta.thClass`/`meta.tdClass` into `column.size` so the grid template
// drives width and resizing actually moves the cell.
const mergedColumns = computed<ColumnDef<T, any>[]>(() => {
  const lifted = props.columns.map((col) => {
    if (col.size !== undefined) return col;
    const thSize = parseWidthClass(col.meta?.thClass).size;
    const tdSize = parseWidthClass(col.meta?.tdClass).size;
    const size = thSize ?? tdSize;
    return size !== undefined ? { ...col, size } : col;
  });
  if (props.readonly) return lifted;
  const selectCol: ColumnDef<T, any> = {
    id: "__select",
    enableSorting: false,
    enableHiding: false,
    enableResizing: false,
    size: 40,
  };
  return [selectCol, ...lifted];
});

const table = useVueTable({
  get data() {
    return props.rows;
  },
  get columns() {
    return mergedColumns.value;
  },
  state: {
    get sorting() {
      return tableState.sorting.value;
    },
    get pagination() {
      return tableState.pagination.value;
    },
    get rowSelection() {
      return tableState.rowSelection.value;
    },
get columnSizing() {
      return tableState.columnSizing.value;
    },
    get columnSizingInfo() {
      return tableState.columnSizingInfo.value;
    },
  },
  onSortingChange: tableState.onSortingChange,
  onPaginationChange: tableState.onPaginationChange,
  onRowSelectionChange: tableState.onRowSelectionChange,
onColumnSizingChange: tableState.onColumnSizingChange,
  onColumnSizingInfoChange: tableState.onColumnSizingInfoChange,
  getRowId: (row) => (props.getRowId ? props.getRowId(row) : String((row as any).id ?? "")),
  manualSorting: true,
  manualFiltering: true,
  manualPagination: true,
  enableColumnResizing: true,
  columnResizeMode: "onChange",
  get rowCount() {
    return props.pagination?.total ?? 0;
  },
  getCoreRowModel: getCoreRowModel(),
});

// ── Derived state ────────────────────────────────────────────────────────
const headerRow = computed(() => table.getHeaderGroups()[0]?.headers ?? []);
const visibleColCount = computed(() => table.getVisibleFlatColumns().length);

// The footer only renders content while loading (skeleton) or when there's
// more than one page — UIPagination is empty on a single page. Without this
// guard the always-present footer's `border-t` stacks on the container's
// bottom border, producing a doubled bottom rule.
const showFooter = computed(
  () => props.isLoading || (!!props.pagination && props.pagination.lastPage > 1),
);

const gridStyle = computed(() => {
  const cols = headerRow.value.map((h) => `${h.getSize()}px`).join(" ");
  return { gridTemplateColumns: `${cols} 1fr` };
});

const isResizingAnyColumn = computed(() =>
  headerRow.value.some((h) => h.column.getIsResizing()),
);

watch(isResizingAnyColumn, (active) => {
  if (typeof document === "undefined") return;
  document.body.style.cursor = active ? "col-resize" : "";
  document.body.style.userSelect = active ? "none" : "";
});

onScopeDispose(() => {
  if (typeof document === "undefined") return;
  document.body.style.cursor = "";
  document.body.style.userSelect = "";
});

const allPageRowsSelected = computed(
  () => props.rows.length > 0 && table.getIsAllPageRowsSelected(),
);
const somePageRowsSelected = computed(() => table.getIsSomePageRowsSelected());

const selectionCount = computed(
  () => Object.values(tableState.rowSelection.value).filter(Boolean).length,
);
const selectionMode = computed(() => tableState.selectionMode.value);
const selectedIds = computed(() => tableState.selectedIds.value);

const allPageSelectedWithMore = computed(
  () =>
    selectionMode.value === "page" &&
    allPageRowsSelected.value &&
    (props.pagination?.total ?? 0) > props.rows.length,
);

const showSelectionBar = computed(
  () => selectionMode.value === "all-filtered" || selectionCount.value > 0,
);

const tableEl = ref<HTMLElement | null>(null);

// ── Handlers ─────────────────────────────────────────────────────────────
function togglePageSelection(checked: boolean) {
  table.toggleAllPageRowsSelected(checked);
}

function onSort(column: string, direction: string) {
  // UISortHeader emits ('', '') to clear; translate cleanly to params.
  params.value = {
    ...params.value,
    sort_by: column,
    sort_direction: direction,
    page: 1,
  };
}

function onPageChange(page: number) {
  params.value = { ...params.value, page };
}

function openInNewTab(row: T) {
  if (!props.getRowUrl) return;
  const href = useRouter().resolve(props.getRowUrl(row)).href;
  window.open(href, "_blank");
}

const altDragActive = ref(false);
const altDragTargetState = ref(false);

function handleRowMouseDown(row: Row<T>, event: MouseEvent) {
  if (event.button !== 0) return;
  if (event.metaKey || event.ctrlKey) {
    openInNewTab(row.original);
    return;
  }
  if (event.altKey && !props.readonly) {
    event.preventDefault();
    const target = !row.getIsSelected();
    altDragTargetState.value = target;
    altDragActive.value = true;
    row.toggleSelected(target);
    return;
  }
  if (props.onRowClick) props.onRowClick(row.original);
}

function handleRowMouseEnter(row: Row<T>) {
  if (!altDragActive.value) return;
  if (row.getIsSelected() === altDragTargetState.value) return;
  row.toggleSelected(altDragTargetState.value);
}

useEventListener(window, "mouseup", () => {
  altDragActive.value = false;
});

function clearSelection() {
  tableState.clearSelection();
}

function selectAllFiltered() {
  tableState.selectAllFiltered();
}

// ── Auto-fit column width ────────────────────────────────────────────────
// Measures the widest natural content width across header + cells for the
// column. Cells use `truncate` and headers may contain `w-full` children
// (e.g. UISortHeader), so `scrollWidth` collapses to the current track
// width once content fits. To get the true intrinsic width, each element
// is cloned into an off-DOM container sized to its content (`inline-block`,
// `width:auto`) — `w-full` descendants then shrink-wrap instead of
// stretching back to the parent track.
function measureIntrinsic(els: NodeListOf<HTMLElement>): number {
  if (typeof document === "undefined") return 0;
  const probe = document.createElement("div");
  probe.style.cssText =
    "position:fixed;left:-99999px;top:0;visibility:hidden;pointer-events:none;";
  document.body.appendChild(probe);
  let widest = 0;
  try {
    for (const el of els) {
      const clone = el.cloneNode(true) as HTMLElement;
      clone.style.display = "inline-block";
      clone.style.width = "auto";
      clone.style.maxWidth = "none";
      clone.style.minWidth = "0";
      clone.style.whiteSpace = "nowrap";
      clone.style.overflow = "visible";
      probe.appendChild(clone);
      const w = clone.getBoundingClientRect().width;
      if (w > widest) widest = w;
      probe.removeChild(clone);
    }
  } finally {
    document.body.removeChild(probe);
  }
  return widest;
}

function fitColumnToContent(colId: string) {
  const root = tableEl.value;
  if (!root) return;
  const els = root.querySelectorAll<HTMLElement>(`[data-col-id="${CSS.escape(colId)}"]`);
  if (!els.length) return;
  const widest = measureIntrinsic(els);
  const col = table.getColumn(colId);
  if (!col) return;
  const min = col.columnDef.minSize ?? 20;
  const max = col.columnDef.maxSize ?? Number.MAX_SAFE_INTEGER;
  const width = Math.min(Math.max(Math.ceil(widest) + 2, min), max);
  if (width === col.getSize()) return;
  table.setColumnSizing((prev) => ({ ...prev, [colId]: width }));
}

function onResizeMouseDown(header: Header<T, unknown>, event: MouseEvent | TouchEvent) {
  tableState.setColumnAutoResize(header.column.id, false);
  header.getResizeHandler()(event);
}

function onResizeDoubleClick(colId: string) {
  fitColumnToContent(colId);
  tableState.setColumnAutoResize(colId, true);
}

watch(
  () => props.rows,
  async () => {
    await nextTick();
    const auto = tableState.columnAutoResize.value;
    for (const id of Object.keys(auto)) {
      if (auto[id]) fitColumnToContent(id);
    }
  },
);

// ── Render helpers ───────────────────────────────────────────────────────
const slots = useSlots();

function hasCellSlot(columnId: string): boolean {
  return !!slots[`cell-${columnId}`];
}

function canSortColumn(column: Column<T, unknown>) {
  return column.getCanSort() && column.id !== "__select";
}

function columnLabel(column: Column<T, unknown>) {
  const meta = column.columnDef.meta;
  if (meta?.label) return meta.label;
  const h = column.columnDef.header;
  if (typeof h === "string") return h;
  return column.id;
}

function headerClass(column: Column<T, unknown>): string {
  return strippedClass(column.columnDef.meta?.thClass, headerClassCache);
}

// A sortable header renders UISortHeader (a `flex` button), so a `text-*`
// alignment utility on the header cell has no effect on it. Lift the intent
// out of `meta.thClass` and feed it to the button's `justify` instead.
function headerAlign(
  column: Column<T, unknown>,
): "left" | "right" | "center" | undefined {
  const cls = column.columnDef.meta?.thClass;
  if (!cls) return undefined;
  for (const token of cls.split(/\s+/)) {
    const base = token.endsWith("!") ? token.slice(0, -1) : token;
    if (base === "text-right") return "right";
    if (base === "text-center") return "center";
    if (base === "text-left") return "left";
  }
  return undefined;
}

function cellClass(column: Column<T, unknown>): string {
  return strippedClass(column.columnDef.meta?.tdClass, cellClassCache);
}

function rowClassResolved(row: T) {
  return props.rowClass ? props.rowClass(row) : "";
}

function formatFallback(v: unknown) {
  if (v == null || v === "") return "—";
  return String(v);
}
</script>
