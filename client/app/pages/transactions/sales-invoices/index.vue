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
        <h1 class="font-semibold">Sales Invoices</h1>
      </div>
      <UIButton @click="navigateTo('/transactions/sales-invoices/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="sales-invoices"
      total-label="sales invoices"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(si) => statusRowClass(si.doc_status_name)"
      :on-row-click="(si) => navigateTo(`/transactions/sales-invoices/${si.id}`)"
      :get-row-url="(si) => `/transactions/sales-invoices/${si.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#, SI#, customer, salesman..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Doc Status" :options="docStatusOptions" />
        <UIMultiSelect v-model="filters.pay_status_id" label="Pay Status" :options="payStatusOptions" />
        <UIMultiSelect
          v-model="filters.salesman_id"
          v-model:search-term="salesmanFilterSearch"
          label="Salesman"
          :options="salesmanFilterOptions"
          async
          :is-searching="salesmanFilterSearching" />
        <UIMultiSelect
          v-model="filters.customer_id"
          v-model:search-term="customerFilterSearch"
          label="Customer"
          :options="customerFilterOptions"
          async
          :is-searching="customerFilterSearching" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-si_number="{ row }">
        <span class="font-mono text-black/60">{{ row.si_number || "—" }}</span>
      </template>
      <template #cell-doc_date="{ row }">
        {{ formatDate(row.doc_date) }}
      </template>
      <template #cell-customer="{ row }">
        {{ row.customer?.name || "—" }}
      </template>
      <template #cell-si_amount="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.si_amount) }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>
      <template #cell-pay_status_name="{ row }">
        <SharedPayStatusBadge v-if="row.pay_status_name" :pay-status="row.pay_status_name" />
        <span v-else class="text-black/30">—</span>
      </template>

      <template #empty>No sales invoices found.</template>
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
  pay_status_id: "",
  salesman_id: "",
  customer_id: "",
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
  pay_status_id: parseIdList(params.value.pay_status_id),
  salesman_id: parseIdList(params.value.salesman_id),
  customer_id: parseIdList(params.value.customer_id),
});

const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
// SI workflow is PENDING → POSTED | CANCELLED. Scan-origin (SCANNING) rows are
// excluded server-side (whereNull scan_tag), so only these three ever appear.
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) => ["PENDING", "POSTED", "CANCELLED"].includes(o.label)),
);

const { namesAsOptions: allPayStatusOptions } = usePayStatuses();
const payStatusOptions = computed(() =>
  allPayStatusOptions.value.filter((o) => ["UNPAID", "PAID"].includes(o.label)),
);

// Salesman filter (server-side search via async MultiSelect)
const salesmanFilterSearch = ref("");
const { options: salesmanFilterOptions, isSearching: salesmanFilterSearching } = useServerSearch(
  "salesmen",
  salesmanFilterSearch,
  {
    labelFn: (s: any) => s.name || s.code,
    valueFn: (s: any) => s.id,
  },
);

// Customer filter (server-side search via async MultiSelect)
const customerFilterSearch = ref("");
const { options: customerFilterOptions, isSearching: customerFilterSearching } = useServerSearch(
  "customers",
  customerFilterSearch,
  {
    labelFn: (c: any) => `${c.code} – ${c.name}`,
    valueFn: (c: any) => c.id,
  },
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
    params.value.pay_status_id = val.pay_status_id.join(",");
    params.value.salesman_id = val.salesman_id.join(",");
    params.value.customer_id = val.customer_id.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("sales-invoices", params);

const { formatCurrency, formatDate } = useFormatters();

function statusRowClass(status: string | null | undefined) {
  switch (status) {
    case "PENDING":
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
    accessorKey: "si_number",
    header: "SI No.",
    meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" },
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
    meta: { tdClass: "w-[30ch]", thClass: "w-[30ch]" },
  },
  {
    accessorKey: "si_amount",
    header: "Amount",
    meta: { tdClass: "w-[16ch] text-right", thClass: "w-[16ch] text-right!" },
  },
  {
    accessorKey: "doc_status_name",
    header: "Doc Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
  {
    accessorKey: "pay_status_name",
    header: "Pay Status",
    enableSorting: false,
  },
];
</script>
