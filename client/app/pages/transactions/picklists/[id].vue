<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Picklist" :rawEntityData="picklist">
        <template #back-button>
          <UIBackButton to="/transactions/picklists" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <PicklistActions />
        </template>
      </SharedDetailsPageTopBar>
      <div class="space-y-4 pb-2">
        <PicklistHeader :readonly="!isEditing" />
        <PicklistLinkedOrderSlips :readonly="!isNew" />
        <PicklistScanProgress v-if="!isNew && (picklist?.scan_items?.length ?? 0) > 0" />
        <ScanMisscans
          v-if="!isNew && hasMisscans"
          :items="scanItems"
          :unknown-scans="[]"
          clearable
          :clearing="isClearingMisscans"
          @clear="showClearMisscans = true" />
        <SharedAuditLog endpoint="picklists" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>

    <UIModal
      v-model:open="showClearMisscans"
      title="Clear misscanned items?"
      description="Over-scanned lines are reset to their ordered quantity. This resolves the discrepancy and re-enables scanning on the device."
      confirm-label="Clear misscans"
      :loading="isClearingMisscans"
      @confirm="confirmClearMisscans" />
  </div>
</template>

<script setup lang="ts">
import type { PicklistPayload, PicklistSelectedOs } from "~/composables/api/types/picklist";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data, suspense } = usePicklistQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "picklists", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Picklist";
    return `Picklist #${data.value?.id}`;
  }),
});

const docStatus = computed(() => data.value?.doc_status_name ?? null);

const docForm = useDocumentForm<{
  picklist_date: string;
  picklist_type: "delivery" | "counter_sale";
  invoicing: "merged" | "per_order" | null;
  picker: string | null;
  team_lead_id: number | null;
  customer_id: number | null;
  salesman_id: number | null;
  remarks: string;
}>({
  formDefaults: {
    picklist_date: new Date().toISOString().slice(0, 10),
    picklist_type: "delivery",
    invoicing: "per_order",
    picker: null,
    team_lead_id: null,
    customer_id: null,
    salesman_id: null,
    remarks: "",
  },
});
const { form, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  () => data.value,
  (d) => {
    if (!d) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    form.picklist_date = d.picklist_date;
    form.picklist_type = d.picklist_type;
    form.invoicing = d.invoicing;
    form.picker = d.picker ?? null;
    form.team_lead_id = d.team_lead_id ?? null;
    docForm.captureBaseline(d);
  },
  { immediate: true },
);

const selectedOsList = ref<PicklistSelectedOs[]>([]);

// VIEW / SCAN MODE state
const picklist = computed(() => data.value ?? null);

// Persisted misscans = over-scanned lines (scanned_qty > ordered_qty). Unknown
// scans are live-session only, so none exist on this read-only detail view.
const scanItems = computed(() => picklist.value?.scan_items ?? []);
const { hasMisscans } = useMisscans(scanItems, () => []);

const { create, post, scan, clearMisscans, isClearingMisscans } = usePicklistMutations();

const showClearMisscans = ref(false);
async function confirmClearMisscans() {
  if (!picklist.value) return;
  await clearMisscans(picklist.value.id);
  showClearMisscans.value = false;
}
const scanning = ref(false);
const scanMessage = ref("");
const scanWarning = ref(false);

async function handleCreatePicklist() {
  if (selectedOsList.value.length === 0) return;
  const payload = {
    ...form,
    invoicing: form.picklist_type === "delivery" ? form.invoicing : "per_order",
    order_slip_ids: selectedOsList.value.map((o) => o.id),
  } as PicklistPayload;
  const created = await create(payload);
  navigateTo(`/transactions/picklists/${created.id}`);
}

async function handleBarcodeScan(code: string) {
  if (!picklist.value) return;
  scanning.value = true;
  scanMessage.value = "";
  scanWarning.value = false;

  try {
    const result = await scan({ id: picklist.value.id, barcode: code });
    const updatedItem = result.scan_item;
    if (result.warning) {
      scanMessage.value = result.warning;
      scanWarning.value = true;
    } else {
      scanMessage.value = `Scanned: ${updatedItem.item_description} (${updatedItem.scanned_qty}/${updatedItem.ordered_qty})`;
    }
  } catch (err: any) {
    scanMessage.value = err?.data?.message || "Scan failed";
    scanWarning.value = true;
  } finally {
    scanning.value = false;
  }
}

async function postPicklist() {
  if (!picklist.value) return;
  await post(picklist.value.id);
}

function scanRowClass(si: any) {
  if (si.scanned_qty >= si.ordered_qty) return "bg-emerald-50/50";
  if (si.scanned_qty > 0) return "bg-amber-50/30";
  return "bg-white";
}

provide("doc", picklist);
provide("form", form);
provide("selectedOsList", selectedOsList);
provide("docForm", docForm);
</script>
