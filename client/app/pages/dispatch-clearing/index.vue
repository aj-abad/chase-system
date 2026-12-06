<template>
  <div class="px-6 h-screen flex flex-col ">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <h1 class="text-lg font-semibold">Dispatch Clearing</h1>
      <UIButton @click="navigateTo('/dispatch-clearing/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="dispatch-clearings"
      total-label="dispatch clearings"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(dc) => statusRowClass(dc.status)"
      :on-row-click="(dc) => navigateTo(`/dispatch-clearing/${dc.id}`)"
      :get-row-url="(dc) => `/dispatch-clearing/${dc.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#, team lead..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.status" label="Status" :options="statusOptions" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-doc_date="{ row }">
        {{ formatDate(row.doc_date) }}
      </template>
      <template #cell-wrr_doc="{ row }">
        <span class="font-mono">{{ row.wrr_doc ?? "—" }}</span>
      </template>
      <template #cell-rs_doc="{ row }">
        <span class="font-mono">{{ row.rs_doc ?? "—" }}</span>
      </template>
      <template #cell-team_lead_name="{ row }">
        {{ row.team_lead_name || row.teamLeader?.name || "—" }}
      </template>
      <template #cell-amount_wrr="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.amount_wrr) }}</div>
      </template>
      <template #cell-amount_rs="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.amount_rs) }}</div>
      </template>
      <template #cell-amount_ar="{ row }">
        <div class="text-right tabular-nums text-amber-700">{{ formatCurrency(row.amount_ar) }}</div>
      </template>
      <template #cell-offset_total="{ row }">
        <div class="text-right tabular-nums" :class="Number(row.offset_total) !== 0 ? 'text-red-600' : ''">
          {{ formatCurrency(row.offset_total) }}
        </div>
      </template>
      <template #cell-status="{ row }">
        <SharedDocStatusBadge :doc-status="row.status" />
      </template>

      <template #empty>No dispatch clearings found.</template>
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
  date_from: "",
  date_to: "",
  sort_by: "id",
  sort_direction: "desc",
});

function parseList(v: unknown): (string | number)[] {
  if (typeof v !== "string" || v === "") return [];
  return v.split(",").filter(Boolean);
}

const filters = ref({
  status: parseList(params.value.status),
});

const statusOptions = [
  { value: "OPEN", label: "Open" },
  { value: "POSTED", label: "Posted" },
  { value: "CANCELLED", label: "Cancelled" },
];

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
    params.value.page = 1;
  },
  { deep: true },
);

const dateRange = useDateRangeParam(params);

const { records, pagination, isLoading, isFetching } = useCrud("dispatch-clearings", params);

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
  { accessorKey: "id", header: "Doc No.", meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" } },
  { accessorKey: "doc_date", header: "Date", meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" } },
  { accessorKey: "wrr_doc", header: "WRR", meta: { tdClass: "w-[10ch]", thClass: "w-[10ch]" } },
  { accessorKey: "rs_doc", header: "RS", meta: { tdClass: "w-[10ch]", thClass: "w-[10ch]" } },
  {
    id: "team_lead_name",
    accessorFn: (row) => row.team_lead_name ?? row.teamLeader?.name ?? "",
    header: "Team Lead",
    meta: { tdClass: "w-[22ch]", thClass: "w-[22ch]" },
  },
  {
    accessorKey: "amount_wrr",
    header: "WRR Amt",
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
  {
    accessorKey: "amount_rs",
    header: "RS Amt",
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
  {
    accessorKey: "amount_ar",
    header: "A/R",
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
  {
    accessorKey: "offset_total",
    header: "Offset",
    meta: { tdClass: "w-[13ch] text-right", thClass: "w-[13ch] text-right!" },
  },
  {
    accessorKey: "status",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
];
</script>
