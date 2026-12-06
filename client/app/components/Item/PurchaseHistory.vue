<template>
  <div class="px-2 pb-4 flex flex-col">
    <UIServerDataTable
      v-model:params="params"
      table-id="item-purchase-history"
      total-label="receipts"
      :columns="columns"
      :rows="rows"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :on-row-click="(row) => navigateTo(`/transactions/stock-receivings/${row.stock_receiving_id}`)"
      :get-row-url="(row) => `/transactions/stock-receivings/${row.stock_receiving_id}`"
      readonly>
      <template #cell-doc_no="{ row }">
        <span class="font-mono">{{ row.id ?? row.stock_receiving_id }}</span>
      </template>
      <template #cell-rr_date="{ row }">{{ formatDate(row.rr_date) }}</template>
      <template #cell-supplier_name="{ row }">
        {{ row.supplier_name || "—" }}
      </template>
      <template #cell-qty="{ row }">
        <div class="text-right tabular-nums">{{ formatNumber(row.qty) }} {{ row.uom }}</div>
      </template>
      <template #cell-rr_unit_cost="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.rr_unit_cost) }}</div>
      </template>
      <template #cell-rr_gross_cost="{ row }">
        <div class="text-right tabular-nums font-medium">{{ formatCurrency(row.rr_gross_cost) }}</div>
      </template>
      <template #empty>No purchase receipts for this item.</template>
    </UIServerDataTable>
  </div>
</template>

<script setup lang="ts">
import { keepPreviousData, useQuery } from "@tanstack/vue-query";
import type { ColumnDef } from "@tanstack/vue-table";

const props = defineProps<{ itemId: string | number }>();

const { $api } = useNuxtApp();
const { formatDate, formatCurrency, formatNumber } = useFormatters();

const params = ref<Record<string, any>>({ page: 1, per_page: 50 });

const queryKey = computed(() => [
  "items",
  String(props.itemId),
  "purchase-history",
  JSON.stringify(params.value),
]);

const { data, isLoading, isFetching } = useQuery<Record<string, any>>({
  queryKey,
  queryFn: () =>
    $api(`/items/${props.itemId}/purchase-history?page=${params.value.page}&per_page=${params.value.per_page}`),
  placeholderData: keepPreviousData,
});

const rows = computed(() => data.value?.data ?? []);
const pagination = computed(() =>
  data.value
    ? {
        currentPage: data.value.current_page,
        lastPage: data.value.last_page,
        perPage: data.value.per_page,
        total: data.value.total,
        from: data.value.from,
        to: data.value.to,
      }
    : null,
);

const columns: ColumnDef<Record<string, any>, any>[] = [
  { id: "doc_no", accessorFn: (r) => r.id ?? r.stock_receiving_id, header: "RR No.", enableSorting: false, meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" } },
  { accessorKey: "rr_date", header: "Date", enableSorting: false, meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" } },
  { accessorKey: "supplier_name", header: "Supplier", enableSorting: false },
  { accessorKey: "qty", header: "Qty", enableSorting: false, meta: { tdClass: "w-[12ch] text-right", thClass: "w-[12ch] text-right!" } },
  { accessorKey: "rr_unit_cost", header: "Unit Cost", enableSorting: false, meta: { tdClass: "w-[12ch] text-right", thClass: "w-[12ch] text-right!" } },
  { accessorKey: "rr_gross_cost", header: "Gross", enableSorting: false, meta: { tdClass: "w-[13ch] text-right", thClass: "w-[13ch] text-right!" } },
];
</script>
