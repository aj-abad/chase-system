<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Misc Stock Out" :rawEntityData="mso">
        <template #back-button>
          <UIBackButton to="/transactions/misc-stock-outs" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <MiscStockOutActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <MiscStockOutHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="miscStockOutLineConfig" />
        <SharedAuditLog v-if="!isNew" endpoint="misc-stock-outs" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  MiscStockOutItemPayload,
  MiscStockOutPayload,
} from "~/composables/api/types/misc-stock-out";
import { miscStockOutLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: mso, suspense } = useMiscStockOutQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "misc-stock-outs", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value
      ? "New Misc Stock Out"
      : `Misc Stock Out #${mso.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => mso.value?.doc_status_name ?? null);

function mapMiscStockOutItems(lines: MiscStockOutItemPayload[]): MiscStockOutItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id || null,
    item_description: l.item_description || null,
    qty: Number(l.qty) || 0,
    uom: l.uom || null,
    conversion: Number(l.conversion) || 1,
  }));
}

const docForm = useDocumentForm<MiscStockOutPayload>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    location: "STOCKROOM",
    ref_no: "",
    ref_date: null,
    remarks: "",
  },
  mapItems: mapMiscStockOutItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  mso,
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

provide("doc", mso);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
