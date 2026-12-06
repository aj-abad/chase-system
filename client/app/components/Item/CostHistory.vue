<template>
  <div class="px-2 pb-4 flex flex-col">
    <UIServerDataTable
      v-model:params="params"
      table-id="item-cost-history"
      total-label="cost changes"
      :columns="columns"
      :rows="rows"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      readonly>
      <template #cell-change_date="{ row }">
        {{ formatDate(row.change_date) }}
      </template>
      <template #cell-supplier_cost="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.supplier_cost) }}</div>
      </template>
      <template #cell-cost_net="{ row }">
        <div class="text-right tabular-nums font-medium">{{ formatCurrency(row.cost_net) }}</div>
      </template>
      <template #cell-sel_price_1="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.sel_price_1) }}</div>
      </template>
      <template #cell-sel_price_2="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.sel_price_2) }}</div>
      </template>
      <template #cell-sel_price_3="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.sel_price_3) }}</div>
      </template>
      <template #cell-sel_price_4="{ row }">
        <div class="text-right tabular-nums">{{ formatCurrency(row.sel_price_4) }}</div>
      </template>
      <template #empty>No cost history for this item.</template>
    </UIServerDataTable>
  </div>
</template>

<script setup lang="ts">
import { keepPreviousData, useQuery } from "@tanstack/vue-query";
import type { ColumnDef } from "@tanstack/vue-table";

const props = defineProps<{ itemId: string | number }>();

const { $api } = useNuxtApp();
const { formatDate, formatCurrency } = useFormatters();

const params = ref<Record<string, any>>({ page: 1, per_page: 50 });

const queryKey = computed(() => [
  "items",
  String(props.itemId),
  "cost-history",
  JSON.stringify(params.value),
]);

const { data, isLoading, isFetching } = useQuery<Record<string, any>>({
  queryKey,
  queryFn: () =>
    $api(`/items/${props.itemId}/cost-history?page=${params.value.page}&per_page=${params.value.per_page}`),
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

const money = { tdClass: "w-[12ch] text-right", thClass: "w-[12ch] text-right!" };
const columns: ColumnDef<Record<string, any>, any>[] = [
  { accessorKey: "change_date", header: "Date", enableSorting: false, meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" } },
  { accessorKey: "supplier_cost", header: "Supp. Cost", enableSorting: false, meta: money },
  { accessorKey: "cost_net", header: "Net Cost", enableSorting: false, meta: money },
  { accessorKey: "sel_price_1", header: "Price 1", enableSorting: false, meta: money },
  { accessorKey: "sel_price_2", header: "Price 2", enableSorting: false, meta: money },
  { accessorKey: "sel_price_3", header: "Price 3", enableSorting: false, meta: money },
  { accessorKey: "sel_price_4", header: "Price 4", enableSorting: false, meta: money },
];
</script>
