<template>
  <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
      <h3>Credit Lines</h3>
      <UIButton v-if="!readonly" @click="addLine" size="sm">
        <template #prepend><PhPlus weight="bold" class="size-3" /></template>
        Add Line
      </UIButton>
    </div>
    <table class="w-full text-xs">
      <thead class="bg-zinc-50 border-b border-black/10 ">
        <tr>
          <th class="th-sm text-right w-10">#</th>
          <th class="th-sm w-[16ch]">Credit Date</th>
          <th class="th-sm">Description</th>
          <th class="th-sm text-right w-[18ch]">Amount (₱)</th>
          <th v-if="!readonly" class="th-sm w-10"></th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(line, index) in lineItems"
          :key="index"
          class="border-t border-black/5 hover:bg-zinc-50/50">
          <td class="px-3 py-2 text-right text-black/40">{{ index + 1 }}</td>
          <td class="px-3 py-2">
            <UIDatePicker
              v-if="!readonly"
              sr-only
              label="Credit date"
              v-model="line.credit_date" />
            <span v-else>{{ formatDate(line.credit_date) }}</span>
          </td>
          <td class="px-3 py-2">
            <UIInput
              v-if="!readonly"
              sr-only
              label="Description"
              v-model="line.description"
              class="text-xs"
              placeholder="Description..." />
            <span v-else>{{ line.description }}</span>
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
        <tr v-if="lineItems.length === 0">
          <td :colspan="readonly ? 4 : 5" class="px-3 py-6 text-center text-black/40">
            No credit lines.
          </td>
        </tr>
      </tbody>
      <tfoot class="border-t border-black/10 bg-zinc-50 font-medium">
        <tr>
          <td colspan="3" class="px-3 py-2 text-right">Total</td>
          <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(total) }}</td>
          <td v-if="!readonly"></td>
        </tr>
      </tfoot>
    </table>
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhTrash } from "@phosphor-icons/vue";
import type { CreditNoteItemPayload } from "~/composables/api/types/credit-note";

const { readonly = false } = defineProps<{ readonly?: boolean }>();

const lineItems = inject<Ref<CreditNoteItemPayload[]>>("lineItems")!;
const form = inject<Record<string, any>>("form")!;

const { formatCurrency, formatDate } = useFormatters();

const total = computed(() =>
  lineItems.value.reduce((sum, l) => sum + (Number(l.amount) || 0), 0),
);

function addLine() {
  lineItems.value = [
    ...lineItems.value,
    {
      credit_date: (form.credit_date as string) ?? new Date().toISOString().slice(0, 10),
      description: "",
      amount: 0,
    },
  ];
}

function removeLine(index: number) {
  const updated = [...lineItems.value];
  updated.splice(index, 1);
  lineItems.value = updated;
}
</script>
