<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Transfer In" :rawEntityData="ti">
        <template #back-button>
          <UIBackButton to="/transactions/transfer-ins" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <TransferInActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <!-- Create from Transfer Out (new mode only) -->
        <div v-if="isNew" class="mx-2 rounded-xl border border-dashed border-black/20 bg-zinc-50/50 p-4">
          <h3 class="text-sm font-medium mb-3">Create from Transfer Out</h3>
          <div class="flex items-end gap-3">
            <UINumberInput label="Transfer Out #" v-model="toId" class="w-40" />
            <UIButton size="sm" :disabled="!toId || isLoadingTo" @click="loadFromTo">
              {{ isLoadingTo ? "Loading..." : "Load from TO" }}
            </UIButton>
          </div>
        </div>

        <TransferInHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="transferInLineConfig" />
        <SharedAuditLog v-if="!isNew" endpoint="transfer-ins" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  TransferInItemPayload,
  TransferInPayload,
} from "~/composables/api/types/transfer-in";
import { transferInLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const { $api } = useNuxtApp();
const isNew = computed(() => route.params.id === "new");

const { data: ti, suspense } = useTransferInQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "transfer-ins", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value ? "New Transfer In" : `Transfer In #${ti.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => ti.value?.doc_status_name ?? null);

function mapTransferInItems(lines: TransferInItemPayload[]): TransferInItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id || null,
    item_description: l.item_description || null,
    qty: Number(l.qty) || 0,
    uom: l.uom || null,
    conversion: Number(l.conversion) || 1,
  }));
}

const docForm = useDocumentForm<TransferInPayload>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    location: "STOCKROOM",
    supplier_id: null,
    branch_id: null,
    branch_location: "",
    ref_no: "",
    ref_date: null,
    remarks: "",
  },
  mapItems: mapTransferInItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  ti,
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

// --- Create from Transfer Out ---
const toId = ref<number | null>(null);
const isLoadingTo = ref(false);
async function loadFromTo() {
  if (!toId.value) return;
  isLoadingTo.value = true;
  try {
    const created: any = await $api(`/transfer-ins/from-transfer-out/${toId.value}`, {
      method: "POST",
    });
    navigateTo(`/transactions/transfer-ins/${created.id}`);
  } finally {
    isLoadingTo.value = false;
  }
}

provide("doc", ti);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
