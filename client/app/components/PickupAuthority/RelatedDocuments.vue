<template>
  <UIFormSection v-if="creditMemos.length" title="Related Documents">
    <div
      v-for="cm in creditMemos"
      :key="`cm-${cm.id}`"
      class="flex gap-2 items-baseline">
      <NuxtLink
        :to="`/transactions/credit-memos/${cm.id}`"
        target="_blank"
        rel="noopener noreferrer"
        class="underline text-sm cursor-pointer">
        <span>Credit Memo No. {{ cm.id }}</span>
      </NuxtLink>
      <span class="text-black/50 text-xs">{{ formatDate(cm.cm_date) }}</span>
      <span class="text-black/50 text-xs tabular-nums">{{ formatCurrency(cm.cm_amount) }}</span>
      <SharedDocStatusBadge :doc-status="cm.doc_status_name ?? undefined" />
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
import type { PickupAuthority } from "~/composables/api/types/pickup-authority";

const doc = inject<Ref<PickupAuthority | null | undefined>>("doc");
const { formatDate, formatCurrency } = useFormatters();

const creditMemos = computed(() => doc?.value?.credit_memos ?? []);
</script>
