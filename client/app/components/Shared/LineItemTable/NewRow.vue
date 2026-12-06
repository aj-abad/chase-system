<template>
  <tr class="border-t border-black/5">
    <td v-for="col in columns" :key="col.key" :class="cellClass(col)">
      <template v-if="col.type === 'index'"></template>
      <template v-else-if="col.type === 'item'">
        <UISearchableSelect
          ref="selectRef"
          sr-only
          size="sm"
          label="Item"
          :model-value="null"
          @update:model-value="onSelectItem($event || null)"
          v-model:search-term="itemSearch"
          :options="itemOptions"
          :is-searching="isSearchingItems"
          async
          placeholder="Search by code or description..." />
      </template>
      <template v-else>
        <span class="text-black/30">—</span>
      </template>
    </td>
    <td class="px-3 py-2 text-center">
      <button class="text-black/30 hover:text-red-600 cursor-pointer" @click="emit('cancel')">
        <PhX class="size-3.5" />
      </button>
    </td>
  </tr>
</template>

<script setup lang="ts">
import { PhX } from "@phosphor-icons/vue";
import type { LineCol } from "./configs";

const props = defineProps<{
  columns: LineCol[];
  supplierId?: number | string | null;
  supplierCode?: string | null;
  dimNoStock?: boolean;
}>();

const emit = defineEmits<{
  "select-item": [item: Record<string, any>];
  cancel: [];
}>();

const { itemSearch, itemOptions, isSearchingItems, resolveItem } = useLineItemSearch({
  supplierId: toRef(() => props.supplierId ?? undefined),
  supplierCode: toRef(() => props.supplierCode ?? undefined),
  dimNoStock: props.dimNoStock,
});

type ItemSelect = { focus: () => void };
// Template refs inside the column loop are arrays, even with one item column.
const selectRef = ref<ItemSelect | ItemSelect[] | null>(null);
defineExpose({ focus: () => {
  const select = Array.isArray(selectRef.value) ? selectRef.value[0] : selectRef.value;
  select?.focus();
} });

function cellClass(col: LineCol): string {
  const align =
    col.align === "right" ? "text-right" : col.align === "center" ? "text-center" : "";
  return ["px-3 py-2", align].filter(Boolean).join(" ");
}

function onSelectItem(itemId: string | number | null) {
  if (!itemId) return;
  const item = resolveItem(itemId);
  if (!item) return;
  emit("select-item", item);
}
</script>
