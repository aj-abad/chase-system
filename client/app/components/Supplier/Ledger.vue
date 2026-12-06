<template>
  <div class="px-2 pb-4 flex flex-col bg-white rounded-lg border border-black/10">
    <div class="mb-2 flex items-start justify-between gap-3 shrink-0">
      <p v-if="summary" class="text-sm text-black/60 pt-1.5">
        <template v-if="summary.filtered">
          Opening
          <strong class="font-medium text-black/80 tabular-nums">
            {{ formatMoney(summary.opening_balance) }}
          </strong>
          ·
        </template>
        <strong class="font-medium text-black/80 tabular-nums">
          {{ formatMoney(summary.net) }}
        </strong>
        {{ summary.filtered ? "closing" : "net received" }} ·
        <strong class="font-medium text-black/80 tabular-nums">
          {{ formatMoney(summary.total_charge) }}
        </strong>
        charged ·
        <strong class="font-medium text-amber-700 tabular-nums">
          {{ formatMoney(summary.total_return) }}
        </strong>
        returned across
        <strong class="font-medium text-black/80">{{ summary.movement_count }}</strong>
        receipt{{ summary.movement_count === 1 ? "" : "s" }}
        <span class="text-black/40">· payments tracked in vendor vouchers</span>
      </p>
      <span v-else />
      <div class="shrink-0 w-[15rem]">
        <UIDateRangePicker v-model="dateRange" label="Date range" />
      </div>
    </div>

    <UIServerDataTable
      v-model:params="params"
      table-id="supplier-ledger"
      :columns="columns"
      :rows="rows"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      readonly>
      <template #cell-txn_date="{ row }">
        {{ formatDate(row.txn_date) }}
      </template>
      <template #cell-type="{ row }">
        {{ row.type || "—" }}
      </template>
      <template #cell-doc_no="{ row }">
        <span class="font-mono">{{ row.doc_no ?? "—" }}</span>
      </template>
      <template #cell-charge="{ row }">
        <div class="text-right tabular-nums">
          {{ Number(row.charge) ? formatMoney(row.charge) : "" }}
        </div>
      </template>
      <template #cell-return_amount="{ row }">
        <div class="text-right tabular-nums text-amber-700">
          {{ Number(row.return_amount) ? formatMoney(row.return_amount) : "" }}
        </div>
      </template>
      <template #cell-running_balance="{ row }">
        <div class="text-right tabular-nums font-medium">
          {{ formatMoney(row.running_balance) }}
        </div>
      </template>

      <template #empty>No posted stock receivings for this supplier.</template>
    </UIServerDataTable>
  </div>
</template>

<script setup lang="ts">
import { keepPreviousData, useQuery } from "@tanstack/vue-query";
import type { ColumnDef } from "@tanstack/vue-table";

const props = defineProps<{ supplierId: string | number }>();

const { $api } = useNuxtApp();
const { formatDate, formatNumber } = useFormatters();

const formatMoney = (v: number | string | null | undefined) =>
  formatNumber(v ?? 0, { minimumFractionDigits: 2 });

// Server dictates ordering (newest first); page/per_page + date range are live params.
const params = ref<Record<string, any>>({ page: 1, per_page: 50, date_from: "", date_to: "" });
const dateRange = useDateRangeParam(params);

const queryKey = computed(() => [
  "suppliers",
  String(props.supplierId),
  "ledger",
  JSON.stringify(params.value),
]);

const { data, isLoading, isFetching } = useQuery<Record<string, any>>({
  queryKey,
  queryFn: () => {
    const qs = new URLSearchParams({
      page: String(params.value.page),
      per_page: String(params.value.per_page),
    });
    if (params.value.date_from) qs.set("from", params.value.date_from);
    if (params.value.date_to) qs.set("to", params.value.date_to);
    return $api(`/suppliers/${props.supplierId}/ledger?${qs.toString()}`);
  },
  placeholderData: keepPreviousData,
});

const rows = computed(() => data.value?.data ?? []);
const summary = computed(
  () =>
    data.value?.summary as
      | {
          movement_count: number;
          total_charge: number;
          total_return: number;
          net: number;
          opening_balance: number;
          filtered: boolean;
        }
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
    accessorKey: "txn_date",
    header: "Date",
    enableSorting: false,
    meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" },
  },
  {
    accessorKey: "type",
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
    accessorKey: "charge",
    header: "Charge",
    enableSorting: false,
    meta: { tdClass: "w-[14ch] text-right", thClass: "w-[14ch] text-right!" },
  },
  {
    accessorKey: "return_amount",
    header: "Return",
    enableSorting: false,
    meta: { tdClass: "w-[13ch] text-right", thClass: "w-[13ch] text-right!" },
  },
  {
    accessorKey: "running_balance",
    header: "Balance",
    enableSorting: false,
    meta: { tdClass: "w-[15ch] text-right", thClass: "w-[15ch] text-right!" },
  },
];
</script>
