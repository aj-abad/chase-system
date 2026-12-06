<template>
  <div class="space-y-2">
    <UIFormSection title="Voucher Info" :default-open="true" :cols="3">
      <UISelect label="Kind" v-model="kind" :options="kindOptions" :readonly="readonly" />
      <UIInput label="Voucher Type" v-model="form.voucher_type" :readonly="readonly" />
      <UIDatePicker label="Date" v-model="form.date" :readonly="readonly" />

      <UISearchableSelect
        label="Vendor"
        v-model="form.vendor_id"
        v-model:search-term="vendorSearch"
        :options="vendorOptions"
        :is-searching="vendorSearching"
        :selected-label="vendorSelectedLabel"
        :readonly="readonly"
        async
        placeholder="Search vendor..."
        @select="(v) => onVendorSelect(v as number)" />
      <UIInput label="Pay To" v-model="form.pay_to" :readonly="readonly" />
      <UIInput label="Address" v-model="form.address" :readonly="readonly" />

      <UIInput label="Invoice No." v-model="form.invoice_no" :readonly="readonly" />
      <UIInput label="PO No." v-model="form.po_no" :readonly="readonly" />
      <UINumberInput label="Invoice Amount" v-model="form.invoice_amount" :readonly="readonly">
        <template #prepend>₱</template>
      </UINumberInput>

      <div class="col-span-full">
        <UITextarea label="Particulars" v-model="form.particulars" :readonly="readonly" />
      </div>
      <div v-if="isExpense" class="col-span-full">
        <UITextarea label="Particulars (cont.)" v-model="form.particulars_ext" :readonly="readonly" />
      </div>
    </UIFormSection>

    <UIFormSection title="Check / Disbursement" :default-open="true" :cols="3">
      <UIInput label="Bank" v-model="form.check_bank" :readonly="readonly" placeholder="CASH" />
      <template v-if="showCheckDetails">
        <UIInput label="Check No." v-model="form.check_no" :readonly="readonly" />
        <UIDatePicker label="Check Date" v-model="form.check_date" :readonly="readonly" />
      </template>
      <UIReadOnlyField label="Check Amount" :value="form.check_amount ?? 0" format="currency" />
    </UIFormSection>

    <UIFormSection title="References & Signatories" :default-open="false" :cols="3">
      <UIInput label="Project ID" v-model="form.project_id" :readonly="readonly" />
      <UIInput label="Project Name" v-model="form.project_name" :readonly="readonly" />
      <div />
      <UIInput label="Prepared By" v-model="form.prepared_by" :readonly="readonly" />
      <UIInput label="Checked By" v-model="form.checked_by" :readonly="readonly" />
      <UIInput label="Approved By" v-model="form.approved_by" :readonly="readonly" />
      <UIInput label="Received By" v-model="form.received_by" :readonly="readonly" />
    </UIFormSection>

    <p
      v-if="doc?.doc_status_name === 'CANCELLED' && doc?.cancelled_reason"
      class="rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
      <span class="text-black/60">Cancellation Reason:</span> {{ doc.cancelled_reason }}
    </p>
  </div>
</template>

<script setup lang="ts">
import type { Voucher } from "~/composables/api/types/voucher";

const { readonly = false } = defineProps<{ readonly?: boolean }>();

const form = inject<Partial<Voucher>>("form")!;
const doc = inject<Ref<Voucher | undefined>>("doc")!;

const readonlyRef = computed(() => readonly);

const kindOptions = [
  { value: "EXPENSE", label: "Expense" },
  { value: "SUPPLIER", label: "Supplier" },
];

// Kind drives is_expense ('Y'/'N') and the number-series prefix (E-/S-).
const kind = computed<string>({
  get: () => (form.is_expense === "Y" ? "EXPENSE" : "SUPPLIER"),
  set: (val) => {
    form.is_expense = val === "EXPENSE" ? "Y" : "N";
    if (!form.voucher_type) form.voucher_type = val;
  },
});

const isExpense = computed(() => form.is_expense === "Y");
const showCheckDetails = computed(
  () => !!form.check_bank && form.check_bank.toUpperCase() !== "CASH",
);

// Vendor — async server search over vendors, keyed by id.
const vendorSearch = ref("");
const {
  options: vendorOptions,
  isSearching: vendorSearching,
  selectedLabel: vendorSelectedLabel,
  onSelect: cacheVendorLabel,
} = useServerSearch("vendors", vendorSearch, {
  labelFn: (v: any) => v.name || v.vendor_code,
  valueFn: (v: any) => v.id,
  initialValue: computed(() => form.vendor_id),
  readonly: readonlyRef,
});

function onVendorSelect(value: number) {
  cacheVendorLabel(value);
  // Default Pay To to the vendor name when it's still blank.
  if (!form.pay_to) {
    const opt = vendorOptions.value.find((o) => String(o.value) === String(value));
    if (opt) form.pay_to = opt.label;
  }
}
</script>
