<template>
  <UIFormSection title="Document Info" :default-open="true" :cols="3">
    <SharedSelectSupplier v-model="form.supplier_id" :readonly="readonly" />
    <SharedSelectLocation v-model="form.location" :readonly="readonly" />
    <UIDatePicker label="Date" v-model="form.doc_date" :readonly="readonly" />
    <UIDatePicker label="Delivery Date" v-model="form.delivery_date" :readonly="readonly" />
    <UINumberInput label="Terms (days)" v-model="form.terms" :min="0" :readonly="readonly" />
    <UIInput label="Payment Terms" v-model="form.payment_terms" :readonly="readonly" />
    <UIInput label="Reference No." v-model="form.ref_no" :readonly="readonly" />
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
import type { PurchaseOrderPayload } from "~/composables/api/types/purchase-order";

defineProps<{ readonly?: boolean }>();

const doc = inject<Ref<any | undefined>>("doc")!;
const form = inject<Partial<PurchaseOrderPayload> & { ref_no?: string }>("form")!;
</script>
