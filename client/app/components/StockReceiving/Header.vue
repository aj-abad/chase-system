<template>
  <UIFormSection title="Receiving Info" :default-open="true" :cols="3">
    <SharedSelectSupplier v-model="form.supplier_id" :readonly="readonly" />
    <SharedSelectLocation v-model="form.location" :readonly="readonly" />
    <UIDatePicker label="RR Date" v-model="form.rr_date" :readonly="readonly" />
    <UINumberInput label="P.O. Number" v-model="form.po_number" :readonly="readonly" />
    <UINumberInput label="Terms (days)" v-model="form.terms" :min="0" :readonly="readonly" />
    <UIInput label="Reference No." v-model="form.ref_no" :readonly="readonly" />
    <UIInput label="Doc Type" v-model="form.doc_type" :readonly="readonly" />
    <UIInput label="VAT Type" v-model="form.vat_type" :readonly="readonly" />
    <div class="col-span-full">
      <UITextarea label="Remarks" v-model="form.remarks" :readonly="readonly" />
      <p
        v-if="doc?.doc_status_name === 'CANCELLED'"
        class="mt-2 rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
        <span v-if="!!doc?.cancelled_reason">
          <span class="text-black/60">Cancellation Reason:</span> {{ doc.cancelled_reason }}
        </span>
        <span v-else> No cancellation reason provided. </span>
      </p>
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
import type { StockReceivingPayload } from "~/composables/api/types/stock-receiving";

defineProps<{ readonly?: boolean }>();

const doc = inject<Ref<any | undefined>>("doc")!;
const form = inject<Partial<StockReceivingPayload>>("form")!;
</script>
