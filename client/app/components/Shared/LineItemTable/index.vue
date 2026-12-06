<template>
  <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
    <div
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
      <h3>{{ config.title }}</h3>
    </div>

    <div class="overflow-hidden bg-white">
      <table class="w-full text-xs">
        <thead class="bg-zinc-50 border-b border-black/10 ">
          <tr>
            <th v-for="col in config.columns" :key="col.key" :class="thClass(col)">
              {{ col.type === "index" ? "#" : col.header }}
            </th>
            <th v-if="!readonly" class="th-sm w-10"></th>
          </tr>
        </thead>

        <tbody>
          <SharedLineItemTableRow
            v-for="(line, index) in lineItems"
            :key="index"
            :line="line"
            :index="index"
            :columns="config.columns"
            :readonly="readonly"
            :supplier-id="supplierForFilter"
            :supplier-code="supplierCodeForFilter"
            :dim-no-stock="config.itemSearch?.dimNoStock"
            @update="(field, value) => updateLine(index, field, value)"
            @remove="removeLine(index)"
            @select-item="(item) => onItemSelect(index, item)" />

          <SharedLineItemTableNewRow
            v-if="!readonly && config.addMode === 'search-then-add' && showNewRow"
            ref="newRowRef"
            :columns="config.columns"
            :supplier-id="supplierForFilter"
            :supplier-code="supplierCodeForFilter"
            :dim-no-stock="config.itemSearch?.dimNoStock"
            @select-item="onNewRowSelect"
            @cancel="showNewRow = false" />

          <SharedLineItemTableEmptyState
            :empty="lineItems.length === 0 && !showNewRow"
            :col-count="colCount"
            :message="emptyMessage" />
        </tbody>

        <tfoot class="border-t border-black/10 bg-zinc-50 font-medium">
          <tr>
            <td v-for="(col, i) in config.columns" :key="col.key" :class="footClass(col, i)">
              <template v-if="col.type === 'item' && !readonly">
                <UIButton @click="addLine" size="sm" :disabled="addDisabled">
                  <template #prepend><PhPlus weight="bold" class="size-3" /></template>
                  Add Item
                </UIButton>
              </template>
              <template v-else-if="i === totalLabelIndex">Total</template>
              <template v-else-if="col.total === 'sum'">
                <span v-if="lineItems.length > 0">
                  {{ col.totalFormat === "currency" ? formatCurrency(columnTotal(col)) : columnTotal(col) }}
                </span>
                <span v-else> — </span>
              </template>
            </td>
            <td v-if="!readonly"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { PhPlus } from "@phosphor-icons/vue";
import type { Ref } from "vue";
import type { LineCol, LineItemTableConfig } from "./configs";

const props = defineProps<{ config: LineItemTableConfig; readonly?: boolean }>();

const form = inject<Record<string, any>>("form")!;
const lineItems = inject<Ref<Record<string, any>[]>>("lineItems")!;

const { formatCurrency } = useFormatters();

const customerId = computed(() => form.customer_id);
const supplierId = computed(() => form.supplier_id);
const supplierForFilter = computed(() =>
  props.config.itemSearch?.supplierFilter ? (supplierId.value ?? null) : null,
);
const supplierCodeForFilter = computed(() =>
  props.config.itemSearch?.supplierFilter ? (form.supplier_code ?? null) : null,
);

const { fetchPrice, refetchAllPrices, recalcLine } = useCustomerLineItemPrices(customerId);
const { warnIfInsufficientStock } = useStockWarning(() => form.location);

function maybeWarnStock(line: Record<string, any>) {
  if (props.config.stockWarning) warnIfInsufficientStock(line);
}

// "Total" label sits in the column immediately after the item column (the uom
// slot in every config), matching the legacy footer layout.
const itemColIndex = computed(() => props.config.columns.findIndex((c) => c.type === "item"));
const totalLabelIndex = computed(() => itemColIndex.value + 1);

const colCount = computed(() => props.config.columns.length + (props.readonly ? 0 : 1));

const emptyMessage = computed(() => {
  if (props.readonly) {
    return props.config.emptyReadonly ?? "There are no line items for this document.";
  }
  if (props.config.addGuard === "customer" && !customerId.value) {
    return "Select a customer before adding line items.";
  }
  if (props.config.addGuard === "supplier" && !supplierId.value && !form.supplier_code) {
    return "Select a supplier before adding line items.";
  }
  return props.config.emptyEditable ?? "No items.";
});

const showNewRow = ref(false);
const newRowRef = ref<{ focus: () => void } | null>(null);

const addDisabled = computed(() => {
  if (props.config.addGuard === "customer" && !customerId.value) return true;
  if (props.config.addGuard === "supplier" && !supplierId.value && !form.supplier_code) return true;
  if (props.config.addMode === "search-then-add" && showNewRow.value) return true;
  return false;
});

function columnTotal(col: LineCol): number {
  return lineItems.value.reduce(
    (sum, l) => sum + (col.compute ? col.compute(l) : Number(l[col.key]) || 0),
    0,
  );
}

function thClass(col: LineCol): string {
  const align =
    col.align === "right" ? "text-right" : col.align === "center" ? "text-center" : "";
  return ["th-sm", align, col.width].filter(Boolean).join(" ");
}

function footClass(col: LineCol, i: number): string {
  const align =
    i === totalLabelIndex.value
      ? "text-right text-black/60"
      : col.align === "right"
        ? "text-right"
        : col.align === "center"
          ? "text-center"
          : "";
  const nums = col.total === "sum" ? "tabular-nums" : "";
  return ["px-3 py-2", align, nums].filter(Boolean).join(" ");
}

function addLine() {
  if (props.config.addMode === "search-then-add") {
    showNewRow.value = true;
    nextTick(() => newRowRef.value?.focus());
  } else {
    lineItems.value = [...lineItems.value, props.config.blankLine!()];
  }
}

function removeLine(index: number) {
  const updated = [...lineItems.value];
  updated.splice(index, 1);
  lineItems.value = updated;
}

async function applyPricing(line: Record<string, any>, field?: string) {
  if (props.config.pricing === "customer") {
    if (field === "uom") await fetchPrice(line);
    else recalcLine(line);
  } else {
    // A manual-priced line is seeded from the item when it is picked and
    // whenever the unit changes (a case and a piece carry different figures);
    // any other edit keeps the operator's figure and just recomputes.
    if ((field === undefined || field === "uom") && line.item) {
      props.config.seedFromItem?.(line, line.item, form);
    }
    props.config.recalc?.(line);
  }
}

async function updateLine(index: number, field: string, value: any) {
  const line = lineItems.value[index];
  if (!line) return;
  line[field] = value;
  await applyPricing(line, field);
  if (field === "qty" || field === "uom") maybeWarnStock(line);
}

async function onItemSelect(index: number, item: Record<string, any>) {
  const updated = [...lineItems.value];
  const current = updated[index]!;
  const uoms = availableUoms(item);
  updated[index] = {
    ...current,
    item_id: item.id,
    item_code: item.code ?? "",
    item_description: item.description ?? item.short_description ?? "",
    item,
    uom: uoms.includes(current.uom) ? current.uom : (uoms[0] ?? "PC"),
  };
  lineItems.value = updated;
  const selectedLine = lineItems.value[index]!;
  if (props.config.pricing === "customer") await fetchPrice(selectedLine);
  else await applyPricing(selectedLine);
  maybeWarnStock(selectedLine);
}

async function onNewRowSelect(item: Record<string, any>) {
  // Close the picker before pricing so a second Enter cannot append the item twice.
  if (!showNewRow.value) return;
  showNewRow.value = false;
  lineItems.value = [...lineItems.value, props.config.lineFromItem!(item)];
  const line = lineItems.value[lineItems.value.length - 1]!;
  if (props.config.pricing === "customer") await fetchPrice(line);
  else {
    props.config.seedFromItem?.(line, item, form);
    props.config.recalc?.(line);
  }
  maybeWarnStock(line);
}

// Re-price existing lines when the customer changes (sales only).
if (props.config.pricing === "customer") {
  watch(customerId, async (newId) => {
    if (!newId || !lineItems.value.some((l) => l.item_id)) return;
    await refetchAllPrices(lineItems.value);
  });
}
</script>
