<template>
  <tr class="border-t border-black/5">
    <td v-for="col in columns" :key="col.key" :class="cellClass(col)">
      <!-- Row number -->
      <template v-if="col.type === 'index'">{{ index + 1 }}</template>

      <!-- Item picker / readonly label -->
      <template v-else-if="col.type === 'item'">
        <UISearchableSelect
          size="sm"
          v-if="!readonly"
          sr-only
          label="Item"
          :model-value="line.item_id"
          @update:model-value="onSelectItem($event || null)"
          v-model:search-term="itemSearch"
          :options="itemOptions"
          :is-searching="isSearchingItems"
          :selected-label="itemLabel(line)"
          async
          placeholder="Search by code or description..." />
        <span v-else>{{ itemText }}</span>
      </template>

      <!-- Unit of measure -->
      <template v-else-if="col.type === 'uom'">
        <SharedSelectUnit
          v-if="!readonly"
          :model-value="line.uom"
          @update:model-value="emit('update', 'uom', $event)"
          :allowed="availableUoms(line.item)" />
        <span v-else>{{ line.uom }}</span>
      </template>

      <!-- Quantity / numeric cost / discount -->
      <template v-else-if="col.type === 'qty' || col.type === 'number' || col.type === 'percent'">
        <UINumberInput
          v-if="!readonly"
          sr-only
          size="sm"
          :label="col.header"
          :model-value="line[col.key]"
          @update:model-value="emit('update', col.key, $event)"
          :min="numberMin(col)"
          :max="col.max"
          :class="['text-right', inputWidth(col)]" />
        <span v-else class="tabular-nums">{{ readonlyText(col) }}</span>
      </template>

      <!-- Fixed-option select (e.g. return type) -->
      <template v-else-if="col.type === 'select'">
        <UISelect
          v-if="!readonly"
          sr-only
          size="sm"
          :label="col.header"
          :model-value="line[col.key]"
          @update:model-value="emit('update', col.key, $event)"
          :options="col.options ?? []" />
        <span v-else>{{ optionLabel(col, line[col.key]) }}</span>
      </template>

      <!-- Free-text input (e.g. adjustment type) -->
      <template v-else-if="col.type === 'text'">
        <UIInput
          v-if="!readonly"
          sr-only
          size="sm"
          :label="col.header"
          :placeholder="col.placeholder"
          :model-value="line[col.key]"
          @update:model-value="emit('update', col.key, $event)" />
        <span v-else>{{ line[col.key] }}</span>
      </template>

      <!-- Computed / stored money (always read-only) -->
      <template v-else-if="col.type === 'currency'">
        <span class="tabular-nums">{{ formatCurrency(cellValue(col)) }}</span>
      </template>
    </td>

    <td v-if="!readonly" class="px-3 py-2 text-center">
      <button class="text-black/30 hover:text-red-600 cursor-pointer" @click="emit('remove')">
        <PhX class="size-3.5" />
      </button>
    </td>
  </tr>
</template>

<script setup lang="ts">
import { PhX } from "@phosphor-icons/vue";
import type { LineCol } from "./configs";

const props = defineProps<{
  line: Record<string, any>;
  index: number;
  columns: LineCol[];
  readonly?: boolean;
  /** Forwarded to the item search; null disables the supplier filter. */
  supplierId?: number | string | null;
  supplierCode?: string | null;
  dimNoStock?: boolean;
}>();

const emit = defineEmits<{
  update: [field: string, value: any];
  remove: [];
  "select-item": [item: Record<string, any>];
}>();

const { formatCurrency, formatPercentage } = useFormatters();
const { itemSearch, itemOptions, isSearchingItems, itemLabel, resolveItem } = useLineItemSearch({
  readonly: toRef(() => !!props.readonly),
  supplierId: toRef(() => props.supplierId ?? undefined),
  supplierCode: toRef(() => props.supplierCode ?? undefined),
  dimNoStock: props.dimNoStock,
});

const itemText = computed(
  () =>
    props.line.item_description ||
    props.line.item_code ||
    (props.line.item_id ? `Item #${props.line.item_id}` : ""),
);

function cellValue(col: LineCol): number {
  return col.compute ? col.compute(props.line) : Number(props.line[col.key]) || 0;
}

function readonlyText(col: LineCol): string {
  if (col.type === "qty") return String(props.line[col.key] ?? 0);
  if (col.type === "percent") {
    return props.line[col.key] ? formatPercentage(props.line[col.key]) : "—";
  }
  // number => currency-valued cost/price
  return formatCurrency(Number(props.line[col.key]) || 0);
}

function optionLabel(col: LineCol, value: any): string {
  return col.options?.find((o) => o.value === value)?.label ?? value ?? "";
}

function cellClass(col: LineCol): string {
  const align = col.align === "right" ? "text-right" : col.align === "center" ? "text-center" : "";
  const muted = col.type === "index" ? "text-black/40" : "";
  return ["px-3 py-2", align, muted].filter(Boolean).join(" ");
}

function numberMin(col: LineCol): number | undefined {
  // `null` removes the lower bound (signed inputs); otherwise default a floor of 0.
  return col.min === null ? undefined : (col.min ?? 0);
}

function inputWidth(col: LineCol): string {
  if (col.type === "qty") return "w-16";
  if (col.type === "percent") return "w-14";
  return "w-24"; // number
}

function onSelectItem(itemId: string | number | null) {
  if (!itemId) return;
  const item = resolveItem(itemId);
  if (!item) return;
  emit("select-item", item);
}
</script>
