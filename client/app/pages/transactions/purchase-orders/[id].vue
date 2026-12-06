<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Purchase Order" :rawEntityData="po">
        <template #back-button>
          <UIBackButton to="/transactions/purchase-orders" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <PurchaseOrderActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <PurchaseOrderHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="purchaseOrderLineConfig" />
        <SharedAuditLog
          v-if="!isNew"
          endpoint="purchase-orders"
          :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  PurchaseOrderItemPayload,
  PurchaseOrderPayload,
} from "~/composables/api/types/purchase-order";
import { purchaseOrderLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: po, suspense } = usePurchaseOrderQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "purchase-orders", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value
      ? "New Purchase Order"
      : `Purchase Order #${po.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => po.value?.doc_status_name ?? null);

function mapPurchaseOrderItems(lines: PurchaseOrderItemPayload[]): PurchaseOrderItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id || null,
    item_description: l.item_description || null,
    qty: Number(l.qty) || 0,
    uom: l.uom || null,
    conversion: Number(l.conversion) || 1,
    po_unit_cost: Number(l.po_unit_cost) || 0,
    supplier_id: l.supplier_id || null,
  }));
}

const docForm = useDocumentForm<PurchaseOrderPayload & { ref_no?: string }>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    supplier_id: null,
    location: "STOCKROOM",
    terms: 0,
    payment_terms: "",
    delivery_date: "",
    ref_no: "",
    remarks: "",
  },
  mapItems: mapPurchaseOrderItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  po,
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
      supplier_id: data.supplier_id,
      location: data.location,
      terms: Number(data.terms) || 0,
      payment_terms: data.payment_terms,
      delivery_date: data.delivery_date,
      ref_no: data.ref_no,
      remarks: data.remarks,
    });
    lineItems.value = (data.items || []).map((item: any) => {
      const line = {
        ...item,
        item_code: item.item?.code ?? "",
        item_description: item.item_description ?? item.item?.description ?? "",
      };
      coerceNumbers(line, ["qty", "conversion", "po_unit_cost", "po_item_cost"]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", po);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
