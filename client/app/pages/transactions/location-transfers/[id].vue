<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Location Transfer" :rawEntityData="lt">
        <template #back-button>
          <UIBackButton to="/transactions/location-transfers" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <LocationTransferActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <LocationTransferHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="locationTransferLineConfig" />
        <SharedAuditLog v-if="!isNew" endpoint="location-transfers" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  LocationTransferItemPayload,
  LocationTransferPayload,
} from "~/composables/api/types/location-transfer";
import { locationTransferLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: lt, suspense } = useLocationTransferQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "location-transfers", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value
      ? "New Location Transfer"
      : `Location Transfer #${lt.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => lt.value?.doc_status_name ?? null);

function mapLocationTransferItems(
  lines: LocationTransferItemPayload[],
): LocationTransferItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id || null,
    item_description: l.item_description || null,
    qty: Number(l.qty) || 0,
    uom: l.uom || null,
    conversion: Number(l.conversion) || 1,
  }));
}

const docForm = useDocumentForm<LocationTransferPayload>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    from_location: "STOCKROOM",
    to_location: "SELLING AREA",
    ref_no: "",
    ref_date: null,
    remarks: "",
  },
  mapItems: mapLocationTransferItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  lt,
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
      from_location: data.from_location,
      to_location: data.to_location,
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

provide("doc", lt);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
