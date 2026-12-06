<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Stock Receiving" :rawEntityData="rr">
        <template #back-button>
          <UIBackButton to="/transactions/stock-receiving" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <StockReceivingActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <StockReceivingHeader :readonly="!isEditing" />

        <!-- Create from a posted Purchase Order (new mode only) -->
        <div
          v-if="isNew"
          class="flex items-end gap-3 rounded-lg border border-black/10 bg-white px-4 py-3">
          <UINumberInput
            label="Create from P.O. #"
            v-model="fromPoId"
            container-class="w-48"
            class="text-xs" />
          <UIButton @click="handleCreateFromPo" size="sm" class="shrink-0">Load from P.O.</UIButton>
        </div>

        <SharedLineItemTable :readonly="!isEditing" :config="stockReceivingLineConfig" />
        <SharedAuditLog
          v-if="!isNew"
          endpoint="stock-receivings"
          :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  StockReceivingItemPayload,
  StockReceivingPayload,
} from "~/composables/api/types/stock-receiving";
import { stockReceivingLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: rr, suspense } = useStockReceivingQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "stock-receivings", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value
      ? "New Stock Receiving"
      : `Stock Receiving #${rr.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => rr.value?.doc_status_name ?? null);

function mapStockReceivingItems(lines: StockReceivingItemPayload[]): StockReceivingItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id || null,
    item_description: l.item_description || null,
    qty: Number(l.qty) || 0,
    uom: l.uom || null,
    conversion: Number(l.conversion) || 1,
    rr_unit_cost: Number(l.rr_unit_cost) || 0,
    rr_gross_cost: Number(l.rr_gross_cost) || 0,
    discount_1: Number(l.discount_1) || 0,
    discount_2: Number(l.discount_2) || 0,
    discount_3: Number(l.discount_3) || 0,
    discount_4: Number(l.discount_4) || 0,
    discount_5: Number(l.discount_5) || 0,
    discount_additional: Number(l.discount_additional) || 0,
    supplier_id: l.supplier_id || null,
    location: l.location || null,
  }));
}

const docForm = useDocumentForm<StockReceivingPayload>({
  formDefaults: {
    rr_date: new Date().toISOString().slice(0, 10),
    supplier_id: null,
    location: "STOCKROOM",
    po_number: null,
    terms: 0,
    ref_no: "",
    doc_type: "",
    vat_type: "",
    remarks: "",
  },
  mapItems: mapStockReceivingItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

const fromPoId = ref<number | null>(null);

watch(
  rr,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    const { items, ...fields } = data;
    Object.assign(form, {
      rr_date: fields.rr_date,
      supplier_id: fields.supplier_id,
      location: fields.location,
      po_number: fields.po_number,
      terms: Number(fields.terms) || 0,
      ref_no: fields.ref_no,
      doc_type: fields.doc_type,
      vat_type: fields.vat_type,
      remarks: fields.remarks,
    });
    lineItems.value = (items || []).map((item: any) => {
      const line = {
        ...item,
        item_code: item.item?.code ?? "",
        item_description: item.item_description ?? item.item?.description ?? "",
      };
      coerceNumbers(line, [
        "qty",
        "conversion",
        "rr_unit_cost",
        "rr_gross_cost",
        "rr_item_cost",
        "net_cost",
        "discount_1",
        "discount_2",
        "discount_3",
      ]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", rr);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);

const { createFromPo } = useStockReceivingMutations();
async function handleCreateFromPo() {
  if (!fromPoId.value) return;
  const created = await createFromPo(fromPoId.value);
  navigateTo(`/transactions/stock-receiving/${created.id}`);
}
</script>
