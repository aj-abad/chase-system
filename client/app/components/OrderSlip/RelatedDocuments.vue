<template>
  <UIFormSection v-if="allDocuments.length" title="Related Documents">
    <div v-for="doc in allDocuments" :key="`${doc.docType}-${doc.id}`" class="flex gap-2 items-baseline">
      <NuxtLink :to="doc.to" target="_blank" rel="noopener noreferrer" class="underline text-sm cursor-pointer">
        <span>{{ doc.docType }} No. {{ doc.displayId }}</span>
      </NuxtLink>
      <span class="text-black/50 text-xs">{{ formatDate(doc.date) }}</span>
      <SharedDocStatusBadge :doc-status="doc.doc_status_name ?? undefined" />
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
import type { OrderSlip } from "~/composables/api/types/order-slip";

const doc = inject<Ref<OrderSlip | null | undefined>>("doc");
const { formatDate } = useFormatters();

const picklists = computed(() => doc?.value?.picklists ?? []);
const wrrs = computed(() => doc?.value?.warehouseManifestDocuments ?? []);
const sis = computed(() => doc?.value?.salesInvoices ?? []);

const allDocuments = computed(() => [
  ...picklists.value.map((p) => ({
    ...p,
    docType: "Picklist" as const,
    displayId: p.id,
    to: `/transactions/picklists/${p.id}`,
    date: p.picklist_date,
  })),
  ...wrrs.value.map((w) => ({
    ...w,
    docType: "Release Report" as const,
    displayId: w.id,
    to: `/transactions/wrr/${w.id}`,
    date: w.doc_date,
  })),
  ...sis.value.map((s) => ({
    ...s,
    docType: "Sales Invoice" as const,
    displayId: s.si_number || s.id || s.id,
    to: `/transactions/sales-invoices/${s.id}`,
    date: s.si_date,
  })),
]);
</script>
