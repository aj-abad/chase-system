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
        <h1 class="font-semibold">Van Loadings</h1>
      </div>
      <UIButton @click="navigateTo('/transactions/van-loadings/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="van-loadings"
      total-label="van loadings"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(vl) => statusRowClass(vl.status)"
      :on-row-click="(vl) => navigateTo(`/transactions/van-loadings/${vl.id}`)"
      :get-row-url="(vl) => `/transactions/van-loadings/${vl.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#, salesman..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.status" label="Status" :options="statusOptions" />
        <UIMultiSelect
          v-model="filters.salesman_id"
          v-model:search-term="salesmanFilterSearch"
          label="Salesman"
          :options="salesmanFilterOptions"
          async
          :is-searching="salesmanFilterSearching" />
        <UIDateRangePicker v-model="dateRange" label="Delivery date" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-delivery_date="{ row }">
        {{ formatDate(row.delivery_date) }}
      </template>
      <template #cell-salesman_id="{ row }">
        {{ row.salesman?.name }}
      </template>
      <template #cell-vehicle="{ row }">
        {{ row.vehicle || "—" }}
      </template>
      <template #cell-loaded_value="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.loaded_value) }}</div>
      </template>
      <template #cell-sold_value="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.sold_value) }}</div>
      </template>
      <template #cell-status="{ row }">
        <SharedDocStatusBadge :doc-status="row.status" />
      </template>

      <template #empty>No van loadings found.</template>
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
  status: "",
  salesman_id: "",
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
  status: parseIdList(params.value.status),
  salesman_id: parseIdList(params.value.salesman_id),
});

// Van loadings carry their own string `status` column (not doc_status_id).
const statusOptions = ["OPEN", "LOADING", "RELEASED", "POSTED", "CANCELLED"].map((s) => ({
  value: s,
  label: s.charAt(0) + s.slice(1).toLowerCase(),
}));

const salesmanFilterSearch = ref("");
const { options: salesmanFilterOptions, isSearching: salesmanFilterSearching } = useServerSearch(
  "salesmen",
  salesmanFilterSearch,
  {
    labelFn: (s: any) => s.name || s.code,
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
    params.value.status = val.status.join(",");
    params.value.salesman_id = val.salesman_id.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("van-loadings", params);

const { formatCurrency, formatDate } = useFormatters();

function statusRowClass(status: string | null | undefined) {
  switch (status) {
    case "OPEN":
    case "LOADING":
      return "bg-amber-50/50";
    case "RELEASED":
      return "bg-teal-50/50";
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
    accessorKey: "delivery_date",
    header: "Delivery Date",
    meta: { tdClass: "w-[16ch]", thClass: "w-[16ch]" },
  },
  {
    id: "salesman_id",
    accessorFn: (row) => row.salesman?.name ?? "",
    header: "Salesman",
    meta: { tdClass: "w-[22ch] text-black/60", thClass: "w-[22ch]" },
  },
  {
    accessorKey: "vehicle",
    header: "Vehicle",
    enableSorting: false,
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "loaded_value",
    header: "Loaded Value",
    meta: { tdClass: "w-[16ch] text-right", thClass: "w-[16ch] text-right!" },
  },
  {
    accessorKey: "sold_value",
    header: "Sold Value",
    meta: { tdClass: "w-[16ch] text-right", thClass: "w-[16ch] text-right!" },
  },
  {
    accessorKey: "status",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
];
</script>
