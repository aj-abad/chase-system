<template>
  <UIFormSection title="Consignment Summary" :default-open="true" :cols="3">
    <UIReadOnlyField label="Goods Value — supplier owes" :value="supplierOwes" format="currency" />
    <UIReadOnlyField label="Service Charge — company keeps" :value="companyKeeps" format="currency" />
    <UIReadOnlyField label="Total Billed (DM Amount)" :value="dmAmount" format="currency" />
    <UIReadOnlyField label="VAT" :value="doc?.dm_vat ?? 0" format="currency" />
    <UIReadOnlyField label="Total Qty" :value="totalQty" format="number" />
    <UIReadOnlyField label="Pay Status" :value="doc?.pay_status_name ?? '—'" />
  </UIFormSection>
</template>

<script setup lang="ts">
import type { ServicingOrder } from "~/composables/api/types/servicing-order";

const doc = inject<Ref<ServicingOrder | undefined>>("doc")!;
const lineItems = inject<Ref<Record<string, any>[]>>("lineItems")!;

// Live figures while editing; fall back to the server's authoritative values
// once the document is saved/posted.
const liveItemTotal = computed(() =>
  lineItems.value.reduce((s, l) => s + (Number(l.amount) || 0), 0),
);
const liveSvcTotal = computed(() =>
  lineItems.value.reduce((s, l) => s + (Number(l.service_amount) || 0), 0),
);

const supplierOwes = computed(() => Number(doc.value?.gross_amount ?? liveItemTotal.value) || 0);
const companyKeeps = computed(() => liveSvcTotal.value);
const dmAmount = computed(
  () => Number(doc.value?.dm_amount ?? supplierOwes.value + companyKeeps.value) || 0,
);
const totalQty = computed(
  () => Number(doc.value?.dm_qty ?? lineItems.value.reduce((s, l) => s + (Number(l.qty) || 0), 0)) || 0,
);
</script>
