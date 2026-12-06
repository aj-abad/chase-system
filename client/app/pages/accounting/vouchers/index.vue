<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink to="/transactions" class="text-sm text-black/40 hover:text-black/60 font-medium">
          Transactions
        </NuxtLink>
        <span class="text-black/20 text-sm  pointer-events-none" aria-hidden="true">
          /
        </span>
        <h1 class="font-semibold">Vouchers</h1>
      </div>
      <div class="flex items-center gap-2">
        <UIButton
          variant="secondary"
          size="sm"
          @click="navigateTo('/accounting/vendor-links')">
          <template #prepend><PhLink weight="bold" /></template>
          <span class="text-xs">Vendor Links</span>
        </UIButton>
        <UIButton
          variant="secondary"
          size="sm"
          @click="navigateTo('/accounting/vouchers/open-ap')">
          <template #prepend><PhClockCountdown weight="bold" /></template>
          <span class="text-xs">Open AP</span>
        </UIButton>
        <UIButton @click="navigateTo('/accounting/vouchers/new')" size="sm">
          <template #prepend><PhPlus weight="bold" /></template>
          <span class="text-xs">Create new</span>
        </UIButton>
      </div>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="vouchers"
      total-label="vouchers"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(v) => statusRowClass(v.doc_status_name)"
      :on-row-click="(v) => navigateTo(`/accounting/vouchers/${v.id}`)"
      :get-row-url="(v) => `/accounting/vouchers/${v.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search voucher#, pay to, invoice, particulars..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
        <UIMultiSelect v-model="filters.voucher_type" label="Type" :options="voucherTypeOptions" />
        <UIMultiSelect
          v-model="filters.vendor_id"
          v-model:search-term="vendorFilterSearch"
          label="Vendor"
          :options="vendorFilterOptions"
          async
          :is-searching="vendorFilterSearching" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-legacy_voucher_no="{ row }">
        <span class="font-mono">{{ row.voucher_code || row.legacy_voucher_no || row.id }}</span>
      </template>
      <template #cell-date="{ row }">
        {{ formatDate(row.date) }}
      </template>
      <template #cell-vendor="{ row }">
        {{ row.pay_to || row.vendor?.name || "—" }}
      </template>
      <template #cell-voucher_type="{ row }">
        <span class="text-black/60">{{ row.voucher_type || "—" }}</span>
      </template>
      <template #cell-amount="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.amount) }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>

      <template #empty>No vouchers found.</template>
    </UIServerDataTable>
  </div>
</template>

<script setup lang="ts">
import { PhClockCountdown, PhLink, PhPlus } from "@phosphor-icons/vue";
import type { ColumnDef } from "@tanstack/vue-table";

const params = useUrlSyncedParams({
  page: 1,
  per_page: 100,
  search: "",
  doc_status_id: "",
  vendor_id: "",
  voucher_type: "",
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
  vendor_id: parseIdList(params.value.vendor_id),
  voucher_type: parseIdList(params.value.voucher_type),
});

const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) => ["OPEN", "POSTED", "CANCELLED"].includes(o.label)),
);

const voucherTypeOptions = [
  { value: "EXPENSE", label: "Expense" },
  { value: "SUPPLIER", label: "Supplier" },
];

// Vendor filter (server-side search via async MultiSelect)
const vendorFilterSearch = ref("");
const { options: vendorFilterOptions, isSearching: vendorFilterSearching } = useServerSearch(
  "vendors",
  vendorFilterSearch,
  {
    labelFn: (v: any) => v.name || v.vendor_code,
    valueFn: (v: any) => v.id,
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
    params.value.vendor_id = val.vendor_id.join(",");
    params.value.voucher_type = val.voucher_type.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("vouchers", params);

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
    id: "legacy_voucher_no",
    accessorFn: (row) => row.voucher_code ?? row.legacy_voucher_no ?? row.id,
    header: "Voucher",
    meta: { tdClass: "w-[16ch] overflow-hidden", thClass: "w-[16ch]" },
  },
  {
    accessorKey: "date",
    header: "Date",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    id: "vendor",
    accessorFn: (row) => row.pay_to ?? row.vendor?.name ?? "",
    header: "Pay to",
    meta: { tdClass: "w-[30ch]", thClass: "w-[30ch]" },
  },
  {
    accessorKey: "voucher_type",
    header: "Type",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "amount",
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
