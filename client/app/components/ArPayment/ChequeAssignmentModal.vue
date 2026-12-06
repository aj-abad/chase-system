<template>
  <UIModal
    v-model:open="open"
    title="Assign Cheques"
    description="Allocate cheques from the register across this collection's invoices. One cheque can cover several invoices, and several can cover one.">
    <div class="space-y-3">
      <div class="flex items-center gap-2">
        <UIInput v-model="search" label="Cheque No." placeholder="Filter..." class="text-sm flex-1" />
        <UICheckbox v-model="anyCustomer" label="Any customer" />
      </div>

      <div class="max-h-80 overflow-y-auto rounded-lg border border-black/10">
        <table class="w-full text-xs">
          <thead class="bg-zinc-50 sticky top-0">
            <tr>
              <th class="th-sm text-left">Cheque</th>
              <th class="th-sm text-left">Invoice</th>
              <th class="th-sm text-right w-[12ch]">Available</th>
              <th class="th-sm text-right w-[14ch]">Assign</th>
              <th class="th-sm w-10" />
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, i) in draft" :key="i" class="border-t border-black/5">
              <td class="px-2 py-1">
                <UISelect
                  v-model="row.cheque_id"
                  sr-only
                  label="Cheque"
                  size="sm"
                  :options="chequeOptions" />
              </td>
              <td class="px-2 py-1">
                <UISelect
                  v-model="row.ar_payment_item_id"
                  sr-only
                  label="Invoice"
                  size="sm"
                  :options="lineOptions" />
              </td>
              <td class="px-3 py-2 text-right tabular-nums text-black/50">
                {{ formatCurrency(availableFor(row)) }}
              </td>
              <td class="px-2 py-1">
                <UINumberInput v-model="row.amount" sr-only label="Amount" :min="0" class="text-right" />
              </td>
              <td class="px-2 py-1 text-center">
                <button
                  class="text-red-700/70 hover:text-red-800 cursor-pointer"
                  aria-label="Remove allocation"
                  @click="draft.splice(i, 1)">
                  <PhTrash class="size-4" />
                </button>
              </td>
            </tr>
            <tr v-if="draft.length === 0">
              <td colspan="5" class="px-3 py-6 text-center text-black/40">
                No allocations yet. Add one to start.
              </td>
            </tr>
          </tbody>
          <tfoot class="bg-zinc-50 border-t border-black/10">
            <tr>
              <td colspan="3" class="th-sm text-right">Assigned</td>
              <td class="px-3 py-2 text-right tabular-nums font-medium">{{ formatCurrency(total) }}</td>
              <td />
            </tr>
          </tfoot>
        </table>
      </div>

      <div class="flex items-center justify-between">
        <UIButton variant="secondary" size="sm" @click="addRow">Add Allocation</UIButton>
        <p v-if="overAssigned.length" class="text-xs text-red-600">
          Over-assigned: {{ overAssigned.join(", ") }}
        </p>
      </div>
    </div>

    <template #footer>
      <UIButton variant="secondary" @click="open = false">Cancel</UIButton>
      <UIButton :disabled="isAssigning" @click="submit">
        {{ isAssigning ? "Saving..." : "Save Assignment" }}
      </UIButton>
    </template>
  </UIModal>
</template>

<script setup lang="ts">
import { PhTrash } from "@phosphor-icons/vue";

/**
 * Legacy's Assign Check screens (ARP002/005/009/011/016) collapsed into one
 * grid. Legacy needed two — many-to-1 and 1-to-many — because each was a
 * fixed-shape form; here an allocation is just a (cheque, invoice, amount) row,
 * so both shapes are the same screen.
 *
 * The over-assignment warning is advisory: the server enforces the same
 * ceilings, and it is the one that knows what other collections already hold.
 */
const props = defineProps<{ paymentId: string | number; lines: Array<Record<string, any>> }>();

const open = defineModel<boolean>("open", { default: false });

const { $api } = useNuxtApp();
const { formatCurrency } = useFormatters();
const { assignCheques, isAssigning } = useArPaymentMutations();

const search = ref("");
const anyCustomer = ref(false);
const debouncedSearch = refDebounced(search, 250);

const { data } = useQuery({
  queryKey: computed(() => [
    "ar-payments",
    String(props.paymentId),
    "assignable-cheques",
    anyCustomer.value,
    debouncedSearch.value,
  ]),
  queryFn: () =>
    $api<{ data: any[]; assignments: any[] }>(`/ar-payments/${props.paymentId}/assignable-cheques`, {
      params: {
        any_customer: anyCustomer.value ? 1 : undefined,
        search: debouncedSearch.value || undefined,
      },
    }),
  enabled: computed(() => open.value && !!props.paymentId),
});

const cheques = computed(() => data.value?.data ?? []);

const chequeOptions = computed(() =>
  cheques.value.map((c: any) => ({
    value: c.id,
    label: `${c.cheque_no} — ${c.bank ?? ""} (${formatCurrency(c.available)})`,
  })),
);

const lineOptions = computed(() =>
  props.lines.map((l: any) => ({
    value: l.id,
    label: `${l.si_number ?? l.si_no} — ${formatCurrency(l.gross_amount)}`,
  })),
);

const draft = ref<Array<Record<string, any>>>([]);

// Seed from what the collection already holds, so opening the screen shows the
// current allocation rather than a blank slate the user might save over.
// Re-seeded on every open, not just on a fresh fetch: an abandoned edit must
// not still be sitting there the next time the screen comes up.
function seed() {
  draft.value = (data.value?.assignments ?? []).map((a: any) => ({
    cheque_id: a.cheque_id,
    ar_payment_item_id: a.ar_payment_item_id,
    amount: Number(a.amount) || 0,
  }));
}

watch(() => data.value?.assignments, seed, { immediate: true });
watch(open, (isOpen) => {
  if (isOpen) seed();
});

function addRow() {
  draft.value.push({
    cheque_id: cheques.value[0]?.id ?? null,
    ar_payment_item_id: props.lines[0]?.id ?? null,
    amount: 0,
  });
}

function availableFor(row: Record<string, any>) {
  return Number(cheques.value.find((c: any) => c.id === row.cheque_id)?.available ?? 0);
}

const total = computed(() =>
  draft.value.reduce((sum, r) => sum + (Number(r.amount) || 0), 0),
);

const overAssigned = computed(() => {
  const byCheque = new Map<number, number>();
  for (const row of draft.value) {
    if (!row.cheque_id) continue;
    byCheque.set(row.cheque_id, (byCheque.get(row.cheque_id) ?? 0) + (Number(row.amount) || 0));
  }
  const names: string[] = [];
  for (const [chequeId, assigned] of byCheque) {
    const cheque = cheques.value.find((c: any) => c.id === chequeId);
    if (cheque && assigned > Number(cheque.available) + 0.01) names.push(cheque.cheque_no);
  }
  return names;
});

async function submit() {
  await assignCheques({
    id: props.paymentId,
    assignments: draft.value
      .filter((r) => r.cheque_id && r.ar_payment_item_id && Number(r.amount) > 0)
      .map((r) => ({
        cheque_id: Number(r.cheque_id),
        ar_payment_item_id: Number(r.ar_payment_item_id),
        amount: Number(r.amount),
      })),
  });
  open.value = false;
}
</script>
