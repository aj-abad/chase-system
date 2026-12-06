<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Damage Memo" :rawEntityData="dm">
        <template #back-button>
          <UIBackButton to="/transactions/damage-memos" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
          <SharedPayStatusBadge v-if="dm?.pay_status_name" :pay-status="dm.pay_status_name" class="ml-2" />
        </template>
        <template #actions>
          <DamageMemoActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <DamageMemoHeader :readonly="!isEditing" />
        <SharedLineItemTable :readonly="!isEditing" :config="damageMemoLineConfig" />
        <SharedAuditLog v-if="!isNew" endpoint="damage-memos" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type { DamageMemoItemPayload, DamageMemoPayload } from "~/composables/api/types/damage-memo";
import { damageMemoLineConfig } from "~/components/Shared/LineItemTable/configs";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: dm, suspense } = useDamageMemoQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "damage-memos", id: () => route.params.id as string });
}

useHead({
  title: computed(() =>
    isNew.value ? "New Damage Memo" : `Damage Memo #${dm.value?.id ?? ""}`,
  ),
});

const docStatus = computed(() => dm.value?.doc_status_name ?? null);

function mapDamageMemoItems(lines: DamageMemoItemPayload[]): DamageMemoItemPayload[] {
  return lines.map((l) => ({
    item_id: l.item_id || null,
    item_description: l.item_description || null,
    qty: Number(l.qty) || 0,
    uom: l.uom || null,
    conversion: Number(l.conversion) || 1,
    price: Number(l.price) || 0,
    return_type: l.return_type || "B.O.",
    discount_1: Number(l.discount_1) || 0,
    discount_2: Number(l.discount_2) || 0,
    discount_3: Number(l.discount_3) || 0,
    discount_4: Number(l.discount_4) || 0,
    discount_5: Number(l.discount_5) || 0,
    discount_additional: Number(l.discount_additional) || 0,
  }));
}

const docForm = useDocumentForm<DamageMemoPayload>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    supplier_id: null,
    location: "STOCKROOM",
    rr_no: null,
    ref_no: "",
    doc_type: "",
    remarks: "",
  },
  mapItems: mapDamageMemoItems as (lines: any[]) => any[],
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  dm,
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
      supplier_id: data.supplier_id,
      location: data.location,
      rr_no: data.rr_no,
      ref_no: data.ref_no,
      doc_type: data.doc_type,
      remarks: data.remarks,
    });
    lineItems.value = (data.items || []).map((item: any) => {
      const line = {
        ...item,
        item_code: item.item?.code ?? "",
        item_description: item.item_description ?? item.item?.description ?? "",
      };
      coerceNumbers(line, [
        "qty",
        "conversion",
        "price",
        "amount",
        "discount_1",
        "discount_2",
        "discount_3",
      ]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", dm);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
