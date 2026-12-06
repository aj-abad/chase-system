<template>
  <div class="space-y-4 pb-4">
    <div class="flex flex-wrap items-end gap-3">
      <UIDatePicker v-model="from" label="From" />
      <UIDatePicker v-model="to" label="To" />
      <p class="text-xs text-black/40 pb-2">
        Defaults to the trailing 12 weeks — the span the weekly table reads at.
      </p>
    </div>

    <!-- Stock On Hand + Ending Balance. Two panels because they answer
         different questions: what is there now, and what was there then. -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <div class="rounded-lg border border-black/10 bg-white p-4">
        <h3 class="text-sm font-medium mb-3">Stock On Hand</h3>
        <dl class="space-y-1.5 text-xs">
          <div v-for="loc in LOCATIONS" :key="loc.key" class="flex justify-between">
            <dt class="text-black/50">{{ loc.label }}</dt>
            <dd class="tabular-nums">{{ formatNumber(stock?.[loc.key] ?? 0) }}</dd>
          </div>
          <div class="flex justify-between border-t border-black/10 pt-1.5 font-medium">
            <dt>Total Stocks</dt>
            <dd class="tabular-nums">{{ formatNumber(stock?.total_stocks ?? 0) }}</dd>
          </div>
        </dl>
      </div>

      <div class="rounded-lg border border-black/10 bg-white p-4">
        <h3 class="text-sm font-medium mb-3">
          Ending Balance
          <span v-if="ending?.as_of" class="text-black/40 font-normal">as at {{ formatDate(ending.as_of) }}</span>
        </h3>
        <dl class="space-y-1.5 text-xs">
          <div v-for="loc in LOCATIONS" :key="loc.key" class="flex justify-between">
            <dt class="text-black/50">{{ loc.label }}</dt>
            <dd class="tabular-nums">{{ formatNumber(ending?.balances?.[loc.key] ?? 0) }}</dd>
          </div>
          <div class="flex justify-between border-t border-black/10 pt-1.5 font-medium">
            <dt>Total Stocks</dt>
            <dd class="tabular-nums">{{ formatNumber(ending?.total_stocks ?? 0) }}</dd>
          </div>
        </dl>
        <!-- Reconstructed from movements, so say when some could not be placed
             rather than quietly reporting a balance that is short. -->
        <p v-if="ending?.unlocated_movements" class="mt-3 text-xs text-amber-700">
          {{ ending.unlocated_movements }} movement(s) since the cut-off carry no location and
          could not be attributed — the per-location split is approximate, the total is not.
        </p>
      </div>
    </div>

    <div class="rounded-lg border border-black/10 bg-white overflow-hidden">
      <h3 class="text-sm font-medium px-4 py-3">Sales Statistics</h3>
      <table class="w-full text-xs">
        <thead class="bg-zinc-50">
          <tr>
            <th class="th-sm text-left">Channel</th>
            <th class="th-sm text-right">Sales Qty</th>
            <th class="th-sm text-right">Sales</th>
            <th class="th-sm text-right">Returns Qty</th>
            <th class="th-sm text-right">Returns</th>
            <th class="th-sm text-right">Net Qty</th>
            <th class="th-sm text-right">Net</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="ch in CHANNELS" :key="ch.key" class="border-t border-black/5">
            <td class="px-3 py-2">{{ ch.label }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(channel(ch.key).sales_qty) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(channel(ch.key).sales_amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(channel(ch.key).returns_qty) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(channel(ch.key).returns_amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(channel(ch.key).net_qty) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(channel(ch.key).net_amount) }}</td>
          </tr>
        </tbody>
        <tfoot class="bg-zinc-50 border-t border-black/10">
          <tr class="font-medium">
            <td class="px-3 py-2">Total</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(stats?.total?.sales_qty ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(stats?.total?.sales_amount ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(stats?.total?.returns_qty ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(stats?.total?.returns_amount ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(stats?.total?.net_qty ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(stats?.total?.net_amount ?? 0) }}</td>
          </tr>
          <tr class="text-black/50">
            <td class="px-3 py-2">Per day ({{ stats?.days ?? 0 }} days)</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(stats?.per_day?.sales_qty ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(stats?.per_day?.sales_amount ?? 0) }}</td>
            <td colspan="2" />
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(stats?.per_day?.net_qty ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(stats?.per_day?.net_amount ?? 0) }}</td>
          </tr>
        </tfoot>
      </table>
      <p class="px-4 py-2 text-xs text-black/40 border-t border-black/5">
        Legacy split this POS against SI. The migration carries no POS movement rows, so the split
        shown is the one the data supports: invoiced sales against truck (van) sales.
      </p>
    </div>

    <div class="rounded-lg border border-black/10 bg-white overflow-hidden">
      <h3 class="text-sm font-medium px-4 py-3">
        Off-Take
        <span v-if="offTake?.case_conversion" class="text-black/40 font-normal">
          — {{ formatNumber(offTake.case_conversion) }} pc per case
        </span>
      </h3>
      <table class="w-full text-xs">
        <thead class="bg-zinc-50">
          <tr>
            <th class="th-sm text-left">Week of</th>
            <th class="th-sm text-right">Cases</th>
            <th class="th-sm text-right">Pieces</th>
            <th class="th-sm text-right">Amount</th>
            <th class="th-sm text-right">%</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="week in offTake?.weeks ?? []" :key="week.week_start" class="border-t border-black/5">
            <td class="px-3 py-2">{{ formatDate(week.week_start) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(week.qty_cs) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(week.qty_pc) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(week.amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ week.percent }}%</td>
          </tr>
          <tr v-if="(offTake?.weeks?.length ?? 0) === 0">
            <td colspan="5" class="px-3 py-6 text-center text-black/40">No movement in this period.</td>
          </tr>
        </tbody>
        <tfoot class="bg-zinc-50 border-t border-black/10">
          <tr class="font-medium">
            <td class="px-3 py-2">Total</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(offTake?.total?.qty_cs ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(offTake?.total?.qty_pc ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(offTake?.total?.amount ?? 0) }}</td>
            <td />
          </tr>
          <tr class="text-black/50">
            <td class="px-3 py-2">Weekly average</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(offTake?.average?.weekly_cs ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(offTake?.average?.weekly_pc ?? 0) }}</td>
            <td colspan="2" />
          </tr>
          <tr class="text-black/50">
            <td class="px-3 py-2">Daily average</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(offTake?.average?.daily_cs ?? 0) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatNumber(offTake?.average?.daily_pc ?? 0) }}</td>
            <td colspan="2" />
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
/**
 * The legacy Item Ledger's aggregate panels (ALEDGER): Stock On Hand, Ending
 * Balance, Sales Statistics and the Off-Take browse. The movement list itself
 * is the Ledger tab; these are what sat around it.
 */
const props = defineProps<{ itemId: string | number }>();

const { $api } = useNuxtApp();
const { formatCurrency, formatDate, formatNumber } = useFormatters();

const LOCATIONS = [
  { key: "stock_selling_area", label: "Selling Area" },
  { key: "stock_stockroom", label: "Stockroom" },
  { key: "stock_bad_order", label: "Bad Order" },
  { key: "stock_bin", label: "BIN" },
];

const CHANNELS = [
  { key: "invoice", label: "Sales Invoice" },
  { key: "truck", label: "Truck / Van" },
];

const to = ref(new Date().toISOString().slice(0, 10));
const from = ref(new Date(Date.now() - 84 * 86400_000).toISOString().slice(0, 10));

const period = computed(() => ({ from: from.value, to: to.value }));

// The ledger call is made with `to` so its Ending Balance panel answers the
// same date the statistics below it cover.
const { data: ledger } = useQuery<Record<string, any>>({
  queryKey: computed(() => ["items", String(props.itemId), "ledger", "panels", to.value]),
  queryFn: () => $api(`/items/${props.itemId}/ledger`, { params: { to: to.value, per_page: 1 } }),
  enabled: computed(() => !!props.itemId),
});

const { data: stats } = useQuery<Record<string, any>>({
  queryKey: computed(() => ["items", String(props.itemId), "sales-statistics", period.value]),
  queryFn: () => $api(`/items/${props.itemId}/sales-statistics`, { params: period.value }),
  enabled: computed(() => !!props.itemId),
});

const { data: offTake } = useQuery<Record<string, any>>({
  queryKey: computed(() => ["items", String(props.itemId), "off-take", period.value]),
  queryFn: () => $api(`/items/${props.itemId}/off-take`, { params: period.value }),
  enabled: computed(() => !!props.itemId),
});

const stock = computed(() => ledger.value?.summary);
const ending = computed(() => ledger.value?.ending_balance);

function channel(key: string) {
  return (
    stats.value?.channels?.[key] ?? {
      sales_qty: 0,
      sales_amount: 0,
      returns_qty: 0,
      returns_amount: 0,
      net_qty: 0,
      net_amount: 0,
    }
  );
}
</script>
