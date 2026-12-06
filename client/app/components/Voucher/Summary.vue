<template>
  <UIFormSection title="Payable Summary" :default-open="true" :cols="3">
    <div class="col-span-full grid grid-cols-2 sm:grid-cols-5 gap-4">
      <UIReadOnlyField label="Invoice Amount" :value="invoiceAmount" format="currency" />
      <UIReadOnlyField label="− Deductions" :value="deductionTotal" format="currency" />
      <UIReadOnlyField label="+ Adjustments" :value="adjustmentTotal" format="currency" />
      <UIReadOnlyField label="− EWT" :value="ewtAmount" format="currency" />
      <UIReadOnlyField label="Net Payable" :value="netPayable" format="currency" />
    </div>
    <p class="col-span-full text-xs text-black/40">
      Net payable = invoice − deductions + adjustments − EWT. EWT is computed
      server-side. The server recomputes and writes these on save/post.
    </p>
  </UIFormSection>
</template>

<script setup lang="ts">
import type { Voucher, VoucherNatureLinePayload } from "~/composables/api/types/voucher";

const form = inject<Partial<Voucher>>("form")!;
const deductions = inject<Ref<VoucherNatureLinePayload[]>>("deductions")!;
const adjustments = inject<Ref<VoucherNatureLinePayload[]>>("adjustments")!;

const sum = (lines: VoucherNatureLinePayload[]) =>
  lines.reduce((s, l) => s + (Number(l.amount) || 0), 0);

const invoiceAmount = computed(() => Number(form.invoice_amount) || 0);
const ewtAmount = computed(() => Number(form.ewt_amount) || 0);
const deductionTotal = computed(() => sum(deductions.value));
const adjustmentTotal = computed(() => sum(adjustments.value));
const netPayable = computed(
  () => invoiceAmount.value - deductionTotal.value + adjustmentTotal.value - ewtAmount.value,
);
</script>
