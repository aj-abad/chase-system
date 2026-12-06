<template>
  <UIFormSection title="Cash Breakdown" :default-open="true" :cols="1" content-class="p-0">
    <table class="w-full text-xs">
      <thead class="bg-zinc-50">
        <tr>
          <th class="th-sm">Denomination</th>
          <th class="th-sm text-right w-28">Quantity</th>
          <th class="th-sm text-right w-32">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="d in denominations" :key="d.key" class="border-t border-black/5">
          <td class="td-sm font-medium tabular-nums">{{ d.label }}</td>
          <td class="td-sm text-right tabular-nums">
            <UINumberInput
              :readonly="!isEditing"
              sr-only
              :label="d.label"
              v-model="form[d.key]"
              :min="0"
              class="text-xs! text-right w-24 py-0!" />
          </td>
          <td class="td-sm text-right tabular-nums">
            {{ formatCurrency((Number(form[d.key]) || 0) * d.value) }}
          </td>
        </tr>
        <tr class="border-t border-black/20 bg-zinc-50">
          <td class="td-sm font-medium">Coins</td>
          <td class="td-sm text-right tabular-nums">
            <UINumberInput
              :readonly="!isEditing"
              sr-only
              label="Coins"
              v-model="form.denom_coins"
              :min="0"
              class="text-xs! text-right w-24 py-0!" />
          </td>
          <td class="td-sm text-right tabular-nums">
            {{ formatCurrency(Number(form.denom_coins) || 0) }}
          </td>
        </tr>
        <tr class="border-t border-black/10 bg-zinc-100">
          <td class="td-sm text-right font-medium" colspan="2">Total Cash</td>
          <td class="td-sm text-right tabular-nums font-medium">{{ formatCurrency(denomTotal) }}</td>
        </tr>
      </tbody>
    </table>
  </UIFormSection>
</template>

<script setup lang="ts">
// `form` is the reactive document form provided by the page (not a ref), so it is
// indexed directly. `isEditing` is a ref (auto-unwrapped in the template).
const form = inject<Record<string, any>>("form")!;
const isEditing = inject<Ref<boolean>>("isEditing")!;

const { formatCurrency } = useFormatters();

const denominations = [
  { key: "denom_1000", label: "1,000", value: 1000 },
  { key: "denom_500", label: "500", value: 500 },
  { key: "denom_200", label: "200", value: 200 },
  { key: "denom_100", label: "100", value: 100 },
  { key: "denom_50", label: "50", value: 50 },
  { key: "denom_20", label: "20", value: 20 },
  // 10, 5, 1 are coins — no remittance ever recorded a value for them, so they
  // are folded into the Coins row (denom_coins) below.
];

const denomTotal = computed(() => {
  let total = 0;
  for (const d of denominations) {
    total += (Number(form[d.key]) || 0) * d.value;
  }
  total += Number(form.denom_coins) || 0;
  return Math.round(total * 100) / 100;
});

// The counted breakdown IS the cash on the slip — the backend refuses a slip
// where the two disagree, and no legacy remittance ever had them differ. So the
// breakdown writes the cash amount rather than the cashier typing it twice:
// counting ₱4,500 while the Cash field sat at 0 (two sections apart on the
// form) was what got the save rejected. SME finding 2026-09-19.
watch(denomTotal, (total) => {
  if (isEditing.value && Number(form.cash || 0) !== total) form.cash = total;
});
</script>
