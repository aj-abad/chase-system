<template>
  <UIModal
    v-model:open="openModel"
    :title="`Apply credit note — SI ${line?.si_number ?? ''}`"
    confirm-label="Apply"
    :loading="isApplying"
    :confirm-disabled="!selected || amount <= 0"
    @confirm="apply">
    <div class="space-y-3">
      <p class="text-sm text-black/60">
        {{ line?.company ?? line?.customer_code }} — the invoice still owes
        <b class="tabular-nums">{{ formatCurrency(remaining) }}</b>.
        A credit note comes off the invoice before the remittance is applied.
      </p>

      <div v-if="isLoading" class="py-6 text-center text-sm text-black/40">Loading credit notes…</div>
      <div v-else-if="notes.length === 0" class="py-6 text-center text-sm text-black/40">
        This customer has no posted credit note with a balance left.
      </div>
      <div v-else class="max-h-64 overflow-y-auto rounded-lg border border-black/10">
        <table class="w-full text-xs">
          <thead class="bg-zinc-50 text-black/60">
            <tr>
              <th class="px-3 py-2 text-left font-medium">CN No.</th>
              <th class="px-3 py-2 text-left font-medium">Date</th>
              <th class="px-3 py-2 text-right font-medium">Amount</th>
              <th class="px-3 py-2 text-right font-medium">Available</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="cn in notes"
              :key="cn.id"
              class="cursor-pointer border-t border-black/5 hover:bg-zinc-50"
              :class="selected?.id === cn.id ? 'bg-blue-50' : ''"
              @click="choose(cn)">
              <td class="px-3 py-2 font-mono">{{ cn.doc_no }}</td>
              <td class="px-3 py-2">{{ cn.credit_date ?? "—" }}</td>
              <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(cn.total_amount) }}</td>
              <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(cn.available) }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <UINumberInput
        v-if="selected"
        v-model="amount"
        label="Amount to apply (₱)"
        :min="0.01"
        :max="cap"
        step="0.01" />
      <p v-if="selected" class="text-xs text-black/50">
        Up to {{ formatCurrency(cap) }} — the lesser of the note's balance and the invoice's remainder.
      </p>
      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
    </div>
  </UIModal>
</template>

<script setup lang="ts">
import { useQuery } from "@tanstack/vue-query";
import type { DispatchClearingLine } from "~/composables/api/types/dispatch-clearing";

interface ApplicableCn {
  id: number;
  doc_no: string;
  credit_date: string | null;
  total_amount: number;
  applied: number;
  available: number;
  applied_here: number;
}

const props = defineProps<{ clearingId: number; line: DispatchClearingLine | null }>();
const openModel = defineModel<boolean>("open", { default: false });

const { $api } = useNuxtApp();
const { formatCurrency } = useFormatters();
const { applyCn, isApplyingCn: isApplying } = useDispatchClearingMutations();

const remaining = computed(() => {
  const l = props.line;
  if (!l) return 0;
  return Math.round(((Number(l.gross_amount) || 0) - (Number(l.cm_amount) || 0) - (Number(l.cn_amount) || 0)) * 100) / 100;
});

const { data, isLoading } = useQuery<{ data: ApplicableCn[] }>({
  queryKey: computed(() => ["dispatch-clearings", String(props.clearingId), "applicable-cns", props.line?.id ?? 0]),
  queryFn: () => $api(`/dispatch-clearings/${props.clearingId}/lines/${props.line!.id}/applicable-cns`),
  enabled: computed(() => openModel.value && !!props.line?.id),
});
// Notes with nothing left are listed only because some of it sits on this
// line already; they cannot take more.
const notes = computed(() => (data.value?.data ?? []).filter((cn) => cn.available > 0));

const selected = ref<ApplicableCn | null>(null);
const amount = ref(0);
const error = ref("");
const cap = computed(() => (selected.value ? Math.min(selected.value.available, remaining.value) : 0));

function choose(cn: ApplicableCn) {
  selected.value = cn;
  amount.value = Math.min(cn.available, remaining.value);
  error.value = "";
}

watch(
  openModel,
  (open) => {
    if (open) {
      selected.value = null;
      amount.value = 0;
      error.value = "";
    }
  },
);

async function apply() {
  if (!selected.value || !props.line?.id) return;
  error.value = "";
  try {
    await applyCn({ id: props.clearingId, lineId: props.line.id, creditNoteId: selected.value.id, amount: amount.value });
    openModel.value = false;
  } catch (e: any) {
    error.value = e?.data?.message || e?.message || "Could not apply the credit note.";
  }
}
</script>
