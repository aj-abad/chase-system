<template>
  <UIFormSection title="Document Info" :default-open="true" :cols="3">
    <UISearchableSelect
      label="Supplier (goods owner)"
      v-model="form.supplier_code"
      :options="supplierOptions"
      placeholder="Select supplier..."
      :readonly="readonly"
      async
      v-model:search-term="supplierSearch"
      :is-searching="isSearchingSuppliers"
      :selected-label="selectedSupplierLabel"
      @select="onSupplierSelect" />
    <UISearchableSelect
      label="Customer (retail buyer)"
      v-model="form.customer_code"
      :options="customerOptions"
      placeholder="Select customer..."
      :readonly="readonly"
      async
      v-model:search-term="customerSearch"
      :is-searching="isSearchingCustomers"
      :selected-label="selectedCustomerLabel"
      @select="onCustomerSelect" />
    <UIDatePicker label="Date" v-model="form.dm_date" :readonly="readonly" />
    <SharedSelectLocation v-model="form.location" :readonly="readonly" />
    <UISelect
      label="Document Type"
      v-model="form.doc_type"
      :options="docTypeOptions"
      :readonly="readonly" />
    <UIInput label="Reference No." v-model="form.ref_no" :readonly="readonly" />
    <UIInput label="Price Level" v-model="form.price_level" type="number" :readonly="readonly" />
    <UIInput label="Picker" v-model="form.picker" :readonly="readonly" />
    <div class="col-span-full">
      <UIInput label="Remarks" v-model="form.remarks" :readonly="readonly" />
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
import type { ServicingOrder, ServicingOrderPayload } from "~/composables/api/types/servicing-order";

defineProps<{ readonly?: boolean }>();

const doc = inject<Ref<ServicingOrder | undefined>>("doc")!;
const form = inject<Partial<ServicingOrderPayload>>("form")!;

/**
 * Legacy's Document Type prompt. DEBIT MEMO bills the supplier for the
 * serviced goods; RETURN ONLY sends them back unbilled. Mirrors
 * ServicingOrderController::DOC_TYPES.
 */
const docTypeOptions = [
  { value: "DEBIT MEMO", label: "Debit Memo (bill supplier)" },
  { value: "RETURN ONLY", label: "Return Only (no billing)" },
];

const supplierSearch = ref("");
const {
  options: supplierOptions,
  isSearching: isSearchingSuppliers,
  selectedLabel: selectedSupplierLabel,
  onSelect: onSupplierSelect,
} = useServerSearch("suppliers", supplierSearch, {
  labelFn: (s: any) => `${s.code} — ${s.name}`,
  valueFn: (s: any) => s.code,
  initialValue: computed(() => form.supplier_code ?? null),
});

const customerSearch = ref("");
const {
  options: customerOptions,
  isSearching: isSearchingCustomers,
  selectedLabel: selectedCustomerLabel,
  onSelect: onCustomerSelect,
} = useServerSearch("customers", customerSearch, {
  labelFn: (c: any) => `${c.code} — ${c.name}`,
  valueFn: (c: any) => c.code,
  initialValue: computed(() => form.customer_code ?? null),
});
</script>
