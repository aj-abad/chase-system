<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div>
        <h1 class="font-semibold">SMS Bad Orders</h1>
        <p class="text-xs text-black/50">
          Salesman-reported bad orders (AB) — review and resolve.
        </p>
      </div>
      <div class="flex gap-2">
        <button
          v-for="chip in summaryChips"
          :key="chip.key"
          class="rounded-full px-3 py-1 text-xs border transition"
          :class="
            activeResolution === chip.key
              ? 'bg-zinc-900 text-white border-zinc-900'
              : 'bg-white text-black/60 border-black/10 hover:border-black/30'
          "
          @click="toggleResolution(chip.key)">
          {{ chip.label }}
          <span class="font-mono">{{ chip.count }}</span>
        </button>
      </div>
    </header>

    <UIServerDataTable
      v-model:params="params"
      table-id="sms-bad-orders"
      total-label="bad orders"
      :columns="columns"
      :rows="records"
      :pagination="pagination"
      :is-loading="isLoading"
      :is-fetching="isFetching"
      :on-row-click="(row) => (expanded = row)">
      <template #toolbar>
        <UIInput
          v-model="searchInput"
          sr-only
          label="Search"
          type="text"
          container-class="w-64"
          placeholder="Search sender or body…"
          class="bg-white text-xs placeholder:truncate" />
        <UIMultiSelect v-model="filters.resolution" label="State" :options="resolutionOptions" />
        <UIMultiSelect
          v-model="filters.salesman_id"
          v-model:search-term="salesmanFilterSearch"
          label="Salesman"
          :options="salesmanFilterOptions"
          async
          :is-searching="salesmanFilterSearching" />
        <UIMultiSelect v-model="filters.reason_code" label="Reason" :options="reasonOptions" />
        <UIDateRangePicker v-model="dateRange" label="Received" />
      </template>

      <template #cell-received_at="{ row }">
        {{ formatDateTime(row.received_at) }}
      </template>
      <template #cell-sender_phone="{ row }">
        <div class="leading-tight py-0.5">
          <span v-if="row.salesman">
            <span class="leading-relaxed">{{ row.salesman.name }}</span>
            <div class="font-mono text-black/50 text-xs">{{ row.sender_phone }}</div>
          </span>
          <span v-else>{{ row.sender_phone }}</span>
        </div>
      </template>
      <template #cell-customer="{ row }">
        {{ row.customer?.name || "—" }}
      </template>
      <template #cell-items="{ row }">
        <div class="max-w-[30ch] text-black/60" :title="itemsTitle(row)">
          {{ (row.bad_order_items?.length ?? 0) }} item(s) · {{ reasonsSummary(row) }}
        </div>
      </template>
      <template #cell-resolution="{ row }">
        <SmsBadOrderResolutionBadge :resolution="row.resolution" />
      </template>
      <template #cell-actions="{ row }">
        <div class="flex gap-2 justify-end">
          <button
            v-if="!row.resolution"
            class="text-xs text-emerald-700 hover:text-emerald-900 cursor-pointer"
            @click.stop="expanded = row">
            Review
          </button>
          <button
            v-else
            class="text-xs text-blue-600 hover:text-blue-800 cursor-pointer disabled:opacity-40"
            :disabled="busyId === row.id"
            @click.stop="act(row, 'reopen')">
            Reopen
          </button>
        </div>
      </template>

      <template #empty>No bad-order messages in this view.</template>
    </UIServerDataTable>

    <UIModal
      :open="expanded !== null"
      @update:open="(v: boolean) => !v && (expanded = null)"
      title="Bad-order SMS">
      <div v-if="expanded" class="space-y-4 text-sm">
        <div class="grid grid-cols-2 gap-x-4 gap-y-2">
          <div>
            <div class="text-xs text-black/50">Sender</div>
            <div v-if="expanded.salesman">{{ expanded.salesman.name }}</div>
            <div class="font-mono text-xs text-black/60">{{ expanded.sender_phone }}</div>
          </div>
          <div>
            <div class="text-xs text-black/50">Received</div>
            <div>{{ formatDateTime(expanded.received_at) }}</div>
          </div>
          <div>
            <div class="text-xs text-black/50">Customer</div>
            <div class="truncate">{{ expanded.customer?.name ?? "—" }}</div>
          </div>
          <div>
            <div class="text-xs text-black/50">State</div>
            <SmsBadOrderResolutionBadge :resolution="expanded.resolution" class="-ml-2" />
          </div>
        </div>

        <div>
          <div class="text-xs text-black/50 mb-1">Items</div>
          <table class="w-full text-xs border border-black/10 rounded-lg overflow-hidden">
            <thead class="bg-zinc-50 text-black/50">
              <tr>
                <th class="text-left font-medium px-2 py-1.5">Item</th>
                <th class="text-right font-medium px-2 py-1.5">Qty</th>
                <th class="text-left font-medium px-2 py-1.5">UOM</th>
                <th class="text-left font-medium px-2 py-1.5">Reason</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="line in expanded.bad_order_items" :key="line.id" class="border-t border-black/5">
                <td class="px-2 py-1.5">
                  <span class="font-mono">{{ line.item?.code ?? line.item_code }}</span>
                  <span v-if="line.item?.description" class="text-black/50">
                    — {{ line.item.description }}</span>
                </td>
                <td class="px-2 py-1.5 text-right font-mono">{{ Number(line.qty) }}</td>
                <td class="px-2 py-1.5 uppercase">{{ line.uom }}</td>
                <td class="px-2 py-1.5">{{ line.reason_label ?? "—" }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="expanded.resolution" class="rounded-lg bg-zinc-50 border border-black/10 p-3">
          <div class="text-xs text-black/50">
            {{ expanded.resolution === "RESOLVED" ? "Resolved" : "Dismissed" }}
            <span v-if="expanded.resolver"> by {{ expanded.resolver.name }}</span>
            <span v-if="expanded.resolved_at"> · {{ formatDateTime(expanded.resolved_at) }}</span>
          </div>
          <div v-if="expanded.resolution_note" class="mt-1">{{ expanded.resolution_note }}</div>
        </div>
        <div v-else>
          <UITextarea v-model="note" label="Note (optional)" :rows="2" placeholder="What was done…" />
        </div>

        <details>
          <summary class="text-xs text-black/40 cursor-pointer">Raw message</summary>
          <pre
            class="mt-1 whitespace-pre-wrap break-words rounded-lg bg-zinc-50 border border-black/10 p-3 font-mono text-xs max-h-48 overflow-y-auto"
            >{{ expanded.body }}</pre
          >
        </details>
      </div>

      <template #footer>
        <template v-if="expanded && !expanded.resolution">
          <UIButton variant="secondary" :disabled="busyId === expanded.id" @click="act(expanded, 'dismiss')">
            Dismiss
          </UIButton>
          <UIButton :disabled="busyId === expanded.id" @click="act(expanded, 'resolve')">
            Mark resolved
          </UIButton>
        </template>
        <UIButton v-else variant="secondary" @click="expanded = null">Close</UIButton>
      </template>
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { keepPreviousData, useQuery, useQueryClient } from "@tanstack/vue-query";
import type { ColumnDef } from "@tanstack/vue-table";

const { $api, $toast } = useNuxtApp();
const queryClient = useQueryClient();
const { formatDateTime } = useFormatters();

const RESOLUTIONS = [
  { key: "pending", label: "Pending" },
  { key: "RESOLVED", label: "Resolved" },
  { key: "DISMISSED", label: "Dismissed" },
];
const resolutionOptions = RESOLUTIONS.map((r) => ({ value: r.key, label: r.label }));

const params = useUrlSyncedParams({
  page: 1,
  per_page: 100,
  search: "",
  resolution: "pending",
  salesman_id: "",
  reason_code: "",
  date_from: "",
  date_to: "",
  sort_by: "received_at",
  sort_direction: "desc",
});

function parseList(v: unknown): string[] {
  return typeof v === "string" && v !== "" ? v.split(",").filter(Boolean) : [];
}

const filters = ref({
  resolution: parseList(params.value.resolution),
  salesman_id: parseList(params.value.salesman_id),
  reason_code: parseList(params.value.reason_code),
});

const salesmanFilterSearch = ref("");
const { options: salesmanFilterOptions, isSearching: salesmanFilterSearching } = useServerSearch(
  "salesmen",
  salesmanFilterSearch,
  { labelFn: (s: any) => s.name || s.code, valueFn: (s: any) => s.id },
);

const activeResolution = computed(() =>
  filters.value.resolution.length === 1 ? filters.value.resolution[0] : null,
);
function toggleResolution(key: string) {
  filters.value.resolution = activeResolution.value === key ? [] : [key];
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
    params.value.resolution = v.resolution.join(",");
    params.value.salesman_id = v.salesman_id.join(",");
    params.value.reason_code = v.reason_code.join(",");
    params.value.page = 1;
  },
  { deep: true },
);

const dateRange = useDateRangeParam(params);

const { records, pagination, isLoading, isFetching } = useCrud("sms-bad-orders", params);
useRealtimeInvalidation({ endpoint: "sms-bad-orders" });

// Summary strip (review-state counts + reason vocabulary), date-filtered.
const summaryParams = computed(() => ({
  date_from: params.value.date_from,
  date_to: params.value.date_to,
}));
const { data: summary } = useQuery({
  queryKey: computed(() => ["sms-bad-order-summary", JSON.stringify(summaryParams.value)]),
  queryFn: () => {
    const q = new URLSearchParams();
    if (summaryParams.value.date_from) q.set("date_from", String(summaryParams.value.date_from));
    if (summaryParams.value.date_to) q.set("date_to", String(summaryParams.value.date_to));
    return $api<{
      pending: number;
      resolved: number;
      dismissed: number;
      reasons: { code: number; label: string }[];
    }>(`/sms-bad-orders/summary?${q.toString()}`);
  },
  placeholderData: keepPreviousData,
});

const summaryChips = computed(() => [
  { key: "pending", label: "Pending", count: summary.value?.pending ?? 0 },
  { key: "RESOLVED", label: "Resolved", count: summary.value?.resolved ?? 0 },
  { key: "DISMISSED", label: "Dismissed", count: summary.value?.dismissed ?? 0 },
]);

const reasonOptions = computed(() =>
  (summary.value?.reasons ?? []).map((r) => ({ value: String(r.code), label: r.label })),
);

function refresh() {
  queryClient.invalidateQueries({ queryKey: ["crud", "sms-bad-orders"] });
  queryClient.invalidateQueries({ queryKey: ["sms-bad-order-summary"] });
}

function reasonsSummary(row: Record<string, any>): string {
  const labels = (row.bad_order_items ?? [])
    .map((l: any) => l.reason_label)
    .filter(Boolean);
  return [...new Set(labels)].join(", ") || "—";
}
function itemsTitle(row: Record<string, any>): string {
  return (row.bad_order_items ?? [])
    .map((l: any) => `${l.item_code} ×${Number(l.qty)} ${l.uom} (${l.reason_label ?? "—"})`)
    .join("\n");
}

const expanded = ref<Record<string, any> | null>(null);
const note = ref("");
watch(expanded, () => (note.value = ""));

const busyId = ref<number | null>(null);
async function act(row: Record<string, any>, action: "resolve" | "dismiss" | "reopen") {
  busyId.value = row.id;
  try {
    await $api(`/sms-bad-orders/${row.id}/${action}`, {
      method: "POST",
      body: action === "reopen" ? undefined : { note: note.value || null },
    });
    $toast.success(
      action === "resolve" ? "Marked resolved." : action === "dismiss" ? "Dismissed." : "Reopened.",
    );
    expanded.value = null;
    refresh();
  } finally {
    busyId.value = null;
  }
}

const columns: ColumnDef<Record<string, any>, any>[] = [
  { accessorKey: "received_at", header: "Received", meta: { tdClass: "w-[14ch]", thClass: "w-[14ch]" } },
  {
    accessorKey: "sender_phone",
    header: "Sender",
    enableSorting: false,
    meta: { tdClass: "w-[22ch]", thClass: "w-[22ch]" },
  },
  {
    id: "customer",
    accessorFn: (r) => r.customer?.name ?? "",
    header: "Customer",
    enableSorting: false,
    meta: { tdClass: "w-[20ch]", thClass: "w-[20ch]" },
  },
  { id: "items", header: "Items / Reason", enableSorting: false },
  {
    accessorKey: "resolution",
    header: "State",
    enableSorting: false,
    meta: { tdClass: "w-[13ch]", thClass: "w-[13ch]" },
  },
  {
    id: "actions",
    header: "",
    enableSorting: false,
    enableHiding: false,
    meta: { tdClass: "w-[10ch]", thClass: "w-[10ch]" },
  },
];
</script>
