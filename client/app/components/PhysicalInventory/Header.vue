<template>
  <UIFormSection title="Document Info" :default-open="true" :cols="3">
    <SharedSelectSupplier
      v-model="form.supplier_id"
      :readonly="readonly || structuralReadonly" />
    <SharedSelectLocation
      v-model="form.location"
      :readonly="readonly || structuralReadonly" />
    <UIDatePicker label="Date" v-model="form.doc_date" :readonly="readonly" />
    <UINumberInput label="Department" v-model="form.department" :readonly="readonly" />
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
import type { PhysicalInventoryPayload } from "~/composables/api/types/physical-inventory";

const route = useRoute();

// Structural fields (supplier / location) are locked once the document exists —
// the location drives which stock column the post overwrites to the counted
// value, and system_qty is snapshotted against it, so they must not change after
// creation.
const structuralReadonly = computed(() => route.params.id !== "new");

defineProps<{ readonly?: boolean }>();

const doc = inject<Ref<any | undefined>>("doc")!;
const form = inject<Partial<PhysicalInventoryPayload>>("form")!;
</script>
