<template>
  <UIFormSection title="Cash Deposit Entry" :default-open="true" :cols="1" content-class="p-0">
    <table class="w-full text-xs">
      <thead class="bg-zinc-50">
        <tr>
          <th class="th-sm">Denomination</th>
          <th class="th-sm text-right w-28">Quantity</th>
          <th class="th-sm text-right w-32">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="d in DENOMINATIONS" :key="d.key" class="border-t border-black/5">
          <td class="td-sm font-medium tabular-nums">{{ d.label }}</td>
          <td class="td-sm text-right tabular-nums">
            <UINumberInput
              v-model="model[d.key]"
              :readonly="readonly"
              sr-only
              :label="d.label"
              :min="0"
              class="text-xs! text-right w-24 py-0!" />
          </td>
          <td class="td-sm text-right tabular-nums">
            {{ formatCurrency((Number(model[d.key]) || 0) * d.value) }}
          </td>
        </tr>
        <tr class="border-t border-black/20 bg-zinc-50">
          <td class="td-sm font-medium">Coins</td>
          <td class="td-sm text-right tabular-nums">
            <UINumberInput
              v-model="model.denom_coins"
              :readonly="readonly"
              sr-only
              label="Coins"
              :min="0"
              class="text-xs! text-right w-24 py-0!" />
          </td>
          <td class="td-sm text-right tabular-nums">
            {{ formatCurrency(Number(model.denom_coins) || 0) }}
          </td>
        </tr>
        <tr class="border-t border-black/10 bg-zinc-100">
          <td class="td-sm text-right font-medium" colspan="2">Counted</td>
          <td class="td-sm text-right tabular-nums" :class="mismatch ? 'text-red-600' : ''">
            {{ formatCurrency(total) }}
          </td>
        </tr>
      </tbody>
    </table>

    <div v-if="!readonly" class="flex items-center justify-between gap-3 px-4 py-3">
      <p v-if="mismatch" class="text-xs text-red-600">
        Counted {{ formatCurrency(total) }} against a deposit of {{ formatCurrency(amount) }}.
      </p>
      <p v-else-if="counted" class="text-xs text-emerald-700">The count agrees with the deposit.</p>
      <p v-else class="text-xs text-black/40">
        Optional — a slip can be banked without counting the bundle.
      </p>
      <UIButton variant="secondary" size="sm" @click="accept">Accept Count</UIButton>
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
/**
 * The Cash Deposit Entry note count (legacy TPRX026). Separate from the
 * remittance slip's own breakdown: a deposit merges several slips, and what
 * goes to the teller is the bundle, not the slips.
 *
 * Counting is optional — legacy let a slip be banked without it — but once
 * counted the total has to equal the deposit, and the server refuses it
 * otherwise. `Accept Count` is legacy's `&Accept`: it sets the deposit amount
 * from the count, which is the direction the cashier actually works in.
 */
const props = defineProps<{ amount: number; readonly?: boolean }>();
const emit = defineEmits<{ accept: [total: number] }>();

const model = defineModel<Record<string, any>>({ required: true });

const { formatCurrency } = useFormatters();

// 10 / 5 / 1 are folded into Coins, as the remittance breakdown does — no
// legacy record ever carried a value for them.
const DENOMINATIONS = [
  { key: "denom_1000", label: "1,000", value: 1000 },
  { key: "denom_500", label: "500", value: 500 },
  { key: "denom_200", label: "200", value: 200 },
  { key: "denom_100", label: "100", value: 100 },
  { key: "denom_50", label: "50", value: 50 },
  { key: "denom_20", label: "20", value: 20 },
];

const total = computed(() => {
  let sum = 0;
  for (const d of DENOMINATIONS) sum += (Number(model.value[d.key]) || 0) * d.value;
  sum += Number(model.value.denom_coins) || 0;
  return Math.round(sum * 100) / 100;
});

const counted = computed(() => total.value > 0);
const mismatch = computed(() => counted.value && total.value !== Math.round(props.amount * 100) / 100);

function accept() {
  emit("accept", total.value);
}
</script>
