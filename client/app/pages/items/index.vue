<template>
  <div class="px-6 h-screen flex flex-col ">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <h1 class="font-semibold">Items</h1>
      <UIButton @click="navigateTo('/items/new')" size="sm">
        <template #prepend><PhPlus weight="bold" /></template>
        <span class="text-xs">Create new</span>
      </UIButton>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="items"
      total-label="items"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :row-class="(item) => (item.inactive ? 'bg-zinc-50/50 opacity-60' : 'bg-white')"
      :on-row-click="(item) => navigateTo(`/items/${item.id}`)"
      :get-row-url="(item) => `/items/${item.id}`">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search code, description..."
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.supplier_id" label="Supplier" :options="supplierOptions" />
        <UIMultiSelect
          v-model="filters.department_id"
          label="Department"
          :options="departmentOptions" />
        <UIMultiSelect
          v-model="filters.inactive"
          label="Status"
          :options="[
            { value: '0', label: 'Active' },
            { value: '1', label: 'Inactive' },
          ]" />
      </template>

      <template #cell-code="{ row }">
        <span class="font-mono">{{ row.code }}</span>
      </template>
      <template #cell-piece_barcode="{ row }">
        <span class="font-mono text-xs text-black/60">{{ row.piece_barcode || "—" }}</span>
      </template>
      <template #cell-supplier="{ row }">
        <div class="text-black/60">{{ row.supplier?.name || "—" }}</div>
      </template>
      <template #cell-department="{ row }">
        <div class="text-black/60">{{ row.department?.name || "—" }}</div>
      </template>
      <template #cell-piece_price_4="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.piece_price_4) }}</div>
      </template>
      <template #cell-stock_selling_area="{ row }">
        <div class="text-right tabular-nums">{{ formatNumber(row.stock_selling_area ?? 0) }}</div>
      </template>
      <template #cell-inactive="{ row }">
        <SharedStatusBadge
          :status="row.inactive ? 'INACTIVE' : 'ACTIVE'"
          :palette="activePalette" />
      </template>

      <template #empty>No items found.</template>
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
  supplier_id: "",
  department_id: "",
  inactive: "0",
  sort_by: "code",
  sort_direction: "asc",
});

function parseIdList(v: unknown): (string | number)[] {
  if (typeof v !== "string" || v === "") return [];
  return v.split(",").filter(Boolean);
}

const filters = ref({
  supplier_id: parseIdList(params.value.supplier_id),
  department_id: parseIdList(params.value.department_id),
  inactive: parseIdList(params.value.inactive),
});

const searchInput = ref((params.value.search as string) ?? "");
const debouncedSearch = refDebounced(searchInput, 300);
watch(debouncedSearch, (val) => {
  params.value.search = val;
  params.value.page = 1;
});

watch(
  filters,
  (val) => {
    params.value.supplier_id = val.supplier_id.join(",");
    params.value.department_id = val.department_id.join(",");
    params.value.inactive = val.inactive.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const { records, pagination, isLoading, isFetching } = useCrud("items", params);

const { records: suppliers } = useLookup("suppliers", undefined, { perPage: 200 });
const supplierOptions = computed(() =>
  suppliers.value.map((s: any) => ({ value: String(s.id), label: s.name || s.code })),
);

const { records: departments } = useLookup("departments");
const departmentOptions = computed(() =>
  departments.value.map((d: any) => ({ value: String(d.id), label: d.name || d.code })),
);

const { formatCurrency, formatNumber } = useFormatters();

const activePalette: Record<string, { dot: string; text: string }> = {
  ACTIVE: { dot: "bg-emerald-500", text: "text-emerald-900" },
  INACTIVE: { dot: "bg-black/20", text: "text-neutral-400" },
};

const columns: ColumnDef<Record<string, any>, any>[] = [
  {
    accessorKey: "code",
    header: "Code",
    meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" },
  },
  {
    accessorKey: "description",
    header: "Description",
  },
  {
    accessorKey: "piece_barcode",
    header: "Barcode",
    meta: { tdClass: "w-[16ch]", thClass: "w-[16ch]" },
  },
  {
    id: "supplier",
    accessorFn: (row) => row.supplier?.name ?? "",
    header: "Supplier",
    meta: { tdClass: "w-[26ch]", thClass: "w-[26ch]" },
  },
  {
    id: "department",
    accessorFn: (row) => row.department?.name ?? "",
    header: "Department",
    meta: { tdClass: "w-[16ch]", thClass: "w-[16ch]" },
  },
  {
    accessorKey: "piece_price_4",
    header: "Price (PC4)",
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
  {
    accessorKey: "stock_selling_area",
    header: "Stock (SA)",
    meta: { tdClass: "w-[12ch] text-right", thClass: "w-[12ch] text-right!" },
  },
  {
    accessorKey: "inactive",
    header: "Status",
    meta: { label: "Status", tdClass: "w-[12ch]", thClass: "w-[12ch] pl-5.5!" },
  },
];
</script>
