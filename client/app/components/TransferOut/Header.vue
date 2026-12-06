<template>
  <UIFormSection title="Document Info" :default-open="true" :cols="3">
    <UISearchableSelect
      label="Location"
      v-model="form.location"
      :options="locationOptions"
      placeholder="Select location..."
      :readonly="readonly || structuralReadonly" />
    <UIDatePicker label="Date" v-model="form.doc_date" :readonly="readonly" />
    <!-- Where the stock goes: a supplier, or a branch for the warehouse. -->
    <SharedSelectTransferParty
      v-model:supplier-id="form.supplier_id"
      v-model:branch-id="form.branch_id"
      :readonly="readonly" />
    <UIInput label="Their Location" v-model="form.branch_location" maxlength="20" :readonly="readonly" />
    <UIInput label="Reference No." v-model="form.ref_no" :readonly="readonly" />
    <UIDatePicker label="Reference Date" v-model="form.ref_date" :readonly="readonly" />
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
import type { TransferOutPayload } from "~/composables/api/types/transfer-out";

const route = useRoute();

// The location is locked once the document exists — the post moves stock out of
// it, so it must not change after creation.
const structuralReadonly = computed(() => route.params.id !== "new");

defineProps<{ readonly?: boolean }>();

const doc = inject<Ref<any | undefined>>("doc")!;
const form = inject<Partial<TransferOutPayload>>("form")!;

const locationOptions = [
  { value: "STOCKROOM", label: "STOCKROOM" },
  { value: "SELLING AREA", label: "SELLING AREA" },
  { value: "BAD ORDER", label: "BAD ORDER" },
];
</script>
