<template>
  <UIFormSection title="Totals & Header Discounts" :default-open="true" :cols="3">
    <TransactionSalesInvoiceDiscounts v-if="isSalesInvoice(form)" :readonly="readonly" />
    <div class="col-span-full border-black/10 grid grid-cols-2 sm:grid-cols-4 gap-4">
      <UIReadOnlyField label="Gross Amount" :value="headerTotals.grossAmount" format="currency" />
      <UIReadOnlyField
        label="Item Amount (after line disc)"
        :value="headerTotals.itemAmount"
        format="currency" />
      <UIReadOnlyField
        label="Header Discount"
        :value="headerTotals.discountAmount"
        format="currency" />
      <UIReadOnlyField label="Net Amount" :value="headerTotals.finalAmount" format="currency" />
      <UIReadOnlyField label="VAT (12%, inclusive)" :value="headerTotals.vat" format="currency" />
      <UIReadOnlyField label="Total Quantity" :value="totalQty" format="integer" />
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
const { readonly, lineItems } = defineProps<{
  readonly?: boolean;
  lineItems: OrderSlipItemPayload[];
}>();

// Header-level discounts exist on SI/CM but NOT order slips. Typed optional so
// the shared computation tolerates their absence (coerced to 0 below).
type HeaderDiscountFields = {
  percent_discount_1?: number;
  percent_discount_2?: number;
  percent_discount_3?: number;
  percent_discount_4?: number;
  percent_discount_5?: number;
  additional_discount?: number;
};

const form = inject<(Partial<OrderSlip> | Partial<SalesInvoice>) & HeaderDiscountFields>("form")!;

const headerTotals = computed(() => {
  const lines = lineItems.map((l) => ({
    amount: Number(l.amount) || 0,
    gross: Number(l.gross) || 0,
  }));
  return calculateHeaderTotals(
    lines,
    Number(form.percent_discount_1) || 0,
    Number(form.percent_discount_2) || 0,
    Number(form.percent_discount_3) || 0,
    Number(form.percent_discount_4) || 0,
    Number(form.percent_discount_5) || 0,
    Number(form.additional_discount) || 0,
  );
});

const totalQty = computed(() => lineItems.reduce((sum, l) => sum + (Number(l.qty) || 0), 0));
</script>
