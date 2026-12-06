<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Cheque" :rawEntityData="cheque">
        <template #back-button>
          <UIBackButton to="/account-receivables/cheques" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
          <span v-if="cheque?.status" class="ml-2 text-xs font-medium text-black/50">
            {{ cheque.status }}
          </span>
        </template>
        <template #actions>
          <ChequeActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <UIFormSection title="Document Info" :default-open="true" :cols="3">
          <SharedSelectCustomer v-model="form.customer_id" :readonly="!isEditing" />
          <UIDatePicker label="Received Date" v-model="form.received_date" :readonly="!isEditing" />
          <UINumberInput label="Amount" v-model="form.amount" :min="0" :readonly="!isEditing">
            <template #prepend>₱</template>
          </UINumberInput>
          <div class="col-span-full">
            <UITextarea label="Remarks" v-model="form.remarks" :readonly="!isEditing" />
            <p
              v-if="cheque?.doc_status_name === 'CANCELLED'"
              class="mt-2 rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
              <span v-if="cheque?.cancelled_reason">
                <span class="text-black/60">Cancellation Reason:</span> {{ cheque.cancelled_reason }}
              </span>
              <span v-else> No cancellation reason provided. </span>
            </p>
          </div>
        </UIFormSection>

        <UIFormSection title="Cheque Details" :default-open="true" :cols="3">
          <UIInput label="Cheque No." v-model="form.cheque_no" :readonly="!isEditing" />
          <UISearchableSelect
            label="Bank"
            v-model="form.bank"
            :options="bankOptions"
            placeholder="Select bank..."
            :readonly="!isEditing" />
          <div class="flex items-end">
            <span class="text-xs font-medium" :class="isPostdated ? 'text-purple-700' : 'text-black/50'">
              {{ isPostdated ? "POSTDATED" : "CURRENT" }}
            </span>
          </div>
          <UIDatePicker label="Cheque Date" v-model="form.cheque_date" :readonly="!isEditing" />
          <UIDatePicker
            label="Maturity Date"
            v-model="form.maturity_date"
            :readonly="!isEditing"
            hint="Leave blank for current-dated cheques" />
        </UIFormSection>

        <UIFormSection title="Applied To (Sales Invoices)" :default-open="true" :cols="1">
          <div class="space-y-2">
            <div
              v-for="(line, i) in applications"
              :key="i"
              class="flex items-end gap-3">
              <UIInput
                label="SI Number"
                v-model="line.si_number"
                container-class="flex-1"
                :readonly="!isEditing"
                placeholder="Sales invoice no." />
              <UINumberInput
                label="Amount"
                v-model="line.amount"
                :min="0"
                container-class="w-40"
                :readonly="!isEditing">
                <template #prepend>₱</template>
              </UINumberInput>
              <UIButton
                v-if="isEditing"
                variant="destructive"
                size="sm"
                class="mb-1"
                @click="removeLine(i)">
                <PhTrash weight="bold" />
              </UIButton>
            </div>

            <UIButton v-if="isEditing" variant="secondary" size="sm" @click="addLine">
              <template #prepend><PhPlus weight="bold" /></template>
              <span class="text-xs">Add invoice</span>
            </UIButton>

            <div class="flex justify-end gap-6 pt-2 text-sm tabular-nums">
              <span class="text-black/50">
                Applied: <span class="font-medium text-black/80">{{ formatCurrency(appliedTotal) }}</span>
              </span>
              <span :class="remaining === 0 ? 'text-emerald-700' : 'text-amber-700'">
                Unapplied: <span class="font-medium">{{ formatCurrency(remaining) }}</span>
              </span>
            </div>
          </div>
        </UIFormSection>

        <UIFormSection
          v-if="cheque?.status"
          title="Clearing & Deposit"
          :default-open="true"
          :cols="3">
          <UIReadOnlyField label="Clearing Status" :value="cheque.status" />
          <UIReadOnlyField label="Depository Account" :value="cheque.depository_account || '—'" />
          <UIReadOnlyField label="Deposited" :value="formatDate(cheque.deposited_date) || '—'" />
          <UIReadOnlyField label="Cleared" :value="formatDate(cheque.cleared_date) || '—'" />
          <UIReadOnlyField label="Bounced" :value="formatDate(cheque.bounced_date) || '—'" />
          <UIReadOnlyField label="Bounce Reason" :value="cheque.bounce_reason || '—'" />
          <div v-if="cheque.replacement_cheque_id" class="col-span-full text-sm">
            <span class="text-black/50">Replaced by:</span>
            <NuxtLink
              :to="`/account-receivables/cheques/${cheque.replacement_cheque_id}`"
              class="ml-1 font-medium text-blue-700 hover:underline">
              Cheque #{{ cheque.replacement_cheque_id }}
            </NuxtLink>
          </div>
        </UIFormSection>

        <SharedAuditLog endpoint="cheques" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhTrash } from "@phosphor-icons/vue";
import type { Cheque, ChequeApplicationPayload, ChequePayload } from "~/composables/api/types/cheque";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: cheque, suspense } = useChequeQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "cheques", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Cheque";
    return `Cheque #${cheque.value?.id ?? ""}`;
  }),
});

const { formatCurrency, formatDate } = useFormatters();

const docStatus = computed(() => cheque.value?.doc_status_name ?? null);

// banks.name holds the branch code (e.g. "CBC-LEG"); stored value is the string.
const { records: bankRows } = useLookup("banks", undefined, { perPage: 100 });
const bankOptions = computed(() =>
  bankRows.value.map((b: any) => ({ value: b.name, label: b.name })).filter((o: any) => o.value),
);

// Header fields run through useDocumentForm so the page gets optimistic-
// concurrency baked in (frozen baseline + changed-only patch). `applications`
// is a wholesale-replaced line set, not a mergeable header field, so it stays
// out of the form and is tracked separately below.
type ChequeHeader = Omit<ChequePayload, "applications">;
const docForm = useDocumentForm<ChequeHeader>({
  formDefaults: {
    cheque_no: "",
    customer_id: null,
    bank: "",
    cheque_date: new Date().toISOString().slice(0, 10),
    maturity_date: null,
    received_date: new Date().toISOString().slice(0, 10),
    amount: 0,
    remarks: "",
  },
});
const { form, isEditing } = docForm;

const applications = ref<ChequeApplicationPayload[]>([]);
// Serialized snapshot of the applications the form is based on; lets the update
// branch send the `applications` block only when the user actually edited it.
let applicationsBaseline = "[]";
const applicationsJson = () =>
  JSON.stringify(
    applications.value.map((a) => ({ si_number: a.si_number ?? "", amount: Number(a.amount) || 0 })),
  );
const applicationsDirty = () => applicationsJson() !== applicationsBaseline;

function applyApplications(data: Cheque) {
  applications.value = (data.applications ?? []).map((a) => ({
    si_number: a.si_number ?? "",
    amount: Number(a.amount ?? 0),
  }));
  applicationsBaseline = applicationsJson();
}

watch(
  cheque,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote() || applicationsDirty()) {
      docForm.markRemoteChanged();
      return;
    }
    Object.assign(form, {
      cheque_no: data.cheque_no ?? "",
      customer_id: data.customer_id,
      bank: data.bank ?? "",
      cheque_date: data.cheque_date,
      maturity_date: data.maturity_date,
      received_date: data.received_date,
      amount: Number(data.amount ?? 0),
      remarks: data.remarks ?? "",
    });
    applyApplications(data);
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

const isPostdated = computed(
  () => !!form.maturity_date && !!form.cheque_date && form.maturity_date > form.cheque_date,
);

const appliedTotal = computed(() =>
  applications.value.reduce((sum, l) => sum + (Number(l.amount) || 0), 0),
);
const remaining = computed(() => Number((Number(form.amount || 0) - appliedTotal.value).toFixed(2)));

function addLine() {
  applications.value.push({ si_number: "", amount: 0 });
}
function removeLine(i: number) {
  applications.value.splice(i, 1);
}

/**
 * Build the cheque save body. On create the full document goes up. On update we
 * send only changed header fields + the baseline (so the server can field-merge
 * concurrent edits), plus the `applications` block only when the user edited it.
 * After a successful save the caller re-baselines from the response.
 */
function buildBody(forCreate: boolean): Record<string, any> {
  if (forCreate) {
    return { ...form, applications: applications.value };
  }
  const body = docForm.buildPatch();
  if (applicationsDirty()) {
    body.applications = applications.value;
  }
  return body;
}

function rebaseline(updated: Cheque) {
  docForm.captureBaseline(updated as { updated_at?: string | null });
  applyApplications(updated);
}

// Edit-gate wrapper: `applications` lives outside `useDocumentForm`, so begin/
// cancel must also snapshot/restore that line set. The header begin/cancel/end
// is delegated to the real docForm; `isEditing` is shared so the page's
// `:readonly` and the Actions bar read the same flag.
let applicationsEditSnapshot: ChequeApplicationPayload[] | null = null;
const chequeEditor = {
  isEditing: docForm.isEditing,
  beginEdit() {
    applicationsEditSnapshot = JSON.parse(JSON.stringify(applications.value));
    docForm.beginEdit();
  },
  cancelEdit() {
    if (applicationsEditSnapshot) {
      applications.value = applicationsEditSnapshot;
      applicationsEditSnapshot = null;
    }
    docForm.cancelEdit();
  },
  endEdit() {
    applicationsEditSnapshot = null;
    docForm.endEdit();
  },
};

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) chequeEditor.beginEdit();

provide("doc", cheque);
provide("docForm", chequeEditor);
provide("chequeForm", { buildBody, rebaseline });
</script>
