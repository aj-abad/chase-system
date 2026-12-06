<template>
  <div class="px-6 h-screen flex flex-col ">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink to="/transactions" class="text-sm text-black/40 hover:text-black/60 font-medium">
          Transactions
        </NuxtLink>
        <span class="text-black/20 text-sm  pointer-events-none" aria-hidden="true">/</span>
        <h1 class="font-semibold">Warehouse Release Reports</h1>
      </div>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="warehouse-manifests"
      total-label="WRRs"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(wrr) => statusRowClass(wrr.doc_status_name)"
      :on-row-click="(wrr) => navigateTo(`/transactions/wrr/${wrr.id}`)"
      :get-row-url="(wrr) => `/transactions/wrr/${wrr.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search WRR#, team leader..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-picklist_no="{ row }">
        <span class="font-mono text-black/60">{{ row.picklist_no }}</span>
      </template>
      <template #cell-created_at="{ row }">
        {{ formatDate(row.created_at) }}
      </template>
      <template #cell-documents="{ row }">
        <div class="text-right tabular-nums">{{ formatNumber(row.documents?.length ?? 0) }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>

      <template #empty>No warehouse release reports found.</template>
    </UIServerDataTable>
  </div>
</template>

<script setup lang="ts">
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
    ["OPEN", "POSTED", "PRINTED", "CANCELLED"].includes(o.label),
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

const { records, pagination, isLoading, isFetching } = useCrud("warehouse-manifests", params);

const { formatDate, formatNumber } = useFormatters();

function statusRowClass(status: string | null | undefined) {
  switch (status) {
    case "OPEN":
      return "bg-amber-50/50";
    case "POSTED":
    case "PRINTED":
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
    header: "WRR #",
    meta: { tdClass: "w-[12ch] overflow-hidden", thClass: "w-[12ch]" },
  },
  {
    accessorKey: "picklist_no",
    header: "Picklist #",
    meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" },
  },
  {
    accessorKey: "team_lead_name",
    header: "Team Leader",
  },
  {
    accessorKey: "created_at",
    header: "Created",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    id: "documents",
    header: "Documents",
    enableSorting: false,
    meta: { tdClass: "w-[12ch] text-right", thClass: "w-[12ch] text-right!" },
  },
  {
    accessorKey: "doc_status_name",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
];
</script>
