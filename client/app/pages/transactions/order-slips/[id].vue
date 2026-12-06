<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Order Slip" :rawEntityData="os">
        <template #back-button>
          <UIBackButton to="/transactions/order-slips" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <OrderSlipActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <TransactionDocumentHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="orderSlipLineConfig" />
        <TransactionDocumentTotals :line-items="lineItems" :readonly="!isEditing" />
        <OrderSlipRelatedDocuments />
        <SharedAuditLog endpoint="order-slips" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type { OrderSlipItemPayload, OrderSlip } from "~/composables/api/types/order-slip";
import { orderSlipLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: os, suspense } = useOrderSlipQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "order-slips", id: () => route.params.id as string });
}


useHead({
  title: computed(() => {
    if (isNew.value) return "New Order Slip";
    return `Order Slip #${os.value?.id ?? ""}`;
  }),
});

const docStatus = computed(() => os.value?.doc_status_name ?? null);

function mapOrderSlipItems(lines: OrderSlipItemPayload[]): OrderSlipItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id,
    qty: l.qty,
    uom: l.uom,
    price: l.price,
    discount_1: l.discount_1 || 0,
    discount_2: l.discount_2 || 0,
    discount_3: l.discount_3 || 0,
    discount_4: l.discount_4 || 0,
    discount_5: l.discount_5 || 0,
    discount_additional: l.discount_additional || 0,
  }));
}

const docForm = useDocumentForm<OrderSlip>({
  formDefaults: {
    os_date: new Date().toISOString().slice(0, 10),
    delivery_date: null,
    customer_id: null,
    salesman_id: null,
    terms: 0,
    location: "STOCKROOM",
    ref_no: "",
    ref_date: null,
    remarks: "",
  },
  mapItems: mapOrderSlipItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  os,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    const {
      items,
      id,
      doc_status_id,
      doc_status_name,
      pay_status_id,
      pay_status_name,
      ...fields
    } = data;
    Object.assign(form, fields);
    coerceNumbers(form, ["terms"]);
    lineItems.value = (items || []).map((item: any) => {
      const line = {
        ...item,
        item_code: item.item?.code ?? "",
        item_description: item.item_description ?? item.item?.description ?? "",
      };
      coerceNumbers(line, [
        "qty",
        "price",
        "discount_1",
        "discount_2",
        "discount_3",
        "discount_4",
        "discount_5",
        "discount_additional",
        "amount",
        "gross",
        "vat",
      ]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", os);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
