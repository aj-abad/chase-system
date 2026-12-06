<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Credit Note" :rawEntityData="cn">
        <template #back-button>
          <UIBackButton to="/accounting/credit-notes" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
          <span
            v-if="cn?.is_draft === 'YES' && docStatus === 'OPEN'"
            class="rounded px-1.5 py-0.5 text-xs ml-2 bg-amber-100 text-amber-700">
            Draft
          </span>
        </template>
        <template #actions>
          <CreditNoteActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <CreditNoteHeader :readonly="!isEditing" />
        <CreditNoteLineItems :readonly="!isEditing" />
        <SharedAuditLog endpoint="credit-notes" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type { CreditNote, CreditNoteItemPayload } from "~/composables/api/types/credit-note";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: cn, suspense } = useCreditNoteQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "credit-notes", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Credit Note";
    return `Credit Note ${cn.value?.legacy_doc_no ?? cn.value?.id ?? ""}`;
  }),
});

const docStatus = computed(() => cn.value?.doc_status_name ?? null);

function mapCreditNoteItems(lines: CreditNoteItemPayload[]): CreditNoteItemPayload[] {
  return lines.map((l, i) => ({
    id: l.id,
    sequence_no: i + 1,
    credit_date: l.credit_date ?? null,
    description: l.description ?? "",
    amount: Number(l.amount) || 0,
  }));
}

const docForm = useDocumentForm<CreditNote>({
  formDefaults: {
    credit_date: new Date().toISOString().slice(0, 10),
    doc_date: null,
    customer_code: null,
    site_code: null,
    principal_code: null,
    program_code: null,
    prepared_by: "",
    title_1: "",
    title_2: "",
    title_3: "",
    title_4: "",
  },
  mapItems: mapCreditNoteItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  cn,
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
      cnCustomer,
      site,
      principal,
      program,
      creator,
      ...fields
    } = data;
    Object.assign(form, fields);
    coerceNumbers(form, ["total_amount", "printed_copy"]);
    lineItems.value = (items || []).map((item: any) => {
      const line = { ...item };
      coerceNumbers(line, ["amount"]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", cn);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
