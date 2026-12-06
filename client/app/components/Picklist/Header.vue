<template>
  <UIFormSection title="Picklist Info" :default-open="true" :cols="3">
    <UIDatePicker label="Date" v-model="form.picklist_date" :readonly="readonly" />
    <UISelect
      label="Picklist Type"
      v-model="form.picklist_type"
      :readonly="readonly || !isNew"
      :options="[
        { value: 'delivery', label: 'Delivery' },
        { value: 'counter_sale', label: 'Counter Sale' },
      ]" />
    <UISelect
      v-if="form.picklist_type === 'delivery'"
      label="Invoicing"
      v-model="form.invoicing"
      :readonly="readonly || !isNew"
      :options="[
        { value: 'merged', label: 'Merged' },
        { value: 'per_order', label: 'Per Order' },
      ]" />
    <UIInput label="Picker" v-model="form.picker" :readonly="readonly" />
    <SharedSelectTeamLead v-model="form.team_lead_id" :readonly="readonly" />
    <SharedSelectCustomer
      v-if="form.picklist_type === 'counter_sale'"
      v-model="form.customer_id"
      :readonly="readonly || !isNew" />
  </UIFormSection>
</template>

<script setup lang="ts">
import type { Picklist } from "~/composables/api/types/picklist";

defineProps<{
  readonly?: boolean;
}>();

const form = inject<Partial<Picklist> & { customer_id?: number | null }>("form")!;

// Structural fields drive line + scan-item construction at create time, so they
// are locked once the picklist exists — only editable on a brand-new record.
const route = useRoute();
const isNew = computed(() => route.params.id === "new");
</script>
