<template>
  <UIFormSection title="Document Info" :default-open="true" :cols="3">
    <UISearchableSelect
      label="From Location"
      v-model="form.from_location"
      :options="locationOptions"
      placeholder="Select location..."
      :readonly="readonly || structuralReadonly" />
    <div>
      <UISearchableSelect
        label="To Location"
        v-model="form.to_location"
        :options="locationOptions"
        placeholder="Select location..."
        :readonly="readonly || structuralReadonly" />
      <p v-if="sameLocation" class="mt-1 text-xs text-red-600">From and To location must be different.</p>
    </div>
    <UIDatePicker label="Date" v-model="form.doc_date" :readonly="readonly" />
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
import type { LocationTransferPayload } from "~/composables/api/types/location-transfer";

const route = useRoute();

// Structural fields (from/to location) are locked once the document exists —
// the post moves stock against them, so they must not change after creation.
const structuralReadonly = computed(() => route.params.id !== "new");

defineProps<{ readonly?: boolean }>();

const doc = inject<Ref<any | undefined>>("doc")!;
const form = inject<Partial<LocationTransferPayload>>("form")!;

// The server refuses it too (legacy: "Unable to accept same location!"); this
// just says so before the user has filled in the lines.
const sameLocation = computed(
  () => !!form.from_location && !!form.to_location && form.from_location === form.to_location,
);

const locationOptions = [
  { value: "STOCKROOM", label: "STOCKROOM" },
  { value: "SELLING AREA", label: "SELLING AREA" },
  { value: "BAD ORDER", label: "BAD ORDER" },
];
</script>
