<template>
  <div class="px-6 h-screen flex flex-col ">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <h1 class="font-semibold">SMS Orders</h1>
      <UIButton size="sm" :disabled="isIngesting" @click="runIngestion">
        <template #prepend><PhDownloadSimple weight="bold" /></template>
        <span class="text-xs">{{ isIngesting ? "Pulling…" : "Run ingestion" }}</span>
      </UIButton>
    </header>
    <UIServerDataTable
      v-model:params="params"
      table-id="sms-messages"
      total-label="messages"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :on-row-click="(row) => (expandedMsg = row)">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search sender or body…"
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.status" label="Status" :options="statusOptions" />
        <UIMultiSelect
          v-model="filters.salesman_id"
          v-model:search-term="salesmanFilterSearch"
          label="Salesman"
          :options="salesmanFilterOptions"
          async
          :is-searching="salesmanFilterSearching" />
        <UIMultiSelect
          v-model="filters.customer_id"
          v-model:search-term="customerFilterSearch"
          label="Customer"
          :options="customerFilterOptions"
          async
          :is-searching="customerFilterSearching" />
        <UIDateRangePicker v-model="dateRange" label="Received" />
      </template>

      <template #cell-received_at="{ row }">
        {{ formatDateTime(row.received_at) }}
      </template>
      <template #cell-sender_phone="{ row }">
        <div class="leading-tight py-0.5">
          <span v-if="row.salesman">
            <span class="leading-relaxed"> {{ row.salesman.name }} </span>
            <div class="font-mono text-black/50 text-xs">
              {{ row.sender_phone }}
            </div>
          </span>
          <span v-else="">
            {{ row.sender_phone }}
          </span>
        </div>
      </template>
      <template #cell-body="{ row }">
        <div class="max-w-[28ch] text-black/60" :title="row.body">
          {{ row.body.replace(/\n/g, " · ") }}
        </div>
      </template>
      <template #cell-status="{ row }">
        <SmsOrdersStatusBadge :status="row.status" />
      </template>
      <template #cell-customer="{ row }">
        {{ row.customer?.name || "—" }}
      </template>
      <template #cell-order_slip_id="{ row }">
        <NuxtLink
          v-if="row.order_slip_id"
          :to="`/transactions/order-slips/${row.order_slip_id}`"
          class="text-blue-600 hover:underline font-mono"
          @click.stop>
          OS #{{ row.order_slip?.id ?? row.order_slip_id }}
        </NuxtLink>
        <span v-else class="text-black/30">—</span>
      </template>
      <template #cell-actions="{ row }">
        <button
          v-if="row.status !== 'POSTED' && row.source !== 'legacy'"
          class="text-xs text-blue-600 hover:text-blue-800 cursor-pointer disabled:opacity-40"
          :disabled="reprocessingId === row.id"
          @click.stop="reprocess(row)">
          {{ reprocessingId === row.id ? "…" : "Reprocess" }}
        </button>
      </template>

      <template #empty>No SMS messages yet. Run ingestion to pull from the source.</template>
    </UIServerDataTable>

    <UIModal
      :open="expandedMsg !== null"
      @update:open="(v: boolean) => !v && (expandedMsg = null)"
      title="SMS Message">
      <div v-if="expandedMsg" class="space-y-3 text-sm">
        <div class="grid grid-cols-2 gap-x-4 gap-y-2">
          <div>
            <div class="text-xs text-black/50">Sender</div>
            <div v-if="expandedMsg.salesman">{{ expandedMsg.salesman.name }}</div>
            <div class="font-mono text-xs text-black/60">{{ expandedMsg.sender_phone }}</div>
          </div>
          <div>
            <div class="text-xs text-black/50">Received</div>
            <div>{{ formatDateTime(expandedMsg.received_at) }}</div>
          </div>
          <div>
            <div class="text-xs text-black/50">Status</div>
            <SmsOrdersStatusBadge :status="expandedMsg.status" class="-ml-2" />
          </div>
          <div>
            <div class="text-xs text-black/50">Customer</div>
            <div class="truncate">{{ expandedMsg.customer?.name ?? "—" }}</div>
          </div>
          <div v-if="expandedMsg.order_slip_id">
            <div class="text-xs text-black/50">Order Slip</div>
            <NuxtLink
              :to="`/transactions/order-slips/${expandedMsg.order_slip_id}`"
              class="text-blue-600 hover:underline font-mono">
              OS #{{ expandedMsg.order_slip?.id ?? expandedMsg.order_slip_id }}
            </NuxtLink>
          </div>
          <div v-if="expandedMsg.source === 'legacy'">
            <div class="text-xs text-black/50">Source</div>
            <div class="text-black/60">Legacy system (read-only)</div>
          </div>
        </div>
        <div>
          <div class="text-xs text-black/50 mb-1">Message</div>
          <pre
            class="whitespace-pre-wrap break-words rounded-lg bg-zinc-50 border border-black/10 p-3 font-mono text-xs max-h-72 overflow-y-auto"
            >{{ expandedMsg.body }}</pre
          >
        </div>
      </div>
      <template #footer>
        <UIButton variant="secondary" @click="expandedMsg = null">Close</UIButton>
      </template>
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhDownloadSimple } from "@phosphor-icons/vue";
import { keepPreviousData, useQuery, useQueryClient } from "@tanstack/vue-query";
import type { ColumnDef } from "@tanstack/vue-table";

const { $api, $toast } = useNuxtApp();
const queryClient = useQueryClient();
const { formatDate, formatDateTime } = useFormatters();

// Status vocabulary mirrors SmsMessage::STATUS_* on the server.
const STATUSES: { key: string; label: string }[] = [
  { key: "POSTED", label: "Built" },
  { key: "PENDING", label: "Pending" },
  { key: "DUPLICATE", label: "Duplicate" },
  { key: "INVALID_SALESMAN", label: "Invalid salesman" },
  { key: "INVALID_CUSTOMER", label: "Invalid customer" },
  { key: "INVALID_ITEM", label: "Invalid item" },
  { key: "INVALID_TRX", label: "Invalid type" },
  { key: "UNROUTED", label: "Bad-order" },
  { key: "UNPARSEABLE", label: "Unparseable" },
];
const statusLabel = (k: string) => STATUSES.find((s) => s.key === k)?.label ?? k;
const statusOptions = STATUSES.map((s) => ({ value: s.key, label: s.label }));

const params = useUrlSyncedParams({
  page: 1,
  per_page: 100,
  search: "",
  status: "PENDING",
  salesman_id: "",
  customer_id: "",
  date_from: "",
  date_to: "",
  sort_by: "received_at",
  sort_direction: "desc",
});

function parseList(v: unknown): string[] {
  return typeof v === "string" && v !== "" ? v.split(",").filter(Boolean) : [];
}

const filters = ref({
  status: parseList(params.value.status),
  salesman_id: parseList(params.value.salesman_id),
  customer_id: parseList(params.value.customer_id),
});

// Salesman filter (server-side search via async MultiSelect)
const salesmanFilterSearch = ref("");
const { options: salesmanFilterOptions, isSearching: salesmanFilterSearching } = useServerSearch(
  "salesmen",
  salesmanFilterSearch,
  {
    labelFn: (s: any) => s.name || s.code,
    valueFn: (s: any) => s.id,
  },
);

// Customer filter (server-side search via async MultiSelect)
const customerFilterSearch = ref("");
const { options: customerFilterOptions, isSearching: customerFilterSearching } = useServerSearch(
  "customers",
  customerFilterSearch,
  {
    labelFn: (c: any) => `${c.code} – ${c.name}`,
    valueFn: (c: any) => c.id,
  },
);
const activeStatus = computed(() =>
  filters.value.status.length === 1 ? filters.value.status[0] : null,
);

function toggleStatus(key: string) {
  filters.value.status = activeStatus.value === key ? [] : [key];
}

const searchInput = ref((params.value.search as string) ?? "");
const debouncedSearch = refDebounced(searchInput, 300);
watch(debouncedSearch, (v) => {
  params.value.search = v;
  params.value.page = 1;
});

watch(
  filters,
  (v) => {
    params.value.status = v.status.join(",");
    params.value.salesman_id = v.salesman_id.join(",");
    params.value.customer_id = v.customer_id.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const dateRange = useDateRangeParam(params);

const { records, pagination, isLoading, isFetching } = useCrud("sms-messages", params);

// Summary strip (independent of paging; reflects date filter only).
const summaryParams = computed(() => ({
  date_from: params.value.date_from,
  date_to: params.value.date_to,
}));
const { data: summary } = useQuery({
  queryKey: computed(() => ["sms-summary", JSON.stringify(summaryParams.value)]),
  queryFn: () => {
    const q = new URLSearchParams();
    if (summaryParams.value.date_from) q.set("date_from", String(summaryParams.value.date_from));
    if (summaryParams.value.date_to) q.set("date_to", String(summaryParams.value.date_to));
    return $api<{ by_status: Record<string, number>; total: number }>(
      `/sms-messages/summary?${q.toString()}`,
    );
  },
  placeholderData: keepPreviousData,
});

const summaryChips = computed(() =>
  STATUSES.map((s) => ({ ...s, count: summary.value?.by_status?.[s.key] ?? 0 })).filter(
    (s) => s.count > 0 || s.key === activeStatus.value,
  ),
);

function refresh() {
  queryClient.invalidateQueries({ queryKey: ["crud", "sms-messages"] });
  queryClient.invalidateQueries({ queryKey: ["sms-summary"] });
}

const reprocessingId = ref<number | null>(null);
async function reprocess(row: Record<string, any>) {
  reprocessingId.value = row.id;
  try {
    const res = await $api<{ status: string }>(`/sms-messages/${row.id}/reprocess`, {
      method: "POST",
    });
    $toast[res.status === "POSTED" ? "success" : "info"](
      res.status === "POSTED" ? "Order slip built." : `Still ${statusLabel(res.status)}.`,
    );
    refresh();
  } finally {
    reprocessingId.value = null;
  }
}

const isIngesting = ref(false);
async function runIngestion() {
  isIngesting.value = true;
  try {
    const res = await $api<{ processed: Record<string, number> }>("/sms-messages/ingest", {
      method: "POST",
    });
    const built = res.processed?.POSTED ?? 0;
    const total = Object.values(res.processed ?? {}).reduce((a, b) => a + b, 0);
    $toast.success(
      total ? `Processed ${total} message(s), built ${built} order(s).` : "No new messages.",
    );
    refresh();
  } finally {
    isIngesting.value = false;
  }
}

const expandedMsg = ref<Record<string, any> | null>(null);

const columns: ColumnDef<Record<string, any>, any>[] = [
  {
    accessorKey: "received_at",
    header: "Received",
    meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" },
  },
  {
    accessorKey: "sender_phone",
    header: "Sender",
    enableSorting: false,
    meta: { tdClass: "w-[22ch]", thClass: "w-[22ch]" },
  },
  { accessorKey: "body", header: "Message", enableSorting: false },
  {
    accessorKey: "status",
    header: "Status",
    enableSorting: false,
    meta: { tdClass: "w-[15ch]", thClass: "w-[15ch]" },
  },
  {
    id: "customer",
    accessorFn: (r) => r.customer?.name ?? "",
    header: "Customer",
    enableSorting: false,
    meta: { tdClass: "w-[20ch]", thClass: "w-[20ch]" },
  },
  {
    accessorKey: "order_slip_id",
    header: "Order Slip",
    enableSorting: false,
    meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" },
  },
  {
    id: "actions",
    header: "",
    enableSorting: false,
    enableHiding: false,
    meta: { tdClass: "w-[12ch]", thClass: "w-[12ch]" },
  },
];
</script>
