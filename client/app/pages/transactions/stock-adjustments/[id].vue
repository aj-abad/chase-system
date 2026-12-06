<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Stock Adjustment" :rawEntityData="sa">
        <template #back-button>
          <UIBackButton to="/transactions/stock-adjustments" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <StockAdjustmentActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <StockAdjustmentHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="stockAdjustmentLineConfig" />
        <SharedAuditLog v-if="!isNew" endpoint="stock-adjustments" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  StockAdjustmentItemPayload,
  StockAdjustmentPayload,
} from "~/composables/api/types/stock-adjustment";
import { stockAdjustmentLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: sa, suspense } = useStockAdjustmentQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "stock-adjustments", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value
      ? "New Stock Adjustment"
      : `Stock Adjustment #${sa.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => sa.value?.doc_status_name ?? null);

function mapStockAdjustmentItems(
  lines: StockAdjustmentItemPayload[],
): StockAdjustmentItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id || null,
    item_description: l.item_description || null,
    qty: Number(l.qty) || 0,
    uom: l.uom || null,
    conversion: Number(l.conversion) || 1,
    adjustment_type: l.adjustment_type || null,
    location: l.location || null,
    remarks: l.remarks || null,
  }));
}

const docForm = useDocumentForm<StockAdjustmentPayload>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    location: "STOCKROOM",
    ref_no: "",
    ref_date: null,
    remarks: "",
  },
  mapItems: mapStockAdjustmentItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  sa,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    Object.assign(form, {
      doc_date: data.doc_date,
      location: data.location,
      ref_no: data.ref_no,
      ref_date: data.ref_date,
      remarks: data.remarks,
    });
    lineItems.value = (data.items || []).map((item: any) => {
      const line = {
        ...item,
        item_code: item.item?.code ?? "",
        item_description: item.item_description ?? item.item?.description ?? "",
      };
      coerceNumbers(line, ["qty", "conversion"]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", sa);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
