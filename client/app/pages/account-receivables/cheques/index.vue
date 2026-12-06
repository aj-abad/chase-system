<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <h1 class="font-semibold">Cheques</h1>
      </div>
      <UIButton @click="navigateTo('/account-receivables/cheques/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="cheques"
      total-label="cheques"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(c) => statusRowClass(c.doc_status_name)"
      :on-row-click="(c) => navigateTo(`/account-receivables/cheques/${c.id}`)"
      :get-row-url="(c) => `/account-receivables/cheques/${c.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#, cheque#, customer, bank..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
        <UIMultiSelect v-model="filters.status" label="Clearing" :options="clearingOptions" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-received_date="{ row }">
        {{ formatDate(row.received_date) }}
      </template>
      <template #cell-customer="{ row }">
        {{ row.customer?.name || "—" }}
      </template>
      <template #cell-cheque_no="{ row }">
        <span class="font-mono text-black/60">{{ row.cheque_no || "—" }}</span>
      </template>
      <template #cell-bank="{ row }">
        <span class="text-black/60">{{ row.bank || "—" }}</span>
      </template>
      <template #cell-amount="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.amount) }}</div>
      </template>
      <template #cell-status="{ row }">
        <SharedClearingStatusBadge v-if="row.status" :status="row.status" />
        <span v-else class="text-black/30">—</span>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>

      <template #empty>No cheques found.</template>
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
  status: "",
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
  status: parseIdList(params.value.status),
});

const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) => ["OPEN", "POSTED", "CANCELLED"].includes(o.label)),
);

const clearingOptions = [
  { value: "ON_HAND", label: "On Hand" },
  { value: "DEPOSITED", label: "Deposited" },
  { value: "CLEARED", label: "Cleared" },
  { value: "BOUNCED", label: "Bounced" },
];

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
    params.value.status = val.status.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("cheques", params);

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
    meta: { tdClass: "w-[12ch] overflow-hidden", thClass: "w-[12ch]" },
  },
  {
    accessorKey: "received_date",
    header: "Date",
    meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" },
  },
  {
    id: "customer",
    accessorFn: (row) => row.customer?.name ?? "",
    header: "Customer",
    enableSorting: false,
    meta: { tdClass: "w-[28ch]", thClass: "w-[28ch]" },
  },
  {
    accessorKey: "cheque_no",
    header: "Cheque No.",
    enableSorting: false,
    meta: { tdClass: "w-[16ch]", thClass: "w-[16ch]" },
  },
  {
    accessorKey: "bank",
    header: "Bank",
    enableSorting: false,
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "amount",
    header: "Amount",
    meta: { tdClass: "w-[15ch] text-right", thClass: "w-[15ch] text-right!" },
  },
  {
    accessorKey: "status",
    header: "Clearing",
    enableSorting: false,
    meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" },
  },
  {
    accessorKey: "doc_status_name",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
];
</script>
