<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Van Loading" :rawEntityData="vl">
        <template #back-button>
          <UIBackButton to="/transactions/van-loadings" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <VanLoadingActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <VanLoadingHeader :readonly="!isEditing" />

        <UIFormSection title="Totals" :default-open="true" :cols="3">
          <UIReadOnlyField label="Loaded Qty" :value="vl?.loaded_qty ?? 0" format="number" />
          <UIReadOnlyField label="Loaded Value" :value="vl?.loaded_value ?? 0" format="currency" />
          <UIReadOnlyField label="Loaded Cost" :value="vl?.loaded_cost ?? 0" format="currency" />
          <UIReadOnlyField label="Sold Qty" :value="vl?.sold_qty ?? 0" format="number" />
          <UIReadOnlyField label="Sold Value" :value="vl?.sold_value ?? 0" format="currency" />
          <UIReadOnlyField label="Return Amount" :value="vl?.return_amount ?? 0" format="currency" />
        </UIFormSection>

        <SharedLineItemTable :readonly="!isEditing" :config="vanLoadingLineConfig" />

        <!-- The load check: what the crew has scanned onto the truck against
             the lines (legacy TSM055). Shown once a scan has happened; the
             device scans at /scan/van-loading/[id]. -->
        <template v-if="!isNew && hasScans">
          <ScanProgress :items="scanItems" />
          <ScanItemsTable :items="scanItems" title="Load Check" group-by="supplier" />
          <ScanMisscans
            v-if="hasMisscans"
            :items="scanItems"
            :unknown-scans="[]"
            clearable
            :clearing="isClearingMisscans"
            @clear="showClearMisscans = true" />
        </template>

        <VanLoadingReturns v-if="docStatus === 'RELEASED' || docStatus === 'POSTED'" />

        <SharedAuditLog
          v-if="!isNew"
          endpoint="van-loadings"
          :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>

    <UIModal
      v-model:open="showClearMisscans"
      title="Clear misscanned items?"
      description="Over-scanned lines are reset to their loaded quantity. This resolves the discrepancy and re-enables scanning on the device."
      confirm-label="Clear misscans"
      :loading="isClearingMisscans"
      @confirm="confirmClearMisscans" />
  </div>
</template>

<script setup lang="ts">
import type { VanLoading, VanLoadingPayload } from "~/composables/api/types/van-loading";
import type { ScanItem } from "~/components/Scan/types";
import { vanLoadingLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: vl, suspense } = useVanLoadingQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "van-loadings", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Van Loading";
    return `Van Loading #${vl.value?.id ?? ""}`;
  }),
});

const docStatus = computed(() => vl.value?.status ?? null);

// The lines double as the scan targets: loaded qty is what the crew must
// find, scanned_qty what they have. Same shape the /scan page reads.
const scanItems = computed<ScanItem[]>(() =>
  (vl.value?.lines ?? []).map((l) => ({
    id: l.id ?? 0,
    item_id: l.item_id ?? 0,
    item_description: l.item_description,
    uom: l.uom,
    ordered_qty: Number(l.qty) || 0,
    scanned_qty: Number(l.scanned_qty) || 0,
    item: l.item ?? null,
  })),
);
const hasScans = computed(() => scanItems.value.some((s) => s.scanned_qty > 0));
const { hasMisscans } = useMisscans(scanItems, () => []);

const { clearMisscans, isClearingMisscans } = useVanLoadingMutations();
const showClearMisscans = ref(false);
async function confirmClearMisscans() {
  if (!vl.value) return;
  await clearMisscans(vl.value.id);
  showClearMisscans.value = false;
}

function mapVanLoadingItems(lines: Record<string, any>[]) {
  return lines.map((l) => ({
    id: l.id,
    item_id: l.item_id || null,
    item_description: l.item_description,
    qty: Number(l.qty) || 0,
    uom: l.uom,
    conversion: Number(l.conversion) || 1,
    van_unit_price: Number(l.van_unit_price) || 0,
    van_unit_cost: Number(l.van_unit_cost) || 0,
  }));
}

const docForm = useDocumentForm<VanLoadingPayload>({
  formDefaults: {
    salesman_id: null,
    delivery_date: new Date().toISOString().slice(0, 10),
    location: "STOCKROOM",
    vehicle: "",
    vehicle_desc: "",
    area: "",
    route: null,
    remarks: "",
  },
  mapItems: mapVanLoadingItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

const returnItems = ref<Record<string, any>[]>([]);

watch(
  vl,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    Object.assign(form, {
      salesman_id: data.salesman_id ?? null,
      delivery_date: data.delivery_date,
      location: data.location,
      vehicle: data.vehicle,
      vehicle_desc: data.vehicle_desc,
      area: data.area,
      route: data.route,
      remarks: data.remarks,
    });
    lineItems.value = (data.lines || []).map((l: any) => {
      const line = {
        ...l,
        item_code: l.item?.code ?? "",
        item_description: l.item_description ?? l.item?.description ?? "",
      };
      coerceNumbers(line, [
        "qty",
        "conversion",
        "van_unit_price",
        "van_invoice_price",
        "van_unit_cost",
        "van_invoice_cost",
      ]);
      return line;
    });
    returnItems.value = (data.returns || []).map((r: any) => ({
      item_id: r.item_id,
      item_description: r.item_description,
      out_qty: Number(r.out_qty) || 0,
      in_qty: Number(r.in_qty) || 0,
    }));
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", vl);
provide("form", form);
provide("lineItems", lineItems);
provide("returnItems", returnItems);
provide("docForm", docForm);
</script>
