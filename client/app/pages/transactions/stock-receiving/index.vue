<template>
  <div class="px-6 h-screen flex flex-col ">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink to="/transactions" class="text-sm text-black/40 hover:text-black/60 font-medium">
          Transactions
        </NuxtLink>
        <span class="text-black/20 text-sm  pointer-events-none" aria-hidden="true">
          /
        </span>
        <h1 class="font-semibold">Stock Receiving</h1>
      </div>
      <UIButton @click="navigateTo('/transactions/stock-receiving/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="stock-receivings"
      total-label="receivings"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(rr) => statusRowClass(rr.doc_status_name)"
      :on-row-click="(rr) => navigateTo(`/transactions/stock-receiving/${rr.id}`)"
      :get-row-url="(rr) => `/transactions/stock-receiving/${rr.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#, supplier, PO#..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
        <UIMultiSelect
          v-model="filters.supplier_id"
          v-model:search-term="supplierFilterSearch"
          label="Supplier"
          :options="supplierFilterOptions"
          async
          :is-searching="supplierFilterSearching" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-rr_date="{ row }">
        {{ formatDate(row.rr_date) }}
      </template>
      <template #cell-supplier="{ row }">
        {{ row.supplier?.name || "—" }}
      </template>
      <template #cell-po_number="{ row }">
        <div class="font-mono text-black/60">{{ row.po_number || "—" }}</div>
      </template>
      <template #cell-rr_amount="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.rr_amount) }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>

      <template #empty>No stock receivings found.</template>
    </UIServerDataTable>
  </div>
</template>

<script setup lang="ts">
import { PhPlus } from "@phosphor-icons/vue";
import type { ColumnDef } from "@tanstack/vue-table";

const params = useUrlSyncedParams({
  page: 1,
  per_page: 100,
  search: "",
  doc_status_id: "",
  supplier_id: "",
  date_from: "",
  date_to: "",
  sort_by: "id",
  sort_direction: "desc",
});

function parseIdList(v: unknown): (string | number)[] {
  if (typeof v !== "string" || v === "") return [];
  return v.split(",").filter(Boolean);
}

const filters = ref({
  doc_status_id: parseIdList(params.value.doc_status_id),
  supplier_id: parseIdList(params.value.supplier_id),
});

const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) =>
    ["OPEN", "PRINTED", "POSTED", "CANCELLED"].includes(o.label),
  ),
);

const supplierFilterSearch = ref("");
const { options: supplierFilterOptions, isSearching: supplierFilterSearching } = useServerSearch(
  "suppliers",
  supplierFilterSearch,
  {
    labelFn: (s: any) => `${s.code} – ${s.name}`,
    valueFn: (s: any) => s.id,
  },
);

const dateRange = useDateRangeParam(params);

const searchInput = ref((params.value.search as string) ?? "");
const debouncedSearch = refDebounced(searchInput, 300);
watch(debouncedSearch, (val) => {
  params.value.search = val;
  params.value.page = 1;
});

watch(
  filters,
  (val) => {
    params.value.doc_status_id = val.doc_status_id.join(",");
    params.value.supplier_id = val.supplier_id.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("stock-receivings", params);

const { formatCurrency, formatDate } = useFormatters();

function statusRowClass(status: string | null | undefined) {
  switch (status) {
    case "OPEN":
      return "bg-amber-50/50";
    case "POSTED":
      return "bg-blue-50/50";
    case "CANCELLED":
      return "bg-zinc-50/50 opacity-60";
    default:
      return "bg-white";
  }
}

const columns: ColumnDef<Record<string, any>, any>[] = [
  {
    accessorKey: "id",
    header: "Doc No.",
    meta: { tdClass: "w-[14ch] overflow-hidden", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "rr_date",
    header: "Date",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    id: "supplier",
    accessorFn: (row) => row.supplier?.name ?? "",
    header: "Supplier",
    meta: { tdClass: "w-[30ch]", thClass: "w-[30ch]" },
  },
  {
    accessorKey: "po_number",
    header: "P.O. No.",
    meta: { tdClass: "w-[16ch]", thClass: "w-[16ch]" },
  },
  {
    accessorKey: "rr_amount",
    header: "Amount",
    meta: {
      tdClass: "w-[16ch] text-right",
      thClass: "w-[16ch] text-right!",
    },
  },
  {
    accessorKey: "doc_status_name",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
];
</script>
