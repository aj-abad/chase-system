<template>
  <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
      <h3>Vendor Invoices</h3>
      <UIButton v-if="!readonly" @click="addLine" size="sm">
        <template #prepend><PhPlus weight="bold" class="size-3" /></template>
        Add Invoice
      </UIButton>
    </div>
    <table class="w-full text-xs">
      <thead class="bg-zinc-50 border-b border-black/10 ">
        <tr>
          <th class="th-sm text-right w-10">#</th>
          <th class="th-sm w-[18ch]">Invoice No.</th>
          <th class="th-sm w-[15ch]">Invoice Date</th>
          <th class="th-sm w-[15ch]">Due Date</th>
          <th class="th-sm text-right w-[14ch]">Amount (₱)</th>
          <th class="th-sm text-right w-[18ch]">Net Amount (₱)</th>
          <th class="th-sm text-center w-[7ch]">EWT</th>
          <th class="th-sm text-right w-[12ch]">EWT Amt</th>
          <th v-if="!readonly" class="th-sm w-10"></th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(line, index) in invoices"
          :key="index"
          class="border-t border-black/5 hover:bg-zinc-50/50">
          <td class="px-3 py-2 text-right text-black/40">{{ index + 1 }}</td>
          <td class="px-3 py-2">
            <UIInput
              v-if="!readonly"
              sr-only
              label="Invoice No."
              v-model="line.invoice_no"
              class="text-xs"
              placeholder="Invoice no..." />
            <span v-else>{{ line.invoice_no || "—" }}</span>
          </td>
          <td class="px-3 py-2">
            <UIDatePicker v-if="!readonly" sr-only label="Invoice Date" v-model="line.invoice_date" />
            <span v-else>{{ line.invoice_date || "—" }}</span>
          </td>
          <td class="px-3 py-2">
            <UIDatePicker v-if="!readonly" sr-only label="Due Date" v-model="line.due_date" />
            <span v-else>{{ line.due_date || "—" }}</span>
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
          <td class="px-3 py-2 text-right">
            <UINumberInput
              v-if="!readonly"
              sr-only
              label="Net Amount"
              v-model="line.net_amount"
              class="text-xs text-right" />
            <span v-else class="tabular-nums">{{ formatCurrency(line.net_amount) }}</span>
          </td>
          <td class="px-3 py-2 text-center">
            <UICheckbox
              :model-value="line.is_ewt === 'Y'"
              :disabled="readonly"
              sr-only
              label="EWT"
              @update:model-value="(v: boolean) => (line.is_ewt = v ? 'Y' : 'N')" />
          </td>
          <td class="px-3 py-2 text-right tabular-nums text-black/60">
            {{ formatCurrency(line.ewt_amount) }}
          </td>
          <td v-if="!readonly" class="px-3 py-2 text-center">
            <button
              class="text-black/30 hover:text-red-600 cursor-pointer"
              @click="removeLine(index)">
              <PhTrash class="size-3.5" />
            </button>
          </td>
        </tr>
        <tr v-if="invoices.length === 0">
          <td :colspan="readonly ? 8 : 9" class="px-3 py-6 text-center text-black/40">
            No vendor invoices.
          </td>
        </tr>
      </tbody>
      <tfoot class="border-t border-black/10 bg-zinc-50 font-medium">
        <tr>
          <td colspan="4" class="px-3 py-2 text-right">Totals</td>
          <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(totalAmount) }}</td>
          <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(totalNet) }}</td>
          <td></td>
          <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(totalEwt) }}</td>
          <td v-if="!readonly"></td>
        </tr>
      </tfoot>
    </table>
    <p class="px-4 py-2 text-xs text-black/40">
      Tick EWT to withhold 1% on the VAT-exclusive base; the server computes the EWT amount on save.
    </p>
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhTrash } from "@phosphor-icons/vue";
import type { VoucherInvoiceLinePayload } from "~/composables/api/types/voucher";

const { readonly = false } = defineProps<{ readonly?: boolean }>();

const invoices = inject<Ref<VoucherInvoiceLinePayload[]>>("invoices")!;

const { formatCurrency } = useFormatters();

function addLine() {
  invoices.value = [
    ...invoices.value,
    {
      invoice_no: "",
      invoice_date: null,
      due_date: null,
      amount: 0,
      net_amount: 0,
      is_ewt: "N",
      ewt_amount: 0,
    },
  ];
}

function removeLine(index: number) {
  const updated = [...invoices.value];
  updated.splice(index, 1);
  invoices.value = updated;
}

const sum = (key: keyof VoucherInvoiceLinePayload) =>
  invoices.value.reduce((s, l) => s + (Number(l[key]) || 0), 0);
const totalAmount = computed(() => sum("amount"));
const totalNet = computed(() => sum("net_amount"));
const totalEwt = computed(() => sum("ewt_amount"));
</script>
