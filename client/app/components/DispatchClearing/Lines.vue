<template>
  <UIFormSection title="Reconciliation" :default-open="true" :cols="1">
    <div class="col-span-full overflow-hidden rounded-xl border border-black/10">
      <table class="w-full text-xs">
        <thead class="bg-zinc-50 text-black/60">
          <tr>
            <th class="px-3 py-2 text-left font-medium">SI #</th>
            <th class="px-3 py-2 text-left font-medium">Customer</th>
            <th class="px-3 py-2 text-center font-medium">A/R</th>
            <th class="px-3 py-2 text-right font-medium">Gross</th>
            <th class="px-3 py-2 text-right font-medium">Cash</th>
            <th class="px-3 py-2 text-right font-medium">Cheque</th>
            <th class="px-3 py-2 text-right font-medium">CM</th>
            <th class="px-3 py-2 text-right font-medium">CN</th>
            <th class="px-3 py-2 text-right font-medium">Unassigned</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(line, i) in lines"
            :key="line.id ?? i"
            class="border-t border-black/5"
            :class="line.ar_type === '1' ? 'bg-amber-50/40' : ''">
            <td class="px-3 py-2 font-mono">{{ line.si_number ?? "—" }}</td>
            <td class="px-3 py-2">
              <div class="max-w-[28ch] truncate">{{ line.company || line.customer_code || "—" }}</div>
            </td>
            <td class="px-3 py-2 text-center">
              <!-- While OPEN the tag is the officer's to move: the fill settles
                   invoices in order until the RS runs out, but which invoice
                   carries a shortfall is their call. -->
              <button
                v-if="canTag && line.id"
                type="button"
                class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium transition"
                :class="line.ar_type === '1' ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : 'bg-zinc-100 text-black/50 hover:bg-zinc-200'"
                :disabled="isTaggingAr"
                :title="line.ar_type === '1' ? 'Settle this invoice from the RS' : 'Tag this invoice as A/R'"
                @click="toggleAr(line)">
                {{ line.ar_type === '1' ? 'A/R' : 'Settled' }}
              </button>
              <span
                v-else-if="line.ar_type === '1'"
                class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-900">
                A/R
              </span>
              <span v-else class="text-black/20">—</span>
            </td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(line.gross_amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(line.cash_amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(line.check_amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(line.cm_amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">
              <div>{{ money(line.cn_amount) }}</div>
              <!-- The credit notes behind the figure, each releasable while OPEN. -->
              <div v-for="app in line.credit_notes ?? []" :key="app.id" class="mt-0.5 flex items-center justify-end gap-1 text-[10px] text-black/50">
                <span class="font-mono">CN# {{ app.credit_note?.legacy_doc_no ?? app.credit_note_id }}</span>
                <span class="tabular-nums">{{ money(app.amount) }}</span>
                <button
                  v-if="canTag && line.id"
                  type="button"
                  class="rounded px-1 text-black/40 hover:bg-zinc-100 hover:text-black/70"
                  title="Release this credit note"
                  :disabled="isUnapplyingCn"
                  @click="releaseCn(line, app.id)">
                  ×
                </button>
              </div>
              <button
                v-if="canTag && line.id"
                type="button"
                class="mt-0.5 text-[10px] text-blue-700 underline underline-offset-2 hover:text-blue-900"
                @click="openCn(line)">
                Apply CN
              </button>
            </td>
            <td
              class="px-3 py-2 text-right tabular-nums"
              :class="Number(line.unassigned_amount) > 0 ? 'font-medium text-amber-700' : ''">
              {{ money(line.unassigned_amount) }}
            </td>
          </tr>
          <tr v-if="lines.length === 0">
            <td colspan="9" class="px-3 py-6 text-center text-black/40">
              No reconciliation lines. They are filled automatically from the WRR and its remittance slip.
            </td>
          </tr>
        </tbody>
        <tfoot v-if="lines.length" class="border-t border-black/10 bg-zinc-50/60 font-medium">
          <tr>
            <td class="px-3 py-2" colspan="3">Total</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(totals.gross) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(totals.cash) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(totals.check) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(totals.cm) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(totals.cn) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ money(totals.unassigned) }}</td>
          </tr>
        </tfoot>
      </table>
    </div>

    <DispatchClearingCreditNoteModal
      v-if="doc"
      v-model:open="cnOpen"
      :clearing-id="doc.id"
      :line="cnLine" />
  </UIFormSection>
</template>

<script setup lang="ts">
import type { DispatchClearing, DispatchClearingLine } from "~/composables/api/types/dispatch-clearing";

const doc = inject<Ref<DispatchClearing | undefined>>("doc")!;
const { formatCurrency } = useFormatters();

const lines = computed<DispatchClearingLine[]>(() => doc.value?.items ?? []);

const money = (v: unknown) => formatCurrency(Number(v ?? 0));

const { tagAr, isTaggingAr, unapplyCn, isUnapplyingCn } = useDispatchClearingMutations();
const canTag = computed(() => doc.value?.status === "OPEN");
async function toggleAr(line: DispatchClearingLine) {
  if (!doc.value || !line.id) return;
  await tagAr({ id: doc.value.id, lineId: line.id, ar: line.ar_type !== "1" });
}

const cnOpen = ref(false);
const cnLine = ref<DispatchClearingLine | null>(null);
function openCn(line: DispatchClearingLine) {
  cnLine.value = line;
  cnOpen.value = true;
}
async function releaseCn(line: DispatchClearingLine, applicationId: number) {
  if (!doc.value || !line.id) return;
  await unapplyCn({ id: doc.value.id, lineId: line.id, applicationId });
}

const totals = computed(() => {
  const sum = (key: keyof DispatchClearingLine) =>
    lines.value.reduce((acc, l) => acc + Number(l[key] ?? 0), 0);
  return {
    gross: sum("gross_amount"),
    cash: sum("cash_amount"),
    check: sum("check_amount"),
    cm: sum("cm_amount"),
    cn: sum("cn_amount"),
    unassigned: sum("unassigned_amount"),
  };
});
</script>
