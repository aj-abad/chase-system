<template>
  <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
      <h3>{{ title }}</h3>
      <UIButton v-if="!readonly" @click="addLine" size="sm">
        <template #prepend><PhPlus weight="bold" class="size-3" /></template>
        Add Line
      </UIButton>
    </div>
    <table class="w-full text-xs">
      <thead class="bg-zinc-50 border-b border-black/10 ">
        <tr>
          <th class="th-sm text-right w-10">#</th>
          <th class="th-sm w-[24ch]">Nature</th>
          <th class="th-sm w-[16ch]">Entry Ref</th>
          <th class="th-sm">Remarks</th>
          <th class="th-sm text-right w-[16ch]">Amount (₱)</th>
          <th v-if="!readonly" class="th-sm w-10"></th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(line, index) in lines"
          :key="index"
          class="border-t border-black/5 hover:bg-zinc-50/50">
          <td class="px-3 py-2 text-right text-black/40">{{ index + 1 }}</td>
          <td class="px-3 py-2">
            <UISelect
              v-if="!readonly"
              sr-only
              label="Nature"
              v-model="line.nature_id"
              :options="natureOptions"
              placeholder="Select..." />
            <span v-else>{{ natureLabel(line.nature_id) }}</span>
          </td>
          <td class="px-3 py-2">
            <UIInput
              v-if="!readonly"
              sr-only
              label="Entry Ref"
              v-model="line.entry_ref"
              class="text-xs" />
            <span v-else>{{ line.entry_ref }}</span>
          </td>
          <td class="px-3 py-2">
            <UIInput
              v-if="!readonly"
              sr-only
              label="Remarks"
              v-model="line.remarks"
              class="text-xs"
              placeholder="Remarks..." />
            <span v-else>{{ line.remarks }}</span>
          </td>
          <td class="px-3 py-2 text-right">
            <UINumberInput
              v-if="!readonly"
              sr-only
              label="Amount"
              v-model="line.amount"
              class="text-xs text-right" />
            <span v-else class="tabular-nums">{{ formatCurrency(line.amount) }}</span>
          </td>
          <td v-if="!readonly" class="px-3 py-2 text-center">
            <button
              class="text-black/30 hover:text-red-600 cursor-pointer"
              @click="removeLine(index)">
              <PhTrash class="size-3.5" />
            </button>
          </td>
        </tr>
        <tr v-if="lines.length === 0">
          <td :colspan="readonly ? 5 : 6" class="px-3 py-6 text-center text-black/40">
            None.
          </td>
        </tr>
      </tbody>
      <tfoot class="border-t border-black/10 bg-zinc-50 font-medium">
        <tr>
          <td colspan="4" class="px-3 py-2 text-right">Total</td>
          <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(total) }}</td>
          <td v-if="!readonly"></td>
        </tr>
      </tfoot>
    </table>
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhTrash } from "@phosphor-icons/vue";
import type { VoucherNatureLinePayload } from "~/composables/api/types/voucher";

const { injectKey, title, readonly = false } = defineProps<{
  injectKey: string;
  title: string;
  readonly?: boolean;
}>();

const lines = inject<Ref<VoucherNatureLinePayload[]>>(injectKey)!;

const { formatCurrency } = useFormatters();

const { records: natures } = useLookup("deduction-natures");
const natureOptions = computed(() =>
  natures.value.map((n: any) => ({ value: n.id, label: n.code ?? String(n.id) })),
);
function natureLabel(id: number | null): string {
  if (id == null) return "—";
  const match = natures.value.find((n: any) => n.id === id);
  return match?.code ?? String(id);
}

function addLine() {
  lines.value = [
    ...lines.value,
    { nature_id: null, entry_ref: "", remarks: "", amount: 0 },
  ];
}

function removeLine(index: number) {
  const updated = [...lines.value];
  updated.splice(index, 1);
  lines.value = updated;
}

const total = computed(() =>
  lines.value.reduce((s, l) => s + (Number(l.amount) || 0), 0),
);
</script>
