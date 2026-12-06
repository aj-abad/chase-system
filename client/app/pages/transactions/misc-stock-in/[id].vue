<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Misc Stock In" :rawEntityData="msi">
        <template #back-button>
          <UIBackButton to="/transactions/misc-stock-in" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <MiscStockInActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <MiscStockInHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="miscStockInLineConfig" />
        <SharedAuditLog v-if="!isNew" endpoint="misc-stock-ins" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  MiscStockInItemPayload,
  MiscStockInPayload,
} from "~/composables/api/types/misc-stock-in";
import { miscStockInLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: msi, suspense } = useMiscStockInQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "misc-stock-ins", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value
      ? "New Misc Stock In"
      : `Misc Stock In #${msi.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => msi.value?.doc_status_name ?? null);

function mapMiscStockInItems(lines: MiscStockInItemPayload[]): MiscStockInItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id || null,
    item_description: l.item_description || null,
    qty: Number(l.qty) || 0,
    uom: l.uom || null,
    conversion: Number(l.conversion) || 1,
  }));
}

const docForm = useDocumentForm<MiscStockInPayload>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    location: "SELLING AREA",
    supplier_id: null,
    branch_id: null,
    branch_location: "",
    ref_no: "",
    ref_date: null,
    remarks: "",
  },
  mapItems: mapMiscStockInItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  msi,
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
      supplier_id: data.supplier_id ?? null,
      branch_id: data.branch_id ?? null,
      branch_location: data.branch_location ?? "",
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

provide("doc", msi);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
