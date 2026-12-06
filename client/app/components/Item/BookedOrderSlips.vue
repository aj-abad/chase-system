<template>
  <div class=" px-2 pb-4 flex flex-col">
    <p v-if="summary" class="mb-2 text-sm text-black/60 shrink-0">
      <strong class="font-medium text-black/80 tabular-nums">
        {{ summary.total_booked_pieces.toLocaleString() }} pc
      </strong>
      booked across
      <strong class="font-medium text-black/80">{{ summary.slip_count }}</strong>
      open/posted order slip{{ summary.slip_count === 1 ? "" : "s" }}
    </p>

    <UIServerDataTable
      v-model:params="params"
      table-id="item-booked-order-slips"
      total-label="bookings"
      :columns="columns"
      :rows="rows"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :on-row-click="(row) => navigateTo(`/transactions/order-slips/${row.order_slip_id}`)"
      :get-row-url="(row) => `/transactions/order-slips/${row.order_slip_id}`"
      readonly>
      <template #cell-doc_no="{ row }">
        <span class="font-mono">{{ row.id ?? row.order_slip_id }}</span>
      </template>
      <template #cell-os_date="{ row }">
        {{ formatDate(row.os_date) }}
      </template>
      <template #cell-customer_name="{ row }">
        {{ row.customer_name || "—" }}
      </template>
      <template #cell-doc_status_name="{ row }">
        <SharedDocStatusBadge :doc-status="row.doc_status_name" />
      </template>
      <template #cell-qty="{ row }">
        <div class="text-right tabular-nums">{{ formatNumber(row.qty) }} {{ row.uom }}</div>
      </template>
      <template #cell-booked_pieces="{ row }">
        <div class="text-right tabular-nums font-medium">
          {{ formatNumber(row.booked_pieces) }}
        </div>
      </template>

      <template #empty>No open or posted order slips hold this item.</template>
    </UIServerDataTable>
  </div>
</template>

<script setup lang="ts">
import { keepPreviousData, useQuery } from "@tanstack/vue-query";
import type { ColumnDef } from "@tanstack/vue-table";

const props = defineProps<{ itemId: string | number }>();

const { $api } = useNuxtApp();
const { formatDate, formatNumber } = useFormatters();

// Server dictates ordering (os_date desc); only page/per_page are live params.
const params = ref<Record<string, any>>({ page: 1, per_page: 50 });

const queryKey = computed(() => [
  "items",
  String(props.itemId),
  "booked-order-slips",
  JSON.stringify(params.value),
]);

const { data, isLoading, isFetching } = useQuery<Record<string, any>>({
  queryKey,
  queryFn: () =>
    $api(
      `/items/${props.itemId}/booked-order-slips?page=${params.value.page}&per_page=${params.value.per_page}`,
    ),
  placeholderData: keepPreviousData,
});

const rows = computed(() => data.value?.data ?? []);
const summary = computed(
  () =>
    data.value?.summary as { slip_count: number; total_booked_pieces: number } | undefined,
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
    id: "doc_no",
    accessorFn: (row) => row.id ?? row.order_slip_id,
    header: "Doc No.",
    enableSorting: false,
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "os_date",
    header: "Date",
    enableSorting: false,
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "customer_name",
    header: "Customer",
    enableSorting: false,
  },
  {
    accessorKey: "doc_status_name",
    header: "Status",
    enableSorting: false,
    meta: { thClass: "w-[14ch] pl-5.5!", tdClass: "w-[14ch]" },
  },
  {
    accessorKey: "qty",
    header: "Ordered",
    enableSorting: false,
    meta: { tdClass: "w-[12ch] text-right", thClass: "w-[12ch] text-right!" },
  },
  {
    accessorKey: "booked_pieces",
    header: "Booked (pc)",
    enableSorting: false,
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
];
</script>
