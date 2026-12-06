<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Cashier Switching" :rawEntityData="sw">
        <template #back-button>
          <UIBackButton to="/cashier/switchings" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
        </template>
        <template #actions>
          <CashierSwitchingActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <UIFormSection title="Document Info" :default-open="true" :cols="3">
          <SharedSelectCustomer v-model="form.customer_id" :readonly="!isEditing" />
          <UIDatePicker label="Date" v-model="form.doc_date" :readonly="!isEditing" />
          <div class="col-span-full">
            <UITextarea label="Remarks" v-model="form.remarks" :readonly="!isEditing" />
            <p
              v-if="sw?.doc_status_name === 'CANCELLED'"
              class="mt-2 rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
              <span v-if="sw?.cancelled_reason">
                <span class="text-black/60">Cancellation Reason:</span> {{ sw.cancelled_reason }}
              </span>
              <span v-else> No cancellation reason provided. </span>
            </p>
          </div>
        </UIFormSection>

        <UIFormSection title="Withdrawn Cheque" :default-open="true" :cols="3">
          <template #prepend>
            <div v-if="isEditing && form.withdrawn_type === 'CHECK'" class="flex justify-end">
              <UIButton variant="secondary" size="sm" @click="showOpenRs = true">Open RS</UIButton>
            </div>
          </template>
          <UISelect
            label="Type"
            v-model="form.withdrawn_type"
            :options="typeOptions"
            :readonly="!isEditing" />
          <UINumberInput label="Amount" v-model="form.withdrawn_amount" :min="0" :readonly="!isEditing">
            <template #prepend>₱</template>
          </UINumberInput>
          <UISelect
            label="Cheque Class"
            v-model="form.withdrawn_check_class"
            :options="checkClassOptions"
            :readonly="!isEditing" />
          <div>
            <UIInput
              label="Cheque No."
              v-model="form.withdrawn_check_no"
              :readonly="!isEditing"
              @blur="validateWithdrawnCheque" />
            <p v-if="chequeError" class="mt-1 text-xs text-red-600">{{ chequeError }}</p>
            <p v-else-if="chequeChecked" class="mt-1 text-xs text-emerald-700">
              Cheque found on RS #{{ chequeChecked.remittance_id }}.
            </p>
          </div>
          <UIDatePicker label="Cheque Date" v-model="form.withdrawn_check_date" :readonly="!isEditing" />
          <UISearchableSelect
            label="Bank"
            v-model="form.withdrawn_bank"
            :options="bankOptions"
            placeholder="Select bank..."
            :readonly="!isEditing" />
        </UIFormSection>

        <UIFormSection title="Replacement" :default-open="true" :cols="3">
          <UISelect
            label="Type"
            v-model="form.replacement_type"
            :options="typeOptions"
            :readonly="!isEditing" />
          <UINumberInput label="Amount" v-model="form.replacement_amount" :min="0" :readonly="!isEditing">
            <template #prepend>₱</template>
          </UINumberInput>
          <UISelect
            label="Cheque Class"
            v-model="form.replacement_check_class"
            :options="checkClassOptions"
            :readonly="!isEditing" />
          <UIInput label="Cheque No." v-model="form.replacement_check_no" :readonly="!isEditing" />
          <UIDatePicker label="Cheque Date" v-model="form.replacement_check_date" :readonly="!isEditing" />
          <UISearchableSelect
            label="Bank"
            v-model="form.replacement_bank"
            :options="bankOptions"
            placeholder="Select bank..."
            :readonly="!isEditing" />
          <UISearchableSelect
            label="Deposit Account"
            v-model="form.replacement_deposit_account"
            :options="depositOptions"
            placeholder="Select deposit account..."
            :readonly="!isEditing" />
        </UIFormSection>

        <UIFormSection title="Deposit Reference" :default-open="false" :cols="3">
          <UINumberInput label="Deposit Doc No." v-model="form.deposit_doc_no" :readonly="!isEditing" />
          <UIDatePicker label="Deposit Date" v-model="form.deposit_date" :readonly="!isEditing" />
        </UIFormSection>

        <SharedAuditLog endpoint="cashier-switchings" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>

    <CashierSwitchingOpenRsModal
      v-model:open="showOpenRs"
      :customer-id="form.customer_id"
      @select="applyOpenRs" />
  </div>
</template>

<script setup lang="ts">
import type { CashierSwitching } from "~/composables/api/types/cashier-switching";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: sw, suspense } = useCashierSwitchingQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "cashier-switchings", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Cashier Switching";
    return `Cashier Switching #${sw.value?.legacy_doc_no ?? sw.value?.id ?? ""}`;
  }),
});

const docStatus = computed(() => sw.value?.doc_status_name ?? null);

// Verified against live legacy data: type is {CASH, CHECK}; cheque class is
// {ON US, LOCAL, MANILA}; banks/deposit accounts join existing lookups.
const typeOptions = [
  { value: "CASH", label: "Cash" },
  { value: "CHECK", label: "Cheque" },
];
const checkClassOptions = [
  { value: "ON US", label: "ON US" },
  { value: "LOCAL", label: "LOCAL" },
  { value: "MANILA", label: "MANILA" },
];

// banks.name holds the branch code (e.g. "CBC-LEG"); depository_accounts.bank
// holds the account label. Stored value stays the string code — no FK column.
const { records: bankRows } = useLookup("banks", undefined, { perPage: 100 });
const bankOptions = computed(() =>
  bankRows.value.map((b: any) => ({ value: b.name, label: b.name })).filter((o: any) => o.value),
);
const { records: depoRows } = useLookup("depository-accounts", undefined, { perPage: 100 });
const depositOptions = computed(() =>
  depoRows.value.map((d: any) => ({ value: d.bank, label: d.bank })).filter((o: any) => o.value),
);

const docForm = useDocumentForm<CashierSwitching>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    customer_id: null,
    remarks: "",
    withdrawn_type: "CASH",
    withdrawn_amount: 0,
    withdrawn_check_no: "",
    withdrawn_check_date: null,
    withdrawn_bank: "",
    withdrawn_check_class: "",
    replacement_type: "CHECK",
    replacement_amount: 0,
    replacement_check_no: "",
    replacement_check_date: null,
    replacement_bank: "",
    replacement_check_class: "",
    replacement_deposit_account: "",
    deposit_doc_no: null,
    deposit_date: null,
  },
});
const { form, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  sw,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    const { id, customer, doc_status_id, doc_status_name, created_at, updated_at, created_by, ...fields } =
      data;
    Object.assign(form, fields);
    coerceNumbers(form, ["customer_id", "withdrawn_amount", "replacement_amount", "deposit_doc_no"]);
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

// ---- [Open RS] + the withdrawal guards ------------------------------------
// The server refuses the same two cases at save; asking here is only so the
// cashier hears it at the field instead of after filling the whole form.
const showOpenRs = ref(false);
const chequeError = ref<string | null>(null);
const chequeChecked = ref<Record<string, any> | null>(null);
const { $api } = useNuxtApp();

function applyOpenRs(line: Record<string, any>) {
  form.withdrawn_type = "CHECK";
  form.withdrawn_check_no = line.check_no;
  form.withdrawn_check_date = line.check_date;
  form.withdrawn_bank = line.bank ?? "";
  form.withdrawn_amount = Number(line.amount) || 0;
  chequeError.value = null;
  chequeChecked.value = line;
}

async function validateWithdrawnCheque() {
  chequeError.value = null;
  chequeChecked.value = null;

  if (form.withdrawn_type !== "CHECK" || !form.withdrawn_check_no) return;

  const result = await $api<{ valid: boolean; message: string | null; cheque: any }>(
    "/cashier-switchings/validate-cheque",
    {
      params: {
        customer_id: form.customer_id ?? undefined,
        check_no: form.withdrawn_check_no,
        exclude_id: isNew.value ? undefined : route.params.id,
      },
    },
  );

  if (result.valid) {
    chequeChecked.value = result.cheque;
  } else {
    chequeError.value = result.message;
  }
}

provide("doc", sw);
provide("form", form);
provide("docForm", docForm);
</script>
