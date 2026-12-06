<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Sales Invoice" :rawEntityData="si">
        <template #back-button>
          <UIBackButton to="/transactions/sales-invoices" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
          <span v-if="si?.si_number" class="text-sm text-black/40 ml-2">SI# {{ si.si_number }}</span>
          <SharedPayStatusBadge v-if="si?.pay_status_name" :pay-status="si.pay_status_name" class="ml-2" />
        </template>
        <template #actions>
          <TransactionSalesInvoiceActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <TransactionDocumentHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="salesInvoiceLineConfig" />
        <TransactionDocumentTotals :line-items="lineItems" :readonly="!isEditing" />
        <TransactionSalesInvoiceRelatedDocuments />
        <SharedAuditLog endpoint="sales-invoices" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type { SalesInvoiceItemPayload, SalesInvoice } from "~/composables/api/types/sales-invoice";
import { salesInvoiceLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: si, suspense } = useSalesInvoiceQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "sales-invoices", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Sales Invoice";
    return `Sales Invoice #${si.value?.si_number ?? si.value?.id ?? ""}`;
  }),
});

const docStatus = computed(() => si.value?.doc_status_name ?? null);

function mapSalesInvoiceItems(lines: SalesInvoiceItemPayload[]): SalesInvoiceItemPayload[] {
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
    discount_charge: l.discount_charge || null,
    transaction_type: l.transaction_type || "S",
  }));
}

const docForm = useDocumentForm<SalesInvoice>({
  formDefaults: {
    // si_number marks this form as a sales invoice for the shared DocumentTotals
    // type guard (isSalesInvoice) so header-discount inputs render on new docs too.
    si_number: null,
    doc_date: new Date().toISOString().slice(0, 10),
    os_date: new Date().toISOString().slice(0, 10),
    delivery_date: null,
    customer_id: null,
    salesman_id: null,
    terms: 0,
    location: "STOCKROOM",
    ref_no: "",
    remarks: "",
    percent_discount_1: 0,
    percent_discount_2: 0,
    percent_discount_3: 0,
    percent_discount_4: 0,
    percent_discount_5: 0,
    additional_discount: 0,
    discount_charge: null,
  },
  mapItems: mapSalesInvoiceItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  si,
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
      // ref_date/ref_type are order-slip-only header fields; drop them so the
      // shared DocumentHeader's Reference Date picker stays hidden for SIs.
      ref_date,
      ref_type,
      ...fields
    } = data as Record<string, any>;
    Object.assign(form, fields);
    coerceNumbers(form, [
      "terms",
      "percent_discount_1",
      "percent_discount_2",
      "percent_discount_3",
      "percent_discount_4",
      "percent_discount_5",
      "additional_discount",
    ]);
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

provide("doc", si);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
