<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Remittance Slip" :rawEntityData="rs">
        <template #back-button>
          <UIBackButton to="/cashier/remittances" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
          <span
            v-if="form.rs_type"
            class="rounded px-1.5 py-0.5 text-xs ml-2"
            :class="
              form.rs_type === 'INVOICE'
                ? 'bg-blue-100 text-blue-700'
                : form.rs_type === 'COLLECTION'
                  ? 'bg-emerald-100 text-emerald-700'
                  : 'bg-zinc-100 text-zinc-700'
            ">
            {{ form.rs_type }}
          </span>
          <span
            v-if="rs?.deposit_tag"
            class="inline-flex items-center gap-1.5 text-xs ml-2 text-emerald-600">
            <span class="size-1.5 rounded-full bg-emerald-500" />
            Deposited
          </span>
        </template>
        <template #actions>
          <RemittanceActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <!-- Header Info -->
        <UIFormSection title="Remittance Info" :default-open="true" :cols="3">
          <UISelect
            label="RS Type"
            :model-value="form.rs_type"
            @update:model-value="form.rs_type = $event"
            :options="[
              { value: 'INVOICE', label: 'Invoice' },
              { value: 'OPEN', label: 'Open' },
              { value: 'COLLECTION', label: 'Collection' },
            ]"
            :readonly="!isEditing" />
          <UINumberInput v-if="form.rs_type === 'INVOICE'" label="WRR #" v-model="form.ref_no" :readonly="!isEditing" :min="1" />
          <UINumberInput v-if="form.rs_type === 'COLLECTION'" label="AR List #" v-model="form.arl_no" :readonly="!isEditing" :min="1" />
          <UIDatePicker label="Date" v-model="form.pr_date" :readonly="!isEditing" />
          <UIInput
            v-if="!isEditing && !form.salesman_id"
            label="Salesman"
            :model-value="form.salesman_name || '—'"
            readonly />
          <UISearchableSelect
            v-else
            label="Salesman"
            v-model="form.salesman_id"
            :options="salesmanOptions"
            placeholder="Select salesman..."
            :readonly="!isEditing"
            async
            v-model:search-term="salesmanSearch"
            :is-searching="isSearchingSalesmen"
            :selected-label="selectedSalesmanLabel"
            @select="onSalesmanSelect" />
          <UISearchableSelect
            label="AR Manager"
            v-model="form.ar_manager_code"
            :options="userOptions"
            placeholder="Select AR manager..."
            :readonly="!isEditing" />
          <UIInput label="Transaction Type" v-model="form.transaction_type" :readonly="!isEditing" />
          <UIInput label="Remarks" v-model="form.remarks" :readonly="!isEditing" />
        </UIFormSection>

        <!-- Cash Denomination Grid -->
        <RemittanceCashDenominationTable />
        <!-- Cheque Entry Table -->
        <div>
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-medium">Cheque Entries</h3>
            <UIButton v-if="isEditing" @click="addCheque" size="xs">
              <template #prepend><PhPlus weight="bold" class="size-3" /></template>
              Add Cheque
            </UIButton>
          </div>

          <div class="rounded-xl border border-black/10 overflow-hidden">
            <table class="w-full text-xs">
              <thead class="bg-zinc-50">
                <tr>
                  <th class="th-sm text-left w-10">#</th>
                  <th class="th-sm text-left">Type</th>
                  <th class="th-sm text-left">Bank</th>
                  <th class="th-sm text-left">Account No.</th>
                  <th class="th-sm text-left">Account Name</th>
                  <th class="th-sm text-left">Check No.</th>
                  <th class="th-sm text-left">Check Date</th>
                  <th class="th-sm text-right">Amount (₱)</th>
                  <th v-if="isEditing" class="px-3 py-2 w-10"></th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(chk, index) in chequeItems"
                  :key="index"
                  class="border-t border-black/5">
                  <td class="px-3 py-2 text-black/40">{{ index + 1 }}</td>
                  <td class="px-3 py-2">
                    <UISelect
                      v-if="isEditing"
                      sr-only
                      label="Type"
                      v-model="chk.payment_type"
                      :options="paymentTypeOptions"
                      class="text-xs w-24" />
                    <span v-else>{{ chk.payment_type }}</span>
                  </td>
                  <td class="px-3 py-2">
                    <UISearchableSelect
                      v-if="isEditing"
                      sr-only
                      label="Bank"
                      v-model="chk.bank"
                      :options="bankOptions"
                      class="text-xs" />
                    <span v-else>{{ chk.bank }}</span>
                  </td>
                  <td class="px-3 py-2">
                    <UIInput
                      v-if="isEditing"
                      sr-only
                      label="Account No."
                      v-model="chk.account_no"
                      class="text-xs w-28" />
                    <span v-else>{{ chk.account_no }}</span>
                  </td>
                  <td class="px-3 py-2">
                    <UIInput
                      v-if="isEditing"
                      sr-only
                      label="Account Name"
                      v-model="chk.account_name"
                      class="text-xs" />
                    <span v-else>{{ chk.account_name }}</span>
                  </td>
                  <td class="px-3 py-2">
                    <UIInput
                      v-if="isEditing"
                      sr-only
                      label="Check No."
                      v-model="chk.check_no"
                      class="text-xs w-24" />
                    <span v-else>{{ chk.check_no }}</span>
                  </td>
                  <td class="px-3 py-2">
                    <UIDatePicker
                      v-if="isEditing"
                      sr-only
                      label="Check Date"
                      v-model="chk.check_date" />
                    <span v-else>{{ formatDate(chk.check_date) }}</span>
                  </td>
                  <td class="px-3 py-2 text-right">
                    <UINumberInput
                      v-if="isEditing"
                      sr-only
                      label="Amount"
                      v-model="chk.amount"
                      :min="0"
                      class="text-xs text-right w-24" />
                    <span v-else class="tabular-nums">{{ formatCurrency(chk.amount) }}</span>
                  </td>
                  <td v-if="isEditing" class="px-3 py-2 text-center">
                    <button
                      class="text-black/30 hover:text-red-600 cursor-pointer"
                      @click="chequeItems.splice(index, 1)">
                      <PhTrash class="size-3.5" />
                    </button>
                  </td>
                </tr>
                <tr v-if="chequeItems.length === 0">
                  <td :colspan="isEditing ? 9 : 8" class="px-3 py-6 text-center text-black/40">
                    No cheque entries.
                  </td>
                </tr>
                <tr
                  v-if="chequeItems.length > 0"
                  class="border-t-2 border-black/20 bg-zinc-50 font-semibold">
                  <td colspan="7" class="px-3 py-2 text-right">Total Cheques</td>
                  <td
                    class="px-3 py-2 text-right tabular-nums"
                    :class="
                      chequeTotal !== Number(form.cheque || 0) && isEditing ? 'text-red-600' : ''
                    ">
                    {{ formatCurrency(chequeTotal) }}
                  </td>
                  <td v-if="isEditing"></td>
                </tr>
              </tbody>
            </table>
          </div>
          <p
            v-if="isEditing && chequeItems.length > 0 && chequeTotal !== Number(form.cheque || 0)"
            class="text-xs text-red-600 mt-1">
            Cheque total ({{ formatCurrency(chequeTotal) }}) does not match cheque amount ({{
              formatCurrency(Number(form.cheque || 0))
            }}).
          </p>
        </div>

        <!-- Summary -->
        <UIFormSection title="Payment Summary" :default-open="true" :cols="3">
          <!-- Derived from the Cash Breakdown above (see CashDenominationTable). -->
          <UIReadOnlyField label="Cash" :value="Number(form.cash || 0)" format="number" />
          <UINumberInput label="Cheque" v-model="form.cheque" :readonly="!isEditing">
            <template #prepend>₱</template>
          </UINumberInput>
          <UINumberInput label="PR Amount" v-model="form.pr_amount" :readonly="!isEditing">
            <template #prepend>₱</template>
          </UINumberInput>
          <UIReadOnlyField
            label="Computed Total"
            :value="Number(form.cash || 0) + Number(form.cheque || 0)"
            format="number" />
          <UIReadOnlyField
            v-if="!isNew"
            label="Deposit Tag"
            :value="form.deposit_tag ? 'Yes' : 'No'" />
        </UIFormSection>
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhTrash } from "@phosphor-icons/vue";
import type { RemittanceChequeItemPayload } from "~/composables/api/types/remittance";

const route = useRoute();

const isNew = computed(() => route.params.id === "new");

const { data: rs, suspense } = useRemittanceQuery(route.params.id as string);
if (!isNew.value) await suspense();

const docStatus = computed(() => rs.value?.doc_status_name ?? null);

const paymentTypeOptions = [
  { value: "LOCAL", label: "LOCAL" },
  { value: "GLOCAL", label: "GLOCAL" },
  { value: "ON US", label: "ON US" },
  { value: "REGIONAL", label: "REGIONAL" },
  { value: "CAT", label: "CAT" },
];

const docForm = useDocumentForm<Record<string, any>>({
  formDefaults: {
    pr_date: new Date().toISOString().slice(0, 10),
    rs_type: "INVOICE",
    ref_no: null,
    arl_no: null,
    salesman_id: null,
    ar_manager_code: "",
    ar_manager_name: "",
    transaction_type: "",
    remarks: "",
    cash: 0,
    cheque: 0,
    pr_amount: 0,
    denom_1000: 0,
    denom_500: 0,
    denom_200: 0,
    denom_100: 0,
    denom_50: 0,
    denom_20: 0,
    denom_10: 0,
    denom_5: 0,
    denom_1: 0,
    denom_coins: 0,
  },
});
const { form, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

const chequeItems = ref<RemittanceChequeItemPayload[]>([]);

const salesmanSearch = ref("");
const {
  options: salesmanOptions,
  isSearching: isSearchingSalesmen,
  selectedLabel: selectedSalesmanLabel,
  onSelect: onSalesmanSelect,
} = useServerSearch("salesmen", salesmanSearch, {
  labelFn: (s: any) => `${s.code} — ${s.name}`,
  valueFn: (s: any) => s.id,
  initialValue: computed(() => form.salesman_id),
  readonly: computed(() => !isEditing.value),
});
const { records: users } = useLookup("users");
const userOptions = computed(() =>
  users.value.map((u: any) => ({ value: u.code, label: `${u.code} — ${u.name}` })),
);
const { records: banks } = useLookup("banks");
const bankOptions = computed(() =>
  banks.value.map((b: any) => ({
    value: b.name || b.code,
    label: `${b.code} — ${b.name || ""}`.trim(),
  })),
);

watch(
  rs,
  (data) => {
    if (!data) return;
    // Don't clobber the user's in-progress edits when a realtime refetch lands;
    // flag it instead so a save can field-merge against the frozen baseline.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    const { items, id, doc_status_id, doc_status_name, deposit_tag, ...fields } = data;
    Object.assign(form, fields);
    coerceNumbers(form, [
      "cash",
      "cheque",
      "pr_amount",
      "denom_1000",
      "denom_500",
      "denom_200",
      "denom_100",
      "denom_50",
      "denom_20",
      "denom_10",
      "denom_5",
      "denom_1",
      "denom_coins",
    ]);
    chequeItems.value = (items || []).map((item: any) => {
      const line = { ...item };
      coerceNumbers(line, ["amount"]);
      return line;
    });
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

const chequeTotal = computed(
  () => Math.round(chequeItems.value.reduce((s, c) => s + (Number(c.amount) || 0), 0) * 100) / 100,
);

function addCheque() {
  chequeItems.value.push({
    payment_type: "LOCAL",
    bank: null,
    account_no: null,
    account_name: null,
    check_no: "",
    check_date: null,
    amount: 0,
    customer_code: null,
    company: null,
  });
}

const { formatCurrency, formatDate } = useFormatters();

provide("doc", rs);
provide("form", form);
provide("lineItems", chequeItems);
provide("isEditing", isEditing);
provide("docForm", docForm);
</script>
