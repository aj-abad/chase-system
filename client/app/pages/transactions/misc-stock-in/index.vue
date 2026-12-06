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
        <h1 class="font-semibold">Misc Stock In</h1>
      </div>
      <UIButton @click="navigateTo('/transactions/misc-stock-in/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="misc-stock-ins"
      total-label="misc stock ins"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(msi) => statusRowClass(msi.doc_status_name)"
      :on-row-click="(msi) => navigateTo(`/transactions/misc-stock-in/${msi.id}`)"
      :get-row-url="(msi) => `/transactions/misc-stock-in/${msi.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-doc_date="{ row }">
        {{ formatDate(row.doc_date) }}
      </template>
      <template #cell-location="{ row }">
        {{ row.location || "—" }}
      </template>
      <template #cell-party="{ row }">
        <div v-if="row.supplier" class="truncate">
          <span class="font-mono text-xs text-black/40">{{ row.supplier.code }}</span> {{ row.supplier.name }}
        </div>
        <div v-else-if="row.branch" class="truncate text-black/60">{{ row.branch.name }}</div>
        <span v-else class="text-black/30">—</span>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>

      <template #empty>No misc stock in records found.</template>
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
});

const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) =>
    ["OPEN", "PRINTED", "POSTED", "CANCELLED"].includes(o.label),
  ),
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
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("misc-stock-ins", params);

const { formatDate } = useFormatters();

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
    accessorKey: "doc_date",
    header: "Date",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "location",
    header: "Location",
  },
  {
    id: "party",
    accessorFn: (row) => row.supplier?.name ?? row.branch?.name ?? "",
    header: "From",
    enableSorting: false,
    meta: { tdClass: "w-[28ch] overflow-hidden", thClass: "w-[28ch]" },
  },
  {
    accessorKey: "doc_status_name",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
];
</script>
