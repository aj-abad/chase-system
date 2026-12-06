<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Credit Memo" :rawEntityData="cm" :entityNumber="cm?.id">
        <template #back-button>
          <UIBackButton to="/transactions/credit-memos" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :doc-status="docStatus" class="ml-2" />
          <span
            v-if="form.doc_type"
            class="rounded px-1.5 py-0.5 text-xs ml-2"
            :class="
              form.doc_type === 'GOOD'
                ? 'bg-emerald-100 text-emerald-700'
                : 'bg-red-100 text-red-700'
            ">
            {{ returnTypeLabel(form.doc_type) }}
          </span>
          <SharedPayStatusBadge v-if="cm?.pay_status_name" :pay-status="cm.pay_status_name" class="ml-2" />
        </template>
        <template #actions>
          <UIButton v-if="docStatus === 'OPEN' && !isEditing" @click="postCM"> Post </UIButton>
          <UIButton
            v-if="docStatus === 'OPEN' && !isEditing"
            @click="showCancelModal = true"
            variant="destructive">
            Cancel CM
          </UIButton>
          <UIButton v-if="statusEditable && !isEditing" @click="beginEdit">
            <template #prepend><PhPencilSimple weight="bold" /></template>
            Edit
          </UIButton>
          <UIButton v-if="isEditing" :disabled="!hasReturns" @click="save">
            <template #prepend><PhFloppyDisk weight="bold" /></template>
            {{ isNew ? "Create" : "Save" }}
          </UIButton>
          <UIButton v-if="isEditing" variant="secondary" @click="onCancelEdit">Cancel</UIButton>
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <UIFormSection title="Credit Memo Info" :default-open="true" :cols="3">
          <UISearchableSelect
            label="Customer"
            :model-value="form.customer_id"
            @update:model-value="form.customer_id = $event"
            :options="customerOptions"
            placeholder="Search customer..."
            :readonly="!isEditing"
            async
            v-model:search-term="customerSearch"
            :is-searching="isSearchingCustomers"
            :selected-label="selectedCustomerLabel"
            @select="onCustomerSelect" />
          <UISelect
            label="Document Type"
            :model-value="form.doc_type"
            @update:model-value="form.doc_type = $event"
            :options="[
              { value: 'B.O.', label: 'Bad Order' },
              { value: 'GOOD', label: 'Good' },
              { value: 'LOOSE', label: 'Loose' },
            ]"
            :readonly="!isEditing" />
          <UIDatePicker label="Date" v-model="form.cm_date" :readonly="!isEditing" />

          <!-- SI picker drives the SI-scoped return; free-text entry retired. -->
          <UISearchableSelect
            v-if="isNew"
            label="Against Sales Invoice"
            :model-value="selectedSiId"
            @update:model-value="onSiSelect($event)"
            :options="siOptions"
            :placeholder="form.customer_id ? 'Search posted invoice...' : 'Select a customer first'"
            :disabled="!form.customer_id"
            async
            v-model:search-term="siSearch"
            :is-searching="isSearchingSi"
            :selected-label="siSelectedLabel" />
          <UIReadOnlyField v-else label="Linked SI Number" :value="form.si_number ?? '—'" />

          <UISearchableSelect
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
          <UIInput label="Remarks" v-model="form.remarks" :readonly="!isEditing" />
        </UIFormSection>

        <!-- Return items -->
        <div>
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-medium">Return Items</h3>
            <span v-if="isEditing && form.si_number" class="text-xs text-black/40">
              Returnable from SI #{{ form.si_number }} — set a quantity to return each line
            </span>
          </div>

          <!-- Editable (new or OPEN): pick returnable lines from the linked invoice -->
          <div v-if="isEditing" class="rounded-xl border border-black/10 overflow-hidden bg-white">
            <table class="w-full text-xs">
              <thead class="bg-zinc-50">
                <tr>
                  <th class="th-sm text-left w-10">#</th>
                  <th class="th-sm text-left">Item</th>
                  <th class="th-sm text-right w-24">Invoiced</th>
                  <th class="th-sm text-right w-24">Returnable</th>
                  <th class="th-sm text-left w-24">Return Type</th>
                  <th class="th-sm text-right w-24">Return Qty</th>
                  <th class="th-sm text-right w-24">Price</th>
                  <th class="th-sm text-right w-24">Amount</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(line, index) in lineItems" :key="line.si_rec_no" class="border-t border-black/5">
                  <td class="px-3 py-2 text-black/40">{{ index + 1 }}</td>
                  <td class="px-3 py-2">
                    <div class="font-medium">{{ line.item_description || line.item_code }}</div>
                    <div v-if="line.item_code" class="text-black/40">{{ line.item_code }}</div>
                  </td>
                  <td class="px-3 py-2 text-right tabular-nums text-black/60">
                    {{ line.invoiced_qty }} {{ line.uom }}
                  </td>
                  <td class="px-3 py-2 text-right tabular-nums">
                    <span :class="line.remaining_qty <= 0 ? 'text-black/30' : 'text-emerald-700'">
                      {{ line.remaining_qty }} {{ line.uom }}
                    </span>
                  </td>
                  <td class="px-3 py-2">
                    <UISelect
                      sr-only
                      label="Return Type"
                      v-model="line.return_type"
                      :options="[
                        { value: 'B.O.', label: 'Bad Order' },
                        { value: 'GOOD', label: 'GOOD' },
                        { value: 'LOOSE', label: 'LOOSE' },
                      ]"
                      class="text-xs" />
                  </td>
                  <td class="px-3 py-2 text-right">
                    <UINumberInput
                      sr-only
                      label="Return Qty"
                      v-model="line.qty"
                      :min="0"
                      :max="line.remaining_qty"
                      class="text-xs text-right w-16"
                      @update:model-value="recalcLine(line)" />
                  </td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.price) }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.amount) }}</td>
                </tr>
                <tr v-if="lineItems.length === 0">
                  <td colspan="8" class="px-3 py-6 text-center text-black/40">
                    {{ isNew && !selectedSiId ? "Select a sales invoice to load returnable items." : "This invoice has nothing left to return." }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Existing CM: read-only return lines -->
          <div v-else class="rounded-xl border border-black/10 overflow-hidden bg-white">
            <table class="w-full text-xs">
              <thead class="bg-zinc-50">
                <tr>
                  <th class="th-sm text-left w-10">#</th>
                  <th class="th-sm text-left">Item</th>
                  <th class="th-sm text-left w-24">Return Type</th>
                  <th class="th-sm text-left w-20">UOM</th>
                  <th class="th-sm text-right w-20">Qty</th>
                  <th class="th-sm text-right w-24">Price</th>
                  <th class="th-sm text-right w-24">Amount</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(line, index) in lineItems" :key="index" class="border-t border-black/5">
                  <td class="px-3 py-2 text-black/40">{{ index + 1 }}</td>
                  <td class="px-3 py-2">{{ line.item_description || line.item_code }}</td>
                  <td class="px-3 py-2">{{ returnTypeLabel(line.return_type) }}</td>
                  <td class="px-3 py-2">{{ line.uom }}</td>
                  <td class="px-3 py-2 text-right">{{ line.qty }}</td>
                  <td class="px-3 py-2 text-right">{{ formatCurrency(line.price) }}</td>
                  <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.amount) }}</td>
                </tr>
                <tr v-if="lineItems.length === 0">
                  <td colspan="7" class="px-3 py-6 text-center text-black/40">No return items.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <TransactionDocumentTotals :line-items="totalsLines" :readonly="true" />
      </div>
    </UIScrollArea>

    <UIModal
      v-model:open="showCancelModal"
      title="Cancel Credit Memo"
      description="This action cannot be undone."
      confirm-label="Cancel Credit Memo"
      @confirm="cancelCM">
      <UIInput
        v-model="cancelReason"
        label="Reason"
        placeholder="Enter reason..."
        class="text-sm" />
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhFloppyDisk, PhPencilSimple } from "@phosphor-icons/vue";
import { useQuery } from "@tanstack/vue-query";
import { calculateLineTotal } from "~/composables/useSalesCalculation";
import type { CreditMemoPayload } from "~/composables/api/types/credit-memo";

const route = useRoute();
const { $api } = useNuxtApp();

const isNew = computed(() => route.params.id === "new");

const { data: cm, suspense } = useCreditMemoQuery(route.params.id as string);
if (!isNew.value) await suspense();

const docStatus = computed(() => cm.value?.doc_status_name ?? null);
const statusEditable = computed(() => isNew.value || docStatus.value === "OPEN");

const { formatCurrency, formatDate } = useFormatters();

const form = ref<Record<string, any>>({
  cm_date: new Date().toISOString().slice(0, 10),
  customer_id: null,
  doc_type: "B.O.",
  si_number: null,
  salesman_id: null,
  location: "BAD ORDER",
  remarks: "",
});

// --- Optimistic concurrency (minimal wire contract) ---
// This page keeps its bespoke `form` ref + async returnable-line loading, so it
// hand-rolls the same partial-patch contract the useDocumentForm helper provides
// elsewhere: on save it sends only-changed header fields + a `base` snapshot +
// `base_updated_at`; the server field-merges disjoint edits and 409s on a real
// same-field clash. Editable header set = exactly the fields the UPDATE save
// sends, so the `base` map stays aligned with what's diffed.
const EDITABLE_HEADER_KEYS = ["cm_date", "doc_type", "salesman_id", "remarks"] as const;
const baseUpdatedAt = ref<string | null>(null);
let baselineHeader: Record<string, any> = {};
let baselineReturnsJson = "[]";

function headerValuesDiffer(a: any, b: any): boolean {
  const x = a ?? "";
  const y = b ?? "";
  if (x === "" && y === "") return false;
  const nx = Number(x);
  const ny = Number(y);
  if (x !== "" && y !== "" && Number.isFinite(nx) && Number.isFinite(ny)) return nx !== ny;
  return String(x) !== String(y);
}

const headerDirty = () =>
  EDITABLE_HEADER_KEYS.some((k) => headerValuesDiffer(form.value[k], baselineHeader[k]));

// The exact UPDATE item payload: the returnable lines with a qty set, mapped to
// {si_rec_no, qty, return_type}. Used both to send and to detect line changes.
function mapReturns() {
  return lineItems.value
    .filter((l) => Number(l.qty) > 0)
    .map((l) => ({
      si_rec_no: l.si_rec_no,
      qty: Number(l.qty),
      return_type: l.return_type || form.value.doc_type || "B.O.",
    }));
}

function captureHeaderBaseline(record: { updated_at?: string | null } | null | undefined) {
  baseUpdatedAt.value = record?.updated_at ?? null;
  baselineHeader = {};
  for (const k of EDITABLE_HEADER_KEYS) baselineHeader[k] = form.value[k];
}

// While editable (new, or an existing OPEN memo) these are the linked invoice's
// returnable lines with the current return quantities prefilled; otherwise they
// are the stored return lines shown read-only.
const lineItems = ref<any[]>([]);
const hasReturns = computed(() => lineItems.value.some((l) => Number(l.qty) > 0));
const totalsLines = computed(() =>
  isEditing.value ? lineItems.value.filter((l) => Number(l.qty) > 0) : lineItems.value,
);

// Detail pages open in readonly view; Edit enters edit mode, Cancel reverts.
const isEditing = ref(isNew.value);
let editSnapshot: { form: any; lines: any[] } | null = null;
function beginEdit() {
  editSnapshot = { form: JSON.parse(JSON.stringify(form.value)), lines: JSON.parse(JSON.stringify(lineItems.value)) };
  isEditing.value = true;
}
function cancelEdit() {
  if (editSnapshot) { form.value = editSnapshot.form; lineItems.value = editSnapshot.lines; editSnapshot = null; }
  isEditing.value = false;
}
function endEdit() { editSnapshot = null; isEditing.value = false; }
function onCancelEdit() { if (isNew.value) { navigateTo("/transactions/credit-memos"); return; } cancelEdit(); }

provide("doc", cm);
provide("form", form);
provide("lineItems", lineItems);

watch(
  cm,
  async (data) => {
    if (!data) return;
    // A realtime refetch landed while the user has unsaved header edits — keep
    // their work rather than clobbering it with the refreshed record. Their save
    // still field-merges against the frozen baseline.
    if (headerDirty()) return;
    const { items, id, doc_status_id, doc_status_name, pay_status_id, pay_status_name, ...fields } =
      data;
    Object.assign(form.value, fields);
    // Freeze the header baseline this edit session diffs against.
    captureHeaderBaseline(data);

    // Editable OPEN memo: load the linked invoice's returnable lines (this memo's
    // own lines excluded) and prefill the current return quantities.
    if (!isNew.value && data.doc_status_name === "OPEN" && data.si_number) {
      await loadEditableLinesForExisting(data);
      return;
    }

    // Read-only (POSTED/CANCELLED) — show the stored return lines as-is.
    lineItems.value = (items || []).map((item: any) => {
      const line = {
        ...item,
        item_code: item.item?.code ?? "",
        item_description: item.item_description ?? item.item?.description ?? "",
      };
      coerceNumbers(line, ["qty", "price", "amount", "gross", "vat"]);
      return line;
    });
  },
  { immediate: true },
);

async function loadEditableLinesForExisting(data: any) {
  const res = await $api(`/credit-memos/${data.id}/returnable-lines`);
  const current = new Map((data.items ?? []).map((i: any) => [i.si_rec_no, i]));
  lineItems.value = ((res as any)?.data ?? []).map((r: any) => {
    const cur: any = current.get(r.si_rec_no);
    const line = {
      si_rec_no: r.si_rec_no,
      item_id: r.item_id,
      item_code: r.item_code,
      item_description: r.item_description,
      uom: r.uom,
      price: Number(r.price) || 0,
      invoiced_qty: Number(r.invoiced_qty) || 0,
      remaining_qty: Number(r.remaining_qty) || 0,
      returned_qty: Number(r.returned_qty) || 0,
      qty: cur ? Number(cur.qty) || 0 : 0,
      return_type: cur?.return_type ?? form.value.doc_type ?? "B.O.",
      amount: 0,
      gross: 0,
      vat: 0,
    };
    recalcLine(line);
    return line;
  });
  // Freeze the line baseline (post-load) so save only resends items when the
  // user actually changes a return qty/type.
  baselineReturnsJson = JSON.stringify(mapReturns());
}

const customerSearch = ref("");
const {
  options: customerOptions,
  isSearching: isSearchingCustomers,
  selectedLabel: selectedCustomerLabel,
  onSelect: onCustomerSelect,
} = useServerSearch("customers", customerSearch, {
  labelFn: (c: any) => `${c.code} — ${c.name}`,
  valueFn: (c: any) => c.id,
  initialValue: computed(() => form.value.customer_id),
  readonly: computed(() => !isEditing.value),
});

const salesmanSearch = ref("");
const {
  options: salesmanOptions,
  isSearching: isSearchingSalesmen,
  selectedLabel: selectedSalesmanLabel,
  onSelect: onSalesmanSelect,
} = useServerSearch("salesmen", salesmanSearch, {
  labelFn: (s: any) => `${s.code} — ${s.name}`,
  valueFn: (s: any) => s.id,
  initialValue: computed(() => form.value.salesman_id),
  readonly: computed(() => !isEditing.value),
});

// --- SI picker (new CM only): the customer's POSTED invoices ---
const { idFor: docStatusIdFor } = useDocStatuses();
const postedStatusId = computed(() => docStatusIdFor("POSTED"));

const selectedSiId = ref<number | null>(null);
const siSelectedLabel = ref("");
const siSearch = ref("");
const siSearchDebounced = refDebounced(siSearch, 300);

const { data: siResults, isFetching: isSearchingSi } = useQuery<any[]>({
  queryKey: computed(() => [
    "cm-si-picker",
    form.value.customer_id,
    postedStatusId.value,
    siSearchDebounced.value,
  ]),
  queryFn: async () => {
    if (!form.value.customer_id || !postedStatusId.value) return [];
    const qs = new URLSearchParams({
      customer_id: String(form.value.customer_id),
      doc_status_id: String(postedStatusId.value),
      search: siSearchDebounced.value,
      per_page: "20",
    });
    const res = await $api(`/sales-invoices?${qs.toString()}`);
    return (res as any)?.data ?? [];
  },
  enabled: computed(() => isNew.value && !!form.value.customer_id && !!postedStatusId.value),
  placeholderData: (prev: any) => prev,
});

const siOptions = computed(() =>
  (siResults.value ?? []).map((si: any) => ({
    value: si.id,
    label: `SI #${si.si_number ?? si.id} · ${formatDate(si.doc_date)} · ${formatCurrency(si.si_amount)}`,
  })),
);

async function onSiSelect(siId: number | null) {
  selectedSiId.value = siId;
  const picked = (siResults.value ?? []).find((s: any) => s.id === siId);
  form.value.si_number = picked?.si_number ?? null;
  siSelectedLabel.value = siOptions.value.find((o) => o.value === siId)?.label ?? "";
  lineItems.value = [];
  if (siId) await loadReturnableLines(siId);
}

async function loadReturnableLines(siId: number) {
  const res = await $api(`/sales-invoices/${siId}/returnable-lines`);
  lineItems.value = ((res as any)?.data ?? []).map((r: any) => ({
    si_rec_no: r.si_rec_no,
    item_id: r.item_id,
    item_code: r.item_code,
    item_description: r.item_description,
    uom: r.uom,
    price: Number(r.price) || 0,
    invoiced_qty: Number(r.invoiced_qty) || 0,
    remaining_qty: Number(r.remaining_qty) || 0,
    returned_qty: Number(r.returned_qty) || 0,
    qty: 0,
    return_type: form.value.doc_type || "B.O.",
    amount: 0,
    gross: 0,
    vat: 0,
  }));
}

// Changing the customer (on a new CM) invalidates the chosen invoice + lines.
watch(
  () => form.value.customer_id,
  () => {
    if (!isNew.value) return;
    selectedSiId.value = null;
    siSelectedLabel.value = "";
    siSearch.value = "";
    form.value.si_number = null;
    lineItems.value = [];
  },
);

function recalcLine(line: any) {
  let qty = Number(line.qty) || 0;
  if (qty < 0) qty = 0;
  if (line.remaining_qty != null && qty > line.remaining_qty) qty = line.remaining_qty;
  line.qty = qty;
  const calc = calculateLineTotal(qty, Number(line.price) || 0);
  line.amount = calc.amount;
  line.gross = calc.gross;
  line.vat = calc.vat;
}

const { create, update, post, cancel } = useCreditMemoMutations();
const confirm = useConfirm();

async function save() {
  if (isNew.value) {
    const returns = lineItems.value.filter((l) => Number(l.qty) > 0);
    const payload: CreditMemoPayload = {
      cm_date: form.value.cm_date,
      customer_id: form.value.customer_id,
      doc_type: form.value.doc_type,
      si_number: form.value.si_number,
      salesman_id: form.value.salesman_id,
      location: form.value.location,
      remarks: form.value.remarks,
      items: returns.map((l) => ({
        si_rec_no: l.si_rec_no,
        qty: Number(l.qty),
        return_type: l.return_type || form.value.doc_type || "B.O.",
      })),
    } as any;
    const created = await create(payload);
    endEdit();
    navigateTo(`/transactions/credit-memos/${created.id}`);
  } else {
    // Existing OPEN credit memo — partial patch: only-changed header fields +
    // the `base` values they were edited against + `base_updated_at`, and the
    // return lines only when the user changed a qty/type. The server field-merges
    // disjoint header edits and 409s on a real same-field collision.
    const payload: Record<string, any> = { base: {}, base_updated_at: baseUpdatedAt.value };
    for (const k of EDITABLE_HEADER_KEYS) {
      if (headerValuesDiffer(form.value[k], baselineHeader[k])) {
        payload[k] = form.value[k];
        payload.base[k] = baselineHeader[k] ?? null;
      }
    }

    const returnsJson = JSON.stringify(mapReturns());
    if (returnsJson !== baselineReturnsJson) {
      payload.items = JSON.parse(returnsJson);
    }

    const updated: any = await update({ id: route.params.id as string, payload: payload as any });

    // Re-baseline to the saved state so a follow-up save diffs cleanly.
    Object.assign(form.value, { cm_date: updated.cm_date, doc_type: updated.doc_type, salesman_id: updated.salesman_id, remarks: updated.remarks });
    captureHeaderBaseline(updated);
    baselineReturnsJson = returnsJson;
    endEdit();
  }
}

async function postCM() {
  await confirm({
    title: "Post Credit Memo",
    description: "Confirm posting this credit memo? It commits the return to stock and AR.",
    confirmLabel: "Post",
    action: () => post(route.params.id as string),
    feedbackToast: "Posting credit memo...",
  });
}

const showCancelModal = ref(false);
const cancelReason = ref("");
async function cancelCM() {
  await cancel({ id: route.params.id as string, reason: cancelReason.value });
  showCancelModal.value = false;
}
</script>
