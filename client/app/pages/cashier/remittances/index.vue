<template>
  <div class="px-6 h-screen flex flex-col ">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div>
        <NuxtLink to="/cashier" class="text-xs text-black/40 hover:text-black/60">Cashier</NuxtLink>
        <h1 class="text-lg font-semibold">Remittance Slips</h1>
      </div>
      <UIButton @click="navigateTo('/cashier/remittances/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="remittances"
      total-label="remittance slips"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(rs) => statusRowClass(rs.doc_status_name)"
      :on-row-click="(rs) => navigateTo(`/cashier/remittances/${rs.id}`)"
      :get-row-url="(rs) => `/cashier/remittances/${rs.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#, salesman..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.rs_type" label="RS Type" :options="rsTypeOptions" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-pr_date="{ row }">
        {{ formatDate(row.pr_date) }}
      </template>
      <template #cell-rs_type="{ row }">
        <span
          class="rounded px-1.5 py-0.5 text-xs"
          :class="
            row.rs_type === 'INVOICE'
              ? 'bg-blue-100 text-blue-700'
              : row.rs_type === 'COLLECTION'
                ? 'bg-emerald-100 text-emerald-700'
                : 'bg-zinc-100 text-zinc-700'
          ">
          {{ row.rs_type }}
        </span>
      </template>
      <template #cell-salesman_id="{ row }">
        {{ row.salesman?.name ?? row.salesman_name }}
      </template>
      <template #cell-cash="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.cash) }}</div>
      </template>
      <template #cell-cheque="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.cheque) }}</div>
      </template>
      <template #cell-pr_amount="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.pr_amount) }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>
      <template #cell-deposit_tag="{ row }">
        <span v-if="row.deposit_tag" class="inline-flex items-center gap-1.5 text-xs">
          <span class="size-1.5 rounded-full bg-emerald-500" />
          Yes
        </span>
        <span v-else class="text-black/30">—</span>
      </template>

      <template #empty>No remittance slips found.</template>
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
  rs_type: "",
  doc_status_id: "",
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
  rs_type: parseList(params.value.rs_type),
  doc_status_id: parseList(params.value.doc_status_id),
});

const rsTypeOptions = [
  { value: "INVOICE", label: "Invoice" },
  { value: "OPEN", label: "Open" },
  { value: "COLLECTION", label: "Collection" },
];
const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) => ["OPEN", "POSTED", "CANCELLED"].includes(o.label)),
);

const searchInput = ref((params.value.search as string) ?? "");
const debouncedSearch = refDebounced(searchInput, 300);
watch(debouncedSearch, (val) => {
  params.value.search = val;
  params.value.page = 1;
});

watch(
  filters,
  (val) => {
    params.value.rs_type = val.rs_type.join(",");
    params.value.doc_status_id = val.doc_status_id.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const dateRange = useDateRangeParam(params);

const { records, pagination, isLoading, isFetching } = useCrud("remittances", params);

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
  { accessorKey: "id", header: "Doc #", meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" } },
  { accessorKey: "pr_date", header: "Date", meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" } },
  {
    accessorKey: "rs_type",
    header: "Type",
    meta: { tdClass: "w-[12ch] text-center", thClass: "w-[12ch] text-center" },
  },
  {
    id: "salesman_id",
    accessorFn: (row) => row.salesman?.name ?? row.salesman_name ?? "",
    header: "Salesman",
    meta: { tdClass: "w-[20ch] text-black/60", thClass: "w-[20ch]" },
  },
  {
    accessorKey: "cash",
    header: "Cash",
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
  {
    accessorKey: "cheque",
    header: "Cheque",
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
  {
    accessorKey: "pr_amount",
    header: "PR Amount",
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
  {
    accessorKey: "doc_status_name",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
  {
    accessorKey: "deposit_tag",
    header: "Deposited",
    enableSorting: false,
    meta: { tdClass: "w-[12ch] text-center", thClass: "w-[12ch] text-center" },
  },
];
</script>
