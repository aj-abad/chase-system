<template>
  <div class="px-6 h-screen flex flex-col ">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink to="/transactions" class="text-sm text-black/40 hover:text-black/60 font-medium">
          Transactions
        </NuxtLink>
        <span class="text-black/20 text-sm pointer-events-none" aria-hidden="true">/</span>
        <h1 class="font-semibold">Supplier Servicing</h1>
      </div>
      <UIButton @click="navigateTo('/transactions/servicing-orders/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="servicing-orders"
      total-label="servicing orders"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(r) => statusRowClass(r.doc_status_name)"
      :on-row-click="(r) => navigateTo(`/transactions/servicing-orders/${r.id}`)"
      :get-row-url="(r) => `/transactions/servicing-orders/${r.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-56"
          placeholder="Search doc#, customer, company..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.source" label="Source" :options="sourceOptions" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="statusOptions" />
        <UIMultiSelect v-model="filters.pay_status_id" label="Pay" :options="payStatusOptions" />
        <UIMultiSelect
          v-model="filters.supplier_id"
          v-model:search-term="supplierSearch"
          label="Supplier"
          :options="supplierOptions"
          async
          :is-searching="supplierSearching" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-dm_date="{ row }">{{ formatDate(row.dm_date) }}</template>
      <template #cell-source="{ row }">
        <span
          class="rounded-full px-2 py-0.5 text-[10px] font-medium uppercase"
          :class="row.source === 'scan' ? 'bg-purple-100 text-purple-700' : 'bg-zinc-100 text-zinc-600'">
          {{ row.source }}
        </span>
      </template>
      <template #cell-supplier="{ row }">
        {{ row.supplier?.name || row.supplier_hint || "—" }}
      </template>
      <template #cell-customer="{ row }">
        {{ row.customer?.name || "—" }}
      </template>
      <template #cell-dm_amount="{ row }">
        <div class="text-right tabular-nums">{{ row.dm_amount ? formatCurrency(row.dm_amount) : "—" }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>
      <template #cell-pay_status_name="{ row }">
        <SharedPayStatusBadge v-if="row.pay_status_name" :pay-status="row.pay_status_name" />
        <span v-else class="text-black/30">—</span>
      </template>

      <template #empty>No servicing orders found.</template>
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
  source: "",
  doc_status_id: "",
  pay_status_id: "",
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
  source: parseIdList(params.value.source),
  doc_status_id: parseIdList(params.value.doc_status_id),
  pay_status_id: parseIdList(params.value.pay_status_id),
  supplier_id: parseIdList(params.value.supplier_id),
});

const sourceOptions = [
  { value: "formal", label: "Formal" },
  { value: "scan", label: "Scan" },
];

const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const statusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) =>
    ["SCAN_STAGED", "LOADING", "RELEASED", "POSTED", "CANCELLED"].includes(o.label),
  ),
);

const { records: payStatuses } = useLookup("pay-statuses");
const payStatusOptions = computed(() =>
  payStatuses.value
    .filter((p: any) => ["UNCLAIMED", "CLAIMED"].includes(p.name))
    .map((p: any) => ({ value: p.id, label: p.name })),
);

const supplierSearch = ref("");
const { options: supplierOptions, isSearching: supplierSearching } = useServerSearch(
  "suppliers",
  supplierSearch,
  { labelFn: (s: any) => `${s.code} — ${s.name}`, valueFn: (s: any) => s.id },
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
    params.value.source = val.source.join(",");
    params.value.doc_status_id = val.doc_status_id.join(",");
    params.value.pay_status_id = val.pay_status_id.join(",");
    params.value.supplier_id = val.supplier_id.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("servicing-orders", params);
const { formatCurrency, formatDate } = useFormatters();

function statusRowClass(status: string | null | undefined) {
  switch (status) {
    case "SCAN_STAGED":
      return "bg-purple-50/50";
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
  { accessorKey: "id", header: "Doc No.", meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" } },
  { accessorKey: "dm_date", header: "Date", meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" } },
  { accessorKey: "source", header: "Source", enableSorting: false, meta: { tdClass: "w-[8ch]", thClass: "w-[8ch]" } },
  { id: "supplier", accessorFn: (r) => r.supplier?.name ?? r.supplier_hint ?? "", header: "Supplier", meta: { tdClass: "w-[24ch]", thClass: "w-[24ch]" } },
  { id: "customer", accessorFn: (r) => r.customer?.name ?? "", header: "Customer", meta: { tdClass: "w-[22ch] text-black/60", thClass: "w-[22ch]" } },
  { accessorKey: "dm_amount", header: "DM Amount", meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" } },
  { accessorKey: "doc_status_name", header: "Status", enableSorting: false, meta: { thClass: "pl-5.5!" } },
  { accessorKey: "pay_status_name", header: "Pay", enableSorting: false },
];
</script>
