<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Voucher" :rawEntityData="voucherDisplay">
        <template #back-button>
          <UIBackButton to="/accounting/vouchers" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
          <span
            v-if="form.is_expense"
            class="rounded px-1.5 py-0.5 text-xs ml-2"
            :class="
              form.is_expense === 'Y'
                ? 'bg-purple-100 text-purple-700'
                : 'bg-sky-100 text-sky-700'
            ">
            {{ form.is_expense === "Y" ? "Expense" : "Supplier" }}
          </span>
        </template>
        <template #actions>
          <VoucherActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <VoucherHeader :readonly="!isEditing" />
        <VoucherInvoicesGrid v-if="form.is_expense !== 'Y'" :readonly="!isEditing" />
        <VoucherAccountsGrid :readonly="!isEditing" />
        <VoucherNatureGrid inject-key="deductions" title="Deductions" :readonly="!isEditing" />
        <VoucherNatureGrid inject-key="adjustments" title="Adjustments" :readonly="!isEditing" />
        <VoucherSummary />
        <SharedAuditLog endpoint="vouchers" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import type {
  Voucher,
  VoucherAccountPayload,
  VoucherInvoiceLinePayload,
  VoucherNatureLinePayload,
} from "~/composables/api/types/voucher";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: voucher, suspense } = useVoucherQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "vouchers", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Voucher";
    return `Voucher ${voucher.value?.voucher_code ?? voucher.value?.legacy_voucher_no ?? voucher.value?.id ?? ""}`;
  }),
});

// TopBar shows voucher_code in preference to the raw id.
const voucherDisplay = computed(() =>
  voucher.value
    ? { ...voucher.value, id: voucher.value.voucher_code ?? voucher.value.legacy_voucher_no }
    : voucher.value,
);

const docStatus = computed(() => voucher.value?.doc_status_name ?? null);

const form = reactive<Partial<Voucher>>({
  date: new Date().toISOString().slice(0, 10),
  is_expense: "N",
  has_ewt: "N",
  voucher_type: "SUPPLIER",
  vendor_id: null,
  pay_to: "",
  address: "",
  particulars: "",
  particulars_ext: "",
  invoice_no: "",
  po_no: "",
  check_bank: "CASH",
  check_no: "",
  check_date: null,
  prepared_by: "",
  checked_by: "",
  approved_by: "",
  received_by: "",
  project_id: "",
  project_name: "",
  invoice_amount: 0,
});

const accounts = ref<VoucherAccountPayload[]>([]);
const deductions = ref<VoucherNatureLinePayload[]>([]);
const adjustments = ref<VoucherNatureLinePayload[]>([]);
const invoices = ref<VoucherInvoiceLinePayload[]>([]);

// This module predates `useDocumentForm` (the header is a plain reactive plus
// four line-array refs), so the readonly-by-default edit gate is hand-rolled
// here to match the shared `docForm` surface the Actions bar consumes
// (`isEditing` + `beginEdit`/`cancelEdit`/`endEdit`). A snapshot of the header
// and every line set is taken on `beginEdit` and restored on `cancelEdit`.
const isEditing = ref(false);
const clone = <V,>(v: V): V => JSON.parse(JSON.stringify(v));
let editSnapshot: {
  form: Partial<Voucher>;
  accounts: VoucherAccountPayload[];
  deductions: VoucherNatureLinePayload[];
  adjustments: VoucherNatureLinePayload[];
  invoices: VoucherInvoiceLinePayload[];
} | null = null;
const docForm = {
  isEditing,
  beginEdit() {
    editSnapshot = {
      form: clone({ ...form }),
      accounts: clone(accounts.value),
      deductions: clone(deductions.value),
      adjustments: clone(adjustments.value),
      invoices: clone(invoices.value),
    };
    isEditing.value = true;
  },
  cancelEdit() {
    if (editSnapshot) {
      Object.assign(form, editSnapshot.form);
      accounts.value = editSnapshot.accounts;
      deductions.value = editSnapshot.deductions;
      adjustments.value = editSnapshot.adjustments;
      invoices.value = editSnapshot.invoices;
      editSnapshot = null;
    }
    isEditing.value = false;
  },
  endEdit() {
    editSnapshot = null;
    isEditing.value = false;
  },
};

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  voucher,
  (data) => {
    if (!data) return;
    const {
      accounts: accountLines,
      deductions: deductionLines,
      adjustments: adjustmentLines,
      vendor_invoices: invoiceLines,
      id,
      doc_status_id,
      doc_status_name,
      vendor,
      creator,
      ...fields
    } = data;
    Object.assign(form, fields);
    coerceNumbers(form, [
      "amount",
      "invoice_amount",
      "deduction_amount",
      "adjustment_amount",
      "ewt_amount",
      "check_amount",
    ]);
    accounts.value = (accountLines || []).map((a: any) => {
      const line = { ...a, account_title: a.chartAccount?.account_title ?? a.account_title };
      coerceNumbers(line, ["debit", "credit"]);
      return line;
    });
    const mapNatureLines = (rows: any[]) =>
      (rows || []).map((r: any) => {
        const line = { ...r };
        coerceNumbers(line, ["amount"]);
        return line;
      });
    deductions.value = mapNatureLines(deductionLines);
    adjustments.value = mapNatureLines(adjustmentLines);
    invoices.value = (invoiceLines || []).map((r: any) => {
      const line = { ...r };
      coerceNumbers(line, ["amount", "net_amount", "ewt_amount"]);
      return line;
    });
  },
  { immediate: true },
);

provide("doc", voucher);
provide("docForm", docForm);
provide("form", form);
provide("accounts", accounts);
provide("deductions", deductions);
provide("adjustments", adjustments);
provide("invoices", invoices);
</script>
