<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-2">
        <NuxtLink
          to="/accounting/vouchers"
          class="text-sm text-black/40 hover:text-black/60 font-medium">
          Vouchers
        </NuxtLink>
        <span class="text-black/20 text-sm pointer-events-none" aria-hidden="true">/</span>
        <h1 class="font-semibold">Open AP Aging</h1>
        <span v-if="data" class="text-xs text-black/40 ml-2">as of {{ formatDate(data.as_of) }}</span>
      </div>
      <UIButton size="sm" variant="secondary" :disabled="isFetching" @click="() => refetch()">
        <template #prepend><PhArrowClockwise weight="bold" /></template>
        <span class="text-xs">{{ isFetching ? "Refreshing..." : "Refresh" }}</span>
      </UIButton>
    </header>

    <UIScrollArea>
      <p class="text-xs text-black/50 mb-3 max-w-3xl">
        Outstanding payables entered as <strong>OPEN</strong> (not-yet-disbursed) vouchers, aged by
        the earliest vendor-invoice due date and grouped by vendor. Posted vouchers are settled
        disbursements and are excluded.
      </p>

      <!-- Summary -->
      <div class="flex gap-6 mb-4">
        <div>
          <div class="text-xs text-black/40">Total outstanding</div>
          <div class="text-lg font-semibold tabular-nums">
            {{ formatCurrency(data?.totals.total ?? 0) }}
          </div>
        </div>
        <div>
          <div class="text-xs text-black/40">Open vouchers</div>
          <div class="text-lg font-semibold tabular-nums">{{ data?.totals.voucher_count ?? 0 }}</div>
        </div>
        <div>
          <div class="text-xs text-black/40">Vendors</div>
          <div class="text-lg font-semibold tabular-nums">{{ data?.rows.length ?? 0 }}</div>
        </div>
      </div>

      <!-- Aging matrix by vendor -->
      <div class="overflow-auto rounded-lg border border-black/10 mb-6">
        <table class="w-full text-sm">
          <thead class="bg-zinc-50 text-left text-xs text-black/50">
            <tr>
              <th class="px-4 py-2 font-medium">Vendor</th>
              <th class="px-4 py-2 font-medium text-right">0–30</th>
              <th class="px-4 py-2 font-medium text-right">31–60</th>
              <th class="px-4 py-2 font-medium text-right">61–90</th>
              <th class="px-4 py-2 font-medium text-right">90+</th>
              <th class="px-4 py-2 font-medium text-right">Total</th>
              <th class="px-4 py-2 font-medium text-right">Vouchers</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in data?.rows ?? []" :key="r.vendor_id ?? r.vendor" class="border-t border-black/5 hover:bg-zinc-50">
              <td class="px-4 py-2">{{ r.vendor }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ money(r.b0_30) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ money(r.b31_60) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ money(r.b61_90) }}</td>
              <td class="px-4 py-2 text-right tabular-nums" :class="r.b90_plus > 0 ? 'text-red-600' : ''">
                {{ money(r.b90_plus) }}
              </td>
              <td class="px-4 py-2 text-right tabular-nums font-medium">{{ formatCurrency(r.total) }}</td>
              <td class="px-4 py-2 text-right tabular-nums text-black/50">{{ r.voucher_count }}</td>
            </tr>
            <tr v-if="!data?.rows.length">
              <td colspan="7" class="px-4 py-10 text-center text-black/40">No open payables.</td>
            </tr>
          </tbody>
          <tfoot v-if="data?.rows.length" class="border-t-2 border-black/10 bg-zinc-50/60 font-medium">
            <tr>
              <td class="px-4 py-2">Total</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ money(data.totals.b0_30) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ money(data.totals.b31_60) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ money(data.totals.b61_90) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ money(data.totals.b90_plus) }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ formatCurrency(data.totals.total) }}</td>
              <td class="px-4 py-2 text-right tabular-nums text-black/50">{{ data.totals.voucher_count }}</td>
            </tr>
          </tfoot>
        </table>
      </div>

      <!-- Detail: the open vouchers behind the aging -->
      <h2 class="text-sm font-semibold mb-2">Open vouchers</h2>
      <div class="overflow-auto rounded-lg border border-black/10 mb-8">
        <table class="w-full text-sm">
          <thead class="bg-zinc-50 text-left text-xs text-black/50">
            <tr>
              <th class="px-4 py-2 font-medium">Voucher</th>
              <th class="px-4 py-2 font-medium">Vendor</th>
              <th class="px-4 py-2 font-medium">Date</th>
              <th class="px-4 py-2 font-medium">Due</th>
              <th class="px-4 py-2 font-medium text-right">Days</th>
              <th class="px-4 py-2 font-medium">Bucket</th>
              <th class="px-4 py-2 font-medium text-right">Amount</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="d in data?.details ?? []"
              :key="d.id"
              class="border-t border-black/5 hover:bg-zinc-50 cursor-pointer"
              @click="navigateTo(`/accounting/vouchers/${d.id}`)">
              <td class="px-4 py-2 font-mono">{{ d.voucher_code }}</td>
              <td class="px-4 py-2">{{ d.vendor }}</td>
              <td class="px-4 py-2 text-black/60">{{ formatDate(d.date) }}</td>
              <td class="px-4 py-2 text-black/60">{{ d.due_date ? formatDate(d.due_date) : "—" }}</td>
              <td class="px-4 py-2 text-right tabular-nums">{{ d.days }}</td>
              <td class="px-4 py-2">
                <span class="text-xs px-1.5 py-0.5 rounded" :class="bucketClass(d.bucket)">
                  {{ bucketLabel(d.bucket) }}
                </span>
              </td>
              <td class="px-4 py-2 text-right tabular-nums font-medium">{{ formatCurrency(d.amount) }}</td>
            </tr>
            <tr v-if="!data?.details.length">
              <td colspan="7" class="px-4 py-10 text-center text-black/40">No open vouchers.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhArrowClockwise } from "@phosphor-icons/vue";
import { useQuery } from "@tanstack/vue-query";

interface AgingRow {
  vendor_id: number | null;
  vendor: string;
  b0_30: number;
  b31_60: number;
  b61_90: number;
  b90_plus: number;
  total: number;
  voucher_count: number;
}
interface AgingDetail {
  id: number;
  voucher_code: string | number;
  vendor: string;
  date: string | null;
  due_date: string | null;
  days: number;
  bucket: string;
  amount: number;
}
interface OpenApResponse {
  as_of: string;
  buckets: string[];
  rows: AgingRow[];
  details: AgingDetail[];
  totals: Omit<AgingRow, "vendor_id" | "vendor">;
}

const { $api } = useNuxtApp();
const { formatCurrency, formatDate } = useFormatters();

const { data, isFetching, refetch } = useQuery<OpenApResponse>({
  queryKey: ["vouchers", "open-ap"],
  queryFn: () => $api("/vouchers/open-ap"),
});

// Blank zeros so the matrix reads cleanly (mirrors the legacy aging print).
const money = (n: number) => (n ? formatCurrency(n) : "");

const bucketLabel = (b: string) =>
  ({ b0_30: "0–30", b31_60: "31–60", b61_90: "61–90", b90_plus: "90+" })[b] ?? b;

const bucketClass = (b: string) =>
  ({
    b0_30: "bg-emerald-50 text-emerald-700",
    b31_60: "bg-amber-50 text-amber-700",
    b61_90: "bg-orange-50 text-orange-700",
    b90_plus: "bg-red-50 text-red-700",
  })[b] ?? "bg-zinc-100 text-black/60";
</script>
