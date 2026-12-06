<template>
  <div class="px-2 pb-4 flex flex-col bg-white rounded-lg border border-black/10">
    <p v-if="summary" class="mb-2 text-sm text-black/60 shrink-0">
      <strong class="font-medium text-black/80 tabular-nums">
        {{ summary.on_hand.toLocaleString() }} pc
      </strong>
      on hand
      <strong class="font-medium text-emerald-700 tabular-nums">
        +{{ summary.total_in.toLocaleString() }}
      </strong>
      in ·
      <strong class="font-medium text-red-700 tabular-nums">
        −{{ summary.total_out.toLocaleString() }}
      </strong>
      out across
      <strong class="font-medium text-black/80">{{ summary.movement_count }}</strong>
      movement{{ summary.movement_count === 1 ? "" : "s" }}
    </p>

    <UIServerDataTable
      v-model:params="params"
      table-id="item-ledger"
      :columns="columns"
      :rows="rows"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      readonly>
      <template #cell-transaction_date="{ row }">
        {{ formatDate(row.transaction_date) }}
      </template>
      <template #cell-movement_type_name="{ row }">
        {{ row.movement_type_name || "—" }}
      </template>
      <template #cell-doc_no="{ row }">
        <span class="font-mono">{{ row.doc_no ?? "—" }}</span>
      </template>
      <template #cell-in="{ row }">
        <div class="text-right tabular-nums text-emerald-700">
          {{ Number(row.signed_qty) > 0 ? formatNumber(row.signed_qty) : "" }}
        </div>
      </template>
      <template #cell-out="{ row }">
        <div class="text-right tabular-nums text-red-700">
          {{ Number(row.signed_qty) < 0 ? formatNumber(Math.abs(Number(row.signed_qty))) : "" }}
        </div>
      </template>
      <template #cell-end_inventory="{ row }">
        <div class="text-right tabular-nums font-medium">
          {{ formatNumber(row.end_inventory) }}
        </div>
      </template>
      <template #cell-location_1="{ row }">
        <div class="text-black/60">{{ row.location_1 || "—" }}</div>
      </template>

      <template #empty>No stock movements recorded for this item.</template>
    </UIServerDataTable>
  </div>
</template>

<script setup lang="ts">
import { keepPreviousData, useQuery } from "@tanstack/vue-query";
import type { ColumnDef } from "@tanstack/vue-table";

const props = defineProps<{ itemId: string | number }>();

const { $api } = useNuxtApp();
const { formatDate, formatNumber } = useFormatters();

// Server dictates ordering (newest first); only page/per_page are live params.
const params = ref<Record<string, any>>({ page: 1, per_page: 50 });

const queryKey = computed(() => [
  "items",
  String(props.itemId),
  "ledger",
  JSON.stringify(params.value),
]);

const { data, isLoading, isFetching } = useQuery<Record<string, any>>({
  queryKey,
  queryFn: () =>
    $api(
      `/items/${props.itemId}/ledger?page=${params.value.page}&per_page=${params.value.per_page}`,
    ),
  placeholderData: keepPreviousData,
});

const rows = computed(() => data.value?.data ?? []);
const summary = computed(
  () =>
    data.value?.summary as
      | { movement_count: number; total_in: number; total_out: number; on_hand: number }
      | undefined,
);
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
  {
    accessorKey: "transaction_date",
    header: "Date",
    enableSorting: false,
    meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" },
  },
  {
    accessorKey: "movement_type_name",
    header: "Type",
    enableSorting: false,
  },
  {
    accessorKey: "doc_no",
    header: "Doc No.",
    enableSorting: false,
    meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" },
  },
  {
    id: "in",
    header: "In",
    enableSorting: false,
    meta: { tdClass: "w-[11ch] text-right", thClass: "w-[11ch] text-right!" },
  },
  {
    id: "out",
    header: "Out",
    enableSorting: false,
    meta: { tdClass: "w-[11ch] text-right", thClass: "w-[11ch] text-right!" },
  },
  {
    accessorKey: "end_inventory",
    header: "Balance",
    enableSorting: false,
    meta: { tdClass: "w-[12ch] text-right", thClass: "w-[12ch] text-right!" },
  },
  {
    accessorKey: "location_1",
    header: "Location",
    enableSorting: false,
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
];
</script>
