<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-4 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-baseline gap-3">
        <UIBackButton to="/account-receivables/cheques" />
        <h1 class="font-semibold">Cheque Maturity</h1>
        <span v-if="data" class="text-xs text-black/40">as of {{ formatDate(data.as_of) }}</span>
      </div>
    </header>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 shrink-0">
      <div
        v-for="b in bucketCards"
        :key="b.key"
        class="rounded-xl border border-black/10 bg-white px-4 py-3">
        <div class="text-xs font-medium" :class="b.tone">{{ b.label }}</div>
        <div class="mt-1 text-lg font-semibold tabular-nums">{{ formatCurrency(b.amount) }}</div>
        <div class="text-xs text-black/40">{{ b.count }} cheque{{ b.count === 1 ? "" : "s" }}</div>
      </div>
    </div>

    <div class="mt-4 flex-1 min-h-0 overflow-auto rounded-xl border border-black/10 bg-white">
      <table class="w-full text-sm">
        <thead class="sticky top-0 bg-zinc-50 text-left text-xs text-black/50">
          <tr>
            <th class="px-4 py-2 font-medium">Bucket</th>
            <th class="px-4 py-2 font-medium">Cheque No.</th>
            <th class="px-4 py-2 font-medium">Customer</th>
            <th class="px-4 py-2 font-medium">Bank</th>
            <th class="px-4 py-2 font-medium">Maturity</th>
            <th class="px-4 py-2 font-medium text-right">Amount</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="row in rows"
            :key="row.id"
            class="border-t border-black/5 hover:bg-zinc-50 cursor-pointer"
            @click="navigateTo(`/account-receivables/cheques/${row.id}`)">
            <td class="px-4 py-2">
              <span :class="row.tone" class="text-xs font-medium">{{ row.bucketLabel }}</span>
            </td>
            <td class="px-4 py-2 font-mono text-black/60">{{ row.cheque_no || "—" }}</td>
            <td class="px-4 py-2">{{ row.customer?.name || "—" }}</td>
            <td class="px-4 py-2 text-black/60">{{ row.bank || "—" }}</td>
            <td class="px-4 py-2">{{ formatDate(row.maturity_date) }}</td>
            <td class="px-4 py-2 text-right tabular-nums">{{ formatCurrency(row.amount) }}</td>
          </tr>
          <tr v-if="!rows.length">
            <td colspan="6" class="px-4 py-10 text-center text-black/40">
              No pending postdated cheques.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useQuery } from "@tanstack/vue-query";
import type { Cheque } from "~/composables/api/types/cheque";

useHead({ title: "Cheque Maturity" });

const { formatCurrency, formatDate } = useFormatters();
const { $api } = useNuxtApp();

interface MaturityBucket {
  count: number;
  amount: number;
}
interface MaturityResponse {
  as_of: string;
  summary: Record<string, MaturityBucket>;
  buckets: Record<string, Cheque[]>;
  total: MaturityBucket;
}

const { data } = useQuery({
  queryKey: ["cheques", "maturity"],
  queryFn: () => $api<MaturityResponse>("/cheques/maturity"),
});

const BUCKETS: { key: string; label: string; tone: string }[] = [
  { key: "overdue", label: "Overdue", tone: "text-red-700" },
  { key: "matured", label: "Matured (today)", tone: "text-amber-700" },
  { key: "this_week", label: "This Week", tone: "text-blue-700" },
  { key: "this_month", label: "This Month", tone: "text-indigo-700" },
  { key: "later", label: "Later", tone: "text-black/50" },
];

const bucketCards = computed(() =>
  BUCKETS.map((b) => ({
    ...b,
    count: data.value?.summary?.[b.key]?.count ?? 0,
    amount: data.value?.summary?.[b.key]?.amount ?? 0,
  })),
);

const rows = computed(() =>
  BUCKETS.flatMap((b) =>
    (data.value?.buckets?.[b.key] ?? []).map((c) => ({
      ...c,
      bucketLabel: b.label,
      tone: b.tone,
    })),
  ),
);
</script>
