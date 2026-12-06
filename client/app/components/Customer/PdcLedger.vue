<template>
  <div class="px-2 pb-4 flex flex-col">
    <p class="mb-3 text-sm text-black/60 shrink-0">
      Outstanding PDC exposure:
      <strong class="font-medium text-black/80 tabular-nums">{{ formatCurrency(pdcBalance) }}</strong>
    </p>

    <div class="overflow-auto rounded-lg border border-black/10">
      <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs text-black/50">
          <tr>
            <th class="px-4 py-2 font-medium">Date</th>
            <th class="px-4 py-2 font-medium">Cheque No.</th>
            <th class="px-4 py-2 font-medium">Particulars</th>
            <th class="px-4 py-2 font-medium text-right">Debit</th>
            <th class="px-4 py-2 font-medium text-right">Credit</th>
            <th class="px-4 py-2 font-medium text-right">Balance</th>
            <th class="px-4 py-2 font-medium">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(r, i) in rows"
            :key="i"
            class="border-t border-black/5 hover:bg-zinc-50 cursor-pointer"
            @click="navigateTo(`/account-receivables/cheques/${r.cheque_id}`)">
            <td class="px-4 py-2">{{ formatDate(r.date) }}</td>
            <td class="px-4 py-2 font-mono text-black/60">{{ r.cheque_no || "—" }}</td>
            <td class="px-4 py-2">{{ r.particulars }}</td>
            <td class="px-4 py-2 text-right tabular-nums">{{ r.debit ? formatCurrency(r.debit) : "" }}</td>
            <td class="px-4 py-2 text-right tabular-nums">{{ r.credit ? formatCurrency(r.credit) : "" }}</td>
            <td class="px-4 py-2 text-right tabular-nums font-medium">{{ formatCurrency(r.balance) }}</td>
            <td class="px-4 py-2 text-xs">{{ r.status }}</td>
          </tr>
          <tr v-if="!rows.length">
            <td colspan="7" class="px-4 py-10 text-center text-black/40">No cheques on record for this customer.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useQuery } from "@tanstack/vue-query";

const props = defineProps<{ customerId: string | number }>();
const { $api } = useNuxtApp();
const { formatCurrency, formatDate } = useFormatters();

const { data } = useQuery<Record<string, any>>({
  queryKey: computed(() => ["cheques", "pdc-ledger", String(props.customerId)]),
  queryFn: () => $api(`/cheques/pdc-ledger?customer_id=${props.customerId}`),
  enabled: computed(() => !!props.customerId),
});

const rows = computed(() => data.value?.rows ?? []);
const pdcBalance = computed(() => Number(data.value?.pdc_balance ?? 0));
</script>
