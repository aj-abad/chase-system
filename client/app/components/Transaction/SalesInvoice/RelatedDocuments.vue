<template>
  <UIFormSection v-if="allDocuments.length" title="Related Documents">
    <div
      v-for="d in allDocuments"
      :key="`${d.docType}-${d.id}`"
      class="flex gap-2 items-baseline">
      <NuxtLink
        :to="d.to"
        target="_blank"
        rel="noopener noreferrer"
        class="underline text-sm cursor-pointer">
        <span>{{ d.docType }} No. {{ d.displayId }}</span>
      </NuxtLink>
      <span class="text-black/50 text-xs">{{ formatDate(d.date) }}</span>
      <SharedDocStatusBadge :doc-status="d.doc_status_name ?? undefined" />
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
import type { SalesInvoice } from "~/composables/api/types/sales-invoice";

const doc = inject<Ref<SalesInvoice | null | undefined>>("doc");
const { formatDate } = useFormatters();

const orderSlip = computed(() => doc?.value?.orderSlip ?? null);

const allDocuments = computed(() =>
  orderSlip.value
    ? [
        {
          ...orderSlip.value,
          docType: "Order Slip" as const,
          displayId: orderSlip.value.id ?? orderSlip.value.id,
          to: `/transactions/order-slips/${orderSlip.value.id}`,
          date: orderSlip.value.os_date,
        },
      ]
    : [],
);
</script>
