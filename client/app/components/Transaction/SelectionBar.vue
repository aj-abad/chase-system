<template>
  <UIServerDataTableSelectionBar
    selection-mode="explicit"
    :selection-count="selectedIds.length"
    :selected-ids="selectedIds"
    :total="rowsLength"
    :rows-length="rowsLength"
    :all-page-selected-with-more="false"
    @clear="selectedIds = []">
    <template #selection-actions>
      <TransactionBatchActions :endpoint="endpoint" :selected-ids="selectedIds" />
    </template>
  </UIServerDataTableSelectionBar>
</template>

<script setup lang="ts">
defineProps<{ endpoint: string; rowsLength: number }>();
const selectedIds = defineModel<string[]>("selectedIds", { required: true });
</script>
