<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Servicing Order" :rawEntityData="doc">
        <template #back-button>
          <UIBackButton to="/transactions/servicing-orders" />
        </template>
        <template #extra-details>
          <span
            v-if="doc?.source"
            class="ml-2 rounded-full px-2 py-0.5 text-[10px] font-medium uppercase"
            :class="doc.source === 'scan' ? 'bg-purple-100 text-purple-700' : 'bg-zinc-100 text-zinc-600'">
            {{ doc.source }}
          </span>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
          <SharedPayStatusBadge v-if="doc?.pay_status_name" :pay-status="doc.pay_status_name" class="ml-1" />
        </template>
        <template #actions>
          <ServicingOrderActions v-if="!isCompletion" />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <ServicingOrderCompletionForm v-if="isCompletion" />
        <template v-else>
          <ServicingOrderHeader :readonly="!isEditing" />
          <SharedLineItemTable :readonly="!isEditing" :config="servicingOrderLineConfig" />
          <ServicingOrderSummary />
          <SharedAuditLog v-if="!isNew" endpoint="servicing-orders" :id="route.params.id?.toString()!" />
        </template>
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type { ServicingOrder, ServicingOrderPayload } from "~/composables/api/types/servicing-order";
import { servicingOrderLineConfig } from "~/components/Shared/LineItemTable/configs";
import { servicingPrice } from "~/utils/itemCosting";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: resp, suspense } = useServicingOrderQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "servicing-orders", id: () => route.params.id as string });
}

const doc = computed<ServicingOrder | undefined>(() => resp.value?.order);

useHead({
  title: computed(() =>
    isNew.value
      ? "New Servicing Order"
      : `Servicing Order #${doc.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => doc.value?.doc_status_name ?? null);
const isCompletion = computed(
  () => doc.value?.source === "scan" && ["SCAN_STAGED", "COMPLETING"].includes(docStatus.value ?? ""),
);

// Header-only concurrency baseline. Lines are sent in full on save (the server
// reads the `lines` key and full-replaces), so they're tracked in their own ref
// here and are not part of the field-merge patch — only the header is guarded.
const docForm = useDocumentForm<ServicingOrderPayload>({
  formDefaults: {
    dm_date: new Date().toISOString().slice(0, 10),
    supplier_code: "",
    customer_code: "",
    location: "STOCKROOM",
    doc_type: "DEBIT MEMO",
    price_level: 0,
    ref_no: "",
    remarks: "",
    picker: "",
  },
});
const { form, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

const lineItems = ref<Record<string, any>[]>([]);

watch(
  doc,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    Object.assign(form, {
      dm_date: data.dm_date,
      supplier_code: data.supplier?.code ?? "",
      customer_code: data.customer?.code ?? "",
      location: data.location ?? "STOCKROOM",
      doc_type: data.doc_type ?? "DEBIT MEMO",
      price_level: data.price_level ?? 0,
      ref_no: data.ref_no ?? "",
      remarks: data.remarks ?? "",
      picker: data.picker ?? "",
    });
    lineItems.value = (data.lines || []).map((l: any) => {
      const line = {
        ...l,
        item_code: l.item?.code ?? l.item_code ?? "",
        item_description: l.item_description ?? l.item?.description ?? "",
        svc_code: String(l.service_code ?? 0),
        svc_percentage: l.service_percent ?? 0,
        svc_flat_amount: l.service_additional ?? 0,
        // The grid binds text inputs; null would render "null" in the cell.
        serial_no: l.serial_no ?? "",
        lot_no: l.lot_no ?? "",
        expiry: l.expiry ?? "",
      };
      coerceNumbers(line, [
        "qty", "conversion", "price", "amount", "gross", "service_amount",
        "svc_percentage", "svc_flat_amount",
        "discount_1", "discount_2", "discount_3", "discount_4", "discount_5", "discount_additional",
      ]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

// The price level is the header's choice of what the lines are priced at
// (0 = supplier net cost, 1-7 = a customer price level), so changing it while
// editing re-prices every line that still has its item in hand — the same as
// picking each item again. Saved lines carry `item` with the price columns.
watch(
  () => form.price_level,
  (level) => {
    if (!isEditing.value) return;
    lineItems.value = lineItems.value.map((line) => {
      if (!line.item) return line;
      const price = servicingPrice(line.item, line.uom, Number(level) || 0);
      if (price <= 0) return line;
      const next = { ...line, price };
      servicingOrderLineConfig.recalc?.(next);
      return next;
    });
  },
);

provide("doc", doc);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
