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
        <h1 class="font-semibold">Picklists</h1>
      </div>
      <UIButton @click="navigateTo('/transactions/picklists/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="picklists"
      total-label="picklists"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(pl) => statusRowClass(pl.doc_status_name)"
      :on-row-click="(pl) => navigateTo(`/transactions/picklists/${pl.id}`)"
      :get-row-url="(pl) => `/transactions/picklists/${pl.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search picklist#, picker, vehicle..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.doc_status_id" label="Status" :options="docStatusOptions" />
        <UIMultiSelect
          v-model="filters.picklist_type"
          label="Type"
          :options="picklistTypeOptions" />
        <UIMultiSelect v-model="filters.invoicing" label="Invoicing" :options="invoicingOptions" />
        <UIMultiSelect v-model="filters.route_label" label="Route" :options="routeOptions" />
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </template>

      <template #cell-id="{ row }">
        <span class="font-mono">{{ row.id }}</span>
      </template>
      <template #cell-picklist_date="{ row }">
        {{ formatDate(row.picklist_date) }}
      </template>
      <template #cell-picklist_type="{ row }">
        <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-xs">{{
          picklistTypeLabel(row.picklist_type)
        }}</span>
      </template>
      <template #cell-invoicing="{ row }">
        <span class="text-black/60">{{ invoicingLabel(row.invoicing) }}</span>
      </template>
      <template #cell-route_label="{ row }">
        {{ row.route_label || "—" }}
      </template>
      <template #cell-salesman_name="{ row }">
        <span class="text-black/60">{{ salesmanLabel(row) }}</span>
      </template>
      <template #cell-area_name="{ row }">
        <span class="text-black/60">{{ areaLabel(row) }}</span>
      </template>
      <template #cell-order_slip_id="{ row }">
        <span class="font-mono">{{ orderSlipLabel(row) }}</span>
      </template>
      <template #cell-picker="{ row }">
        <div class="text-black/60">{{ pickerLabel(row) }}</div>
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>
      <template #cell-has_overscan="{ row }">
        <span v-if="row.has_overscan" class="text-xs font-medium text-red-700">Overscan</span>
        <span v-else class="text-black/30">—</span>
      </template>

      <template #empty>No picklists found.</template>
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
  picklist_type: "",
  invoicing: "",
  route_label: "",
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
  picklist_type: parseIdList(params.value.picklist_type),
  invoicing: parseIdList(params.value.invoicing),
  route_label: parseIdList(params.value.route_label),
});

// Picklists now carry the full scan pipeline on doc_status (PRINTED, RELEASED)
// since the delivery-status axis was collapsed — most legacy picklists are
// RELEASED, so the filter has to expose these or they're unreachable.
const { namesAsOptions: allDocStatusOptions } = useDocStatuses();
const docStatusOptions = computed(() =>
  allDocStatusOptions.value.filter((o) =>
    ["OPEN", "POSTED", "PRINTED", "RELEASED", "CANCELLED"].includes(o.label),
  ),
);

const picklistTypeOptions = [
  { label: "Delivery", value: "delivery" },
  { label: "Counter Sale", value: "counter_sale" },
];

const invoicingOptions = [
  { label: "Merged", value: "merged" },
  { label: "Per Order", value: "per_order" },
];

const { records: routeRecords } = useLookup("routes");
const routeOptions = computed(() =>
  (routeRecords.value as any[])
    .map((r) => r.name)
    .filter((n): n is string => !!n)
    .map((n) => ({ label: n, value: n })),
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
    params.value.picklist_type = val.picklist_type.join(",");
    params.value.invoicing = val.invoicing.join(",");
    params.value.route_label = val.route_label.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("picklists", params);

const { formatDate } = useFormatters();

function pickerLabel(row: any): string {
  return row.picker || "—";
}

function invoicingLabel(v: string | null | undefined): string {
  if (v === "merged") return "Merged";
  if (v === "per_order") return "Per Order";
  return "—";
}

function picklistTypeLabel(v: string | null | undefined): string {
  if (v === "delivery") return "Delivery";
  if (v === "counter_sale") return "Counter Sale";
  return "—";
}

function statusRowClass(status: string | null | undefined) {
  switch (status) {
    case "OPEN":
      return "bg-amber-50/50";
    case "POSTED":
      return "bg-blue-50/50";
    case "PRINTED":
      return "bg-green-50/50";
    case "RELEASED":
      return "bg-teal-50/50";
    case "CANCELLED":
      return "bg-zinc-50/50 opacity-60";
    default:
      return "bg-white";
  }
}

// The SME asked to sort the list by salesman, area and sales-order number.
// None of the three sits on the header: a GROUP picklist spans several order
// slips, the header salesman is rarely set, and area is the customer's. The
// server sorts over an aggregate of the lines (the minimum) under these same
// keys; the cells read the eager-loaded lines and show that same minimum with
// a "+N" when the picklist spans more, so the column reads in sort order.
function firstAndMore(values: (string | number | null | undefined)[]): string {
  const seen = [...new Set(values.filter((v) => v !== null && v !== undefined && v !== ""))].sort((a, b) =>
    typeof a === "number" && typeof b === "number" ? a - b : String(a).localeCompare(String(b)),
  );
  if (seen.length === 0) return "—";
  return seen.length === 1 ? String(seen[0]) : `${seen[0]} +${seen.length - 1}`;
}
function salesmanLabel(row: Record<string, any>): string {
  if (row.salesman?.name) return row.salesman.name;
  return firstAndMore((row.lines ?? []).map((l: any) => l.order_slip?.salesman?.name));
}
function areaLabel(row: Record<string, any>): string {
  return firstAndMore((row.lines ?? []).map((l: any) => l.order_slip?.customer?.area_name));
}
function orderSlipLabel(row: Record<string, any>): string {
  return firstAndMore((row.lines ?? []).map((l: any) => l.order_slip_id));
}

const columns: ColumnDef<Record<string, any>, any>[] = [
  {
    accessorKey: "id",
    header: "Picklist #",
    meta: { tdClass: "w-[14ch] overflow-hidden", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "picklist_date",
    header: "Date",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "picklist_type",
    header: "Type",
    meta: { tdClass: "w-[10ch]", thClass: "w-[10ch]" },
  },
  {
    accessorKey: "invoicing",
    header: "Invoicing",
    enableSorting: false,
    meta: { tdClass: "w-[10ch]", thClass: "w-[10ch]" },
  },
  {
    accessorKey: "route_label",
    header: "Route",
    enableSorting: false,
    meta: { tdClass: "w-[20ch] text-black/60", thClass: "w-[20ch]" },
  },
  {
    id: "order_slip_id",
    accessorFn: (row) => orderSlipLabel(row),
    header: "Order Slip",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    id: "salesman_name",
    accessorFn: (row) => salesmanLabel(row),
    header: "Salesman",
    meta: { tdClass: "w-[20ch] overflow-hidden", thClass: "w-[20ch]" },
  },
  {
    id: "area_name",
    accessorFn: (row) => areaLabel(row),
    header: "Area",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "picker",
    header: "Picker",
    meta: { tdClass: "w-[16ch]", thClass: "w-[16ch]" },
  },
  {
    accessorKey: "doc_status_name",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "pl-5.5!" },
  },
  {
    accessorKey: "has_overscan",
    header: "Overscan",
    enableSorting: false,
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
];
</script>
