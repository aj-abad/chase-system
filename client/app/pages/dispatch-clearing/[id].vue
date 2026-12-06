<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Dispatch Clearing" :rawEntityData="dc">
        <template #back-button>
          <UIBackButton to="/dispatch-clearing" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="status" :docStatus="status" class="ml-2" />
          <span
            v-if="dc?.is_surrendered"
            class="ml-2 inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-900">
            A/R surrendered
          </span>
        </template>
        <template #actions>
          <DispatchClearingActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <UIFormSection title="Document Info" :default-open="true" :cols="3">
          <UIDatePicker label="Doc Date" v-model="form.doc_date" :readonly="!isEditing" />
          <UIDatePicker label="Delivery Date" v-model="form.delivery_date" :readonly="!isEditing" />
          <UISelect
            label="Location"
            v-model="form.location"
            :options="locationOptions"
            :readonly="!isEditing" />

          <UINumberInput label="WRR Doc #" v-model="form.wrr_doc" :min="0" :readonly="!isNew" />
          <!-- Required: every WRR goes through the cashier on an RS, even for
               zero; the RS amount is what the clearing applies. -->
          <UINumberInput label="Remittance Slip #" v-model="form.rs_doc" :min="0" required :readonly="!isNew" />
          <UINumberInput label="Charge Doc #" v-model="form.charge_doc" :min="0" :readonly="!isEditing" />

          <SharedSelectTeamLead v-model="form.team_lead_id" :readonly="!isEditing" />

          <div v-if="dc?.status === 'CANCELLED'" class="col-span-full">
            <p class="rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
              <span v-if="dc?.cancelled_reason">
                <span class="text-black/60">Cancellation Reason:</span> {{ dc.cancelled_reason }}
              </span>
              <span v-else>No cancellation reason provided.</span>
            </p>
          </div>
        </UIFormSection>

        <template v-if="!isNew">
          <DispatchClearingSummary />
          <DispatchClearingLines />
          <SharedAuditLog endpoint="dispatch-clearings" :id="route.params.id?.toString()!" />
        </template>
        <p v-else class="px-1 text-sm text-black/50">
          Reconciliation lines are filled automatically from the WRR once the clearing is created.
        </p>
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type { DispatchClearingPayload } from "~/composables/api/types/dispatch-clearing";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: dc, suspense } = useDispatchClearingQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "dispatch-clearings", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Dispatch Clearing";
    return `Dispatch Clearing #${dc.value?.id ?? ""}`;
  }),
});

const status = computed(() => dc.value?.status ?? null);

const locationOptions = [
  { value: "STOCKROOM", label: "Stockroom" },
  { value: "SELLING AREA", label: "Selling Area" },
];

const docForm = useDocumentForm<DispatchClearingPayload>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    delivery_date: null,
    location: null,
    wrr_doc: null,
    rs_doc: null,
    charge_doc: null,
    team_lead_id: null,
  },
});
const { form, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  dc,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    form.doc_date = (data.doc_date ?? "").slice(0, 10);
    form.delivery_date = data.delivery_date ? data.delivery_date.slice(0, 10) : null;
    form.location = data.location ?? null;
    form.wrr_doc = data.wrr_doc;
    form.rs_doc = data.rs_doc;
    form.charge_doc = data.charge_doc;
    form.team_lead_id = data.team_lead_id;
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

provide("doc", dc);
provide("form", form);
provide("docForm", docForm);
</script>
