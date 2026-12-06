<template>
  <UIFormSection title="Document Info" :default-open="true" :cols="3">
    <SharedSelectCustomer v-model="form.customer_id" :readonly="readonly" />
    <SharedSelectSalesman v-model="form.salesman_id" :readonly="readonly" />
    <UIDatePicker label="Date" v-model="form.os_date" :readonly="readonly" />
    <UIDatePicker label="Delivery Date" v-model="form.delivery_date" :readonly="readonly" />
    <div>
      <UINumberInput label="Terms (days)" v-model="form.terms" :min="0" :readonly="readonly" />
      <p v-if="dueDateHint" class="mt-1 text-xs text-black/50">Due date: {{ dueDateHint }}</p>
    </div>
    <UIInput label="Reference No." v-model="form.ref_no" :readonly="readonly" />
    <UIDatePicker
      v-if="doc && 'ref_date' in form"
      label="Reference Date"
      v-model="form.ref_date"
      :readonly="readonly" />
    <SharedSelectLocation v-model="form.location" :readonly="readonly" />
    <SharedSelectPayType v-if="form.pay_type" v-model="form.pay_type" :readonly="readonly" />
    <div class="col-span-full">
      <UITextarea label="Remarks" v-model="form.remarks" :readonly="readonly" />
      <p
        v-if="doc?.doc_status_name === 'CANCELLED'"
        class="mt-2 rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
        <span v-if="!!cancelledReason">
          <span class="text-black/60">Cancellation Reason:</span> {{ cancelledReason }}
        </span>
        <span v-else> No cancellation reason provided. </span>
      </p>
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
import { addDays, format, parseISO } from "date-fns";
const props = defineProps<{
  readonly?: boolean;
}>();

const doc = inject<Ref<OrderSlip | SalesInvoice | undefined>>("doc")!;
const form = inject<Partial<OrderSlip> | Partial<SalesInvoice>>("form")!;
const cancelledReason = computed(() => {
  const d = doc.value;
  return d && "cancelled_reason" in d ? d.cancelled_reason : null;
});

const dueDateHint = computed(() => {
  const osDate = form.os_date;
  const terms = Number(form.terms) || 0;
  if (!osDate || terms <= 0) return null;
  return format(addDays(parseISO(osDate), terms), "MMM d, yyyy");
});
</script>
