<template>
  <div class="flex flex-col min-h-0">
    <div class="mb-4 flex items-center justify-between gap-4 shrink-0">
      <UIInput
        sr-only
        label="Search"
        v-model="search"
        type="text"
        placeholder="Search..."
        class="bg-white" />
      <UIButton v-if="!readonly" @click="$emit('add')">
        <template #prepend>
          <PhPlus weight="bold" />
        </template>
        Create new
      </UIButton>
    </div>

    <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
      <table class="w-full text-sm">
        <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
          <tr
            v-for="headerGroup in table.getHeaderGroups()"
            :key="headerGroup.id">
            <th
              v-for="header in headerGroup.headers"
              :key="header.id"
              class="px-4 py-3 text-left font-medium text-black/60">
              <div class="flex items-center gap-2">
                <button
                  v-if="!header.isPlaceholder && header.column.getCanSort()"
                  type="button"
                  class="inline-flex items-center gap-1 cursor-pointer  group"
                  @click="header.column.toggleSorting()">
                  <FlexRender
                    :render="header.column.columnDef.header"
                    :props="header.getContext()" />
                  <span
                    class="text-black/20 transition-colors"
                    :class="header.column.getIsSorted() ? 'text-black/60' : 'group-hover:text-black/30'">
                    <PhSortDescending v-if="header.column.getIsSorted() === 'asc'" class="size-3.5" weight="bold" />
                    <PhSortAscending v-else-if="header.column.getIsSorted() === 'desc'" class="size-3.5" weight="bold" />
                    <PhCaretUpDown v-else class="size-3.5" />
                  </span>
                </button>
                <FlexRender
                  v-else-if="!header.isPlaceholder"
                  :render="header.column.columnDef.header"
                  :props="header.getContext()" />
                <UIMultiSelect
                  v-if="header.column.columnDef.meta?.filterable"
                  :label="String(header.column.columnDef.header)"
                  :options="getFilterOptions(header.column)"
                  :model-value="(header.column.getFilterValue() as (string | number)[] | undefined) ?? []"
                  @update:model-value="header.column.setFilterValue($event.length ? $event : undefined)" />
              </div>
            </th>
            <th v-if="!readonly" class="w-24 px-4 py-3 text-right font-medium text-black/60">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="row in table.getRowModel().rows"
            :key="row.id"
            class="bg-white border-b border-black/5 last:border-0 hover:bg-zinc-50/80">
            <td v-for="cell in row.getVisibleCells()" :key="cell.id" class="px-4 py-3">
              <template v-if="cell.column.columnDef.meta?.type === 'boolean'">
                <span class="inline-flex items-center gap-1.5 text-xs">
                  <span class="size-1.5 rounded-full" :class="cell.getValue() ? 'bg-emerald-500' : 'bg-black/20'" />
                  {{ cell.getValue() ? "Yes" : "No" }}
                </span>
              </template>
              <template v-else>
                <FlexRender :render="cell.column.columnDef.cell" :props="cell.getContext()" />
              </template>
            </td>
            <td v-if="!readonly" class="px-4 py-3 text-right">
              <button
                class="mr-2 cursor-pointer text-black/40 hover:text-black"
                title="Edit"
                @click="$emit('edit', row.original)">
                <PhPencilSimple class="size-4" />
              </button>
              <button
                class="cursor-pointer text-black/40 hover:text-red-600"
                title="Delete"
                @click="$emit('delete', row.original)">
                <PhTrash class="size-4" />
              </button>
            </td>
          </tr>
          <tr v-if="table.getRowModel().rows.length === 0">
            <td :colspan="columns.length + (readonly ? 0 : 1)" class="px-4 py-8 text-center text-black/40">
              {{ rows.length === 0 ? "No records found." : "No results match your search." }}
            </td>
          </tr>
        </tbody>
      </table>
    </UIScrollArea>

    <div class="mt-2 flex items-center justify-between shrink-0">
      <p v-if="rows.length > 0" class="text-xs text-black/40">
        {{ table.getRowModel().rows.length }} of {{ rows.length }} records
      </p>
      <button
        v-if="hasActiveFilters"
        type="button"
        class="text-xs text-black/50 hover:text-black cursor-pointer"
        @click="clearAllFilters">
        Clear all filters
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { PhPencilSimple, PhPlus, PhTrash } from "@phosphor-icons/vue";
import type { MultiSelectOption } from "~/components/UI/MultiSelect.vue";
import { PhCaretUpDown, PhSortAscending, PhSortDescending } from "@phosphor-icons/vue";
import {
  FlexRender,
  useVueTable,
  getCoreRowModel,
  getFilteredRowModel,
  getSortedRowModel,
  type Column,
  type ColumnDef,
  type ColumnFiltersState,
  type SortingState,
  type RowData,
} from "@tanstack/vue-table";

declare module "@tanstack/vue-table" {
  interface ColumnMeta<TData extends RowData, TValue> {
    type?: "boolean";
    /** Enable multi-select filter on this column. Provide static options or 'auto' to derive from data. */
    filterable?: boolean;
    /** Static options for the filter. If omitted, options are auto-derived from row data. */
    filterOptions?: MultiSelectOption[];
  }
}

const props = defineProps<{
  columns: ColumnDef<Record<string, any>, any>[];
  rows: Record<string, any>[];
  /** Hide create/edit/delete affordances — list is view-only. */
  readonly?: boolean;
}>();

defineEmits<{
  add: [];
  edit: [row: Record<string, any>];
  delete: [row: Record<string, any>];
}>();

const search = ref("");
const columnFilters = ref<ColumnFiltersState>([]);
const sorting = ref<SortingState>([]);

// Multi-value "includes any" filter function
function multiValueFilter(row: any, columnId: string, filterValue: (string | number)[]) {
  if (!filterValue || filterValue.length === 0) return true;
  const cellValue = row.getValue(columnId);
  // Coerce to string for comparison since select values may differ in type
  return filterValue.some((v) => String(v) === String(cellValue));
}

const table = useVueTable({
  get data() {
    return props.rows;
  },
  get columns() {
    // Attach the multi-value filter function to filterable columns
    return props.columns.map((col) => {
      if (col.meta?.filterable) {
        return { ...col, filterFn: multiValueFilter };
      }
      return col;
    });
  },
  getCoreRowModel: getCoreRowModel(),
  getFilteredRowModel: getFilteredRowModel(),
  getSortedRowModel: getSortedRowModel(),
  state: {
    get globalFilter() {
      return search.value;
    },
    get columnFilters() {
      return columnFilters.value;
    },
    get sorting() {
      return sorting.value;
    },
  },
  onGlobalFilterChange: (val) => {
    search.value = val as string;
  },
  onColumnFiltersChange: (updater) => {
    columnFilters.value =
      typeof updater === "function" ? updater(columnFilters.value) : updater;
  },
  onSortingChange: (updater) => {
    sorting.value =
      typeof updater === "function" ? updater(sorting.value) : updater;
  },
});

/** Auto-derive filter options from row data for a column, or use static options from meta */
function getFilterOptions(column: Column<Record<string, any>, unknown>): MultiSelectOption[] {
  // Use static options if provided
  if (column.columnDef.meta?.filterOptions) {
    return column.columnDef.meta.filterOptions;
  }

  // Auto-derive unique values from data
  const key = column.id;
  const unique = new Map<string, string>();
  for (const row of props.rows) {
    const val = row[key];
    if (val !== null && val !== undefined && val !== "") {
      const strVal = String(val);
      if (!unique.has(strVal)) {
        unique.set(strVal, strVal);
      }
    }
  }
  return Array.from(unique.entries())
    .map(([value, label]) => ({ value, label }))
    .sort((a, b) => a.label.localeCompare(b.label));
}

const hasActiveFilters = computed(() => columnFilters.value.length > 0);

function clearAllFilters() {
  columnFilters.value = [];
}
</script>
