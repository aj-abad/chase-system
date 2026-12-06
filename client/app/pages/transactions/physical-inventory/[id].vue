<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Physical Inventory" :rawEntityData="pi">
        <template #back-button>
          <UIBackButton to="/transactions/physical-inventory" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <PhysicalInventoryActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <PhysicalInventoryHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="physicalInventoryLineConfig" />
        <SharedAuditLog v-if="!isNew" endpoint="physical-inventories" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  PhysicalInventoryItemPayload,
  PhysicalInventoryPayload,
} from "~/composables/api/types/physical-inventory";
import { physicalInventoryLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: pi, suspense } = usePhysicalInventoryQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "physical-inventories", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value
      ? "New Physical Inventory"
      : `Physical Inventory #${pi.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => pi.value?.doc_status_name ?? null);

// Map editable rows to the server line shape. Keep the stable line id so OPEN
// edits diff in place and preserve the stored system_qty/variance snapshots;
// only send system_qty for brand-new lines (no id) so the backend snapshots it
// once, on create.
function mapPhysicalInventoryItems(
  lines: PhysicalInventoryItemPayload[],
): PhysicalInventoryItemPayload[] {
  return lines.map((l) => {
    const line: PhysicalInventoryItemPayload = {
      item_id: l.item_id || null,
      item_description: l.item_description || null,
      counted_qty: Number(l.counted_qty) || 0,
      uom: l.uom || null,
      conversion: Number(l.conversion) || 1,
      final_count: l.final_count === null || l.final_count === undefined ? null : Number(l.final_count),
      unit_cost: l.unit_cost === null || l.unit_cost === undefined ? null : Number(l.unit_cost),
      unit_price: l.unit_price === null || l.unit_price === undefined ? null : Number(l.unit_price),
    };
    if (l.id) {
      line.id = l.id;
    } else if (l.system_qty !== null && l.system_qty !== undefined) {
      line.system_qty = Number(l.system_qty);
    }
    return line;
  });
}

const docForm = useDocumentForm<PhysicalInventoryPayload>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    location: "SELLING AREA",
    supplier_id: null,
    department: null,
    remarks: "",
  },
  mapItems: mapPhysicalInventoryItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  pi,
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
      supplier_id: data.supplier_id,
      department: data.department,
      remarks: data.remarks,
    });
    lineItems.value = (data.items || []).map((item: any) => {
      const line = {
        ...item,
        item_code: item.item?.code ?? "",
        item_description: item.item_description ?? item.item?.description ?? "",
      };
      coerceNumbers(line, [
        "system_qty",
        "counted_qty",
        "variance",
        "conversion",
        "final_count",
        "unit_cost",
        "unit_price",
      ]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", pi);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
