<template>
  <div
    class="mb-2 flex items-center justify-between gap-3 shrink-0 rounded-lg bg-zinc-50 border border-black/10 px-3 py-2 text-xs">
    <div class="flex items-center gap-3 text-black/70">
      <template v-if="allPageSelectedWithMore">
        <span class="font-medium"> {{ selectionCount }} selected, including all {{ rowsLength }} on this page </span>
      </template>
      <span v-else class="font-medium"> {{ selectionCount }} selected </span>

      <button
        v-if="selectionCount > 0"
        type="button"
        class="text-black/50 hover:text-black cursor-pointer"
        @click="emit('clear')">
        Clear
      </button>
    </div>
    <div class="flex items-center gap-2">
      <slot
        name="selection-actions"
        :count="selectionCount"
        :mode="selectionMode"
        :selected-ids="selectedIds"
        :clear="() => emit('clear')"
        :select-all-filtered="() => emit('selectAllFiltered')" />
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  selectionMode: string;
  selectionCount: number;
  selectedIds: string[];
  total: number;
  rowsLength: number;
  totalLabel?: string;
  allPageSelectedWithMore: boolean;
}>();

const emit = defineEmits<{
  clear: [];
  selectAllFiltered: [];
}>();
</script>
