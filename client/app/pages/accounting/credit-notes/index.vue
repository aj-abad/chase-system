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
        <h1 class="font-semibold">Credit Notes</h1>
      </div>
      <UIButton @click="navigateTo('/accounting/credit-notes/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="credit-notes"
      total-label="credit notes"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(cn) => statusRowClass(cn.doc_status_name)"
      :on-row-click="(cn) => navigateTo(`/accounting/credit-notes/${cn.id}`)"
      :get-row-url="(cn) => `/accounting/credit-notes/${cn.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search doc#, customer code, prepared by..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
        <UIMultiSelect v-model="filters.site_code" label="Site" :options="siteOptions" />
        <UIMultiSelect v-model="filters.principal_code" label="Principal" :options="principalOptions" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-legacy_doc_no="{ row }">
        <span class="font-mono">{{ row.legacy_doc_no || row.id }}</span>
      </template>
      <template #cell-credit_date="{ row }">
        {{ formatDate(row.credit_date) }}
      </template>
      <template #cell-customer="{ row }">
        {{ row.customer_code || "—" }}
      </template>
      <template #cell-site_code="{ row }">
        <span class="text-black/60">{{ row.site_code || "—" }}</span>
      </template>
      <template #cell-total_amount="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.total_amount) }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>

      <template #empty>No credit notes found.</template>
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
  site_code: "",
  principal_code: "",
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
  site_code: parseIdList(params.value.site_code),
  principal_code: parseIdList(params.value.principal_code),
});

const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) => ["OPEN", "POSTED", "CANCELLED"].includes(o.label)),
);

// Site + principal are tiny lookups — fetch all and present as fixed options.
const { records: sites } = useLookup("sites");
const siteOptions = computed(() =>
  sites.value.map((s: any) => ({ value: s.site_code, label: s.site_code })),
);
const { records: principals } = useLookup("principals");
const principalOptions = computed(() =>
  principals.value.map((p: any) => ({ value: p.principal_code, label: p.principal_code })),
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
    params.value.site_code = val.site_code.join(",");
    params.value.principal_code = val.principal_code.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("credit-notes", params);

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
    id: "legacy_doc_no",
    accessorFn: (row) => row.legacy_doc_no ?? row.id,
    header: "Doc No.",
    meta: { tdClass: "w-[18ch] overflow-hidden", thClass: "w-[18ch]" },
  },
  {
    accessorKey: "credit_date",
    header: "Date",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    id: "customer",
    accessorFn: (row) => row.customer_code ?? "",
    header: "Customer",
    enableSorting: false,
    meta: { tdClass: "w-[24ch]", thClass: "w-[24ch]" },
  },
  {
    accessorKey: "site_code",
    header: "Site",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "total_amount",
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
