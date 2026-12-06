<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink to="/cashier" class="text-sm text-black/40 hover:text-black/60 font-medium">
          Cashier
        </NuxtLink>
        <span class="text-black/20 text-sm  pointer-events-none" aria-hidden="true">
          /
        </span>
        <h1 class="font-semibold">Cashier Switchings</h1>
      </div>
      <UIButton @click="navigateTo('/cashier/switchings/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="cashier-switchings"
      total-label="cashier switchings"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(sw) => statusRowClass(sw.doc_status_name)"
      :on-row-click="(sw) => navigateTo(`/cashier/switchings/${sw.id}`)"
      :get-row-url="(sw) => `/cashier/switchings/${sw.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#, customer, cheque, bank..."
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
      <template #cell-customer="{ row }">
        {{ row.customer?.name || "—" }}
      </template>
      <template #cell-withdrawn_check_no="{ row }">
        <span class="font-mono text-black/60">{{ row.withdrawn_check_no || "—" }}</span>
      </template>
      <template #cell-withdrawn_amount="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.withdrawn_amount) }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>

      <template #empty>No cashier switchings found.</template>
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

// Hydrate filter UI state from params (which may have been loaded from the URL).
function parseIdList(v: unknown): (string | number)[] {
  if (typeof v !== "string" || v === "") return [];
  return v.split(",").filter(Boolean);
}

const filters = ref({
  doc_status_id: parseIdList(params.value.doc_status_id),
});

const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) => ["OPEN", "POSTED", "CANCELLED"].includes(o.label)),
);

// Date range filter — bidirectional sync with params.date_from / params.date_to.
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

const { records, pagination, isLoading, isFetching } = useCrud("cashier-switchings", params);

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
    accessorKey: "doc_date",
    header: "Date",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    id: "customer",
    accessorFn: (row) => row.customer?.name ?? "",
    header: "Customer",
    enableSorting: false,
    meta: { tdClass: "w-[30ch]", thClass: "w-[30ch]" },
  },
  {
    accessorKey: "withdrawn_check_no",
    header: "Withdrawn Cheque",
    enableSorting: false,
    meta: { tdClass: "w-[18ch]", thClass: "w-[18ch]" },
  },
  {
    accessorKey: "withdrawn_amount",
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
