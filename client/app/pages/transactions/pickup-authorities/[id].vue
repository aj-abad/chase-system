<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea class="px-6">
      <SharedDetailsPageTopBar entityName="Pickup Authority" :rawEntityData="pa">
        <template #back-button>
          <UIBackButton to="/transactions/pickup-authorities" />
        </template>
        <template #extra-details>
          <SharedDocStatusBadge v-if="docStatus" :docStatus="docStatus" class="ml-2" />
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
          <SharedPayStatusBadge v-if="pa?.pay_status_name" :pay-status="pa.pay_status_name" class="ml-2" />
        </template>
        <template #actions>
          <PickupAuthorityActions />
        </template>
      </SharedDetailsPageTopBar>

      <div class="space-y-4 pb-2">
        <UIFormSection title="Document Info" :default-open="true" :cols="3">
          <SharedSelectCustomer v-model="form.customer_id" :readonly="!isEditing" />
          <SharedSelectSalesman v-model="form.salesman_id" :readonly="!isEditing" />
          <UIDatePicker label="Date" v-model="form.doc_date" :readonly="!isEditing" />
          <UISelect
            label="Document Type"
            :model-value="form.doc_type"
            @update:model-value="form.doc_type = $event"
            :options="returnTypeOptions"
            :readonly="!isEditing" />
          <UISelect
            label="Location"
            :model-value="form.location"
            @update:model-value="form.location = $event"
            :options="locationOptions"
            :readonly="!isEditing" />
          <UIInput label="Reference No." v-model="form.ref_no" :readonly="!isEditing" />
          <UIDatePicker label="Reference Date" v-model="form.ref_date" :readonly="!isEditing" />
          <UINumberInput label="Linked SI Number" v-model="form.si_number" :readonly="!isEditing" />
          <UIDatePicker label="SI Date" v-model="form.si_date" :readonly="!isEditing" />
          <div class="col-span-full">
            <UITextarea label="Remarks" v-model="form.remarks" :readonly="!isEditing" />
            <p
              v-if="pa?.doc_status_name === 'CANCELLED'"
              class="mt-2 rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
              <span v-if="pa?.cancelled_reason">
                <span class="text-black/60">Cancellation Reason:</span> {{ pa.cancelled_reason }}
              </span>
              <span v-else> No cancellation reason provided. </span>
            </p>
          </div>
        </UIFormSection>

        <!-- Return items -->
        <div class="bg-white rounded-lg border border-black/10 overflow-hidden">
          <div
            class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 bg-white border-b border-black/10 ">
            <h3>Return Items</h3>
            <UIButton v-if="isEditing" @click="addLine" size="sm" :disabled="!form.customer_id">
              <template #prepend><PhPlus weight="bold" class="size-3" /></template>
              Add Item
            </UIButton>
          </div>
          <table class="w-full text-xs">
            <thead class="bg-zinc-50 border-b border-black/10 ">
              <tr>
                <th class="th-sm text-right w-10">#</th>
                <th class="th-sm">Item</th>
                <th class="th-sm w-24">Return Type</th>
                <th class="th-sm w-[2ch]">Unit</th>
                <th class="th-sm text-right w-[12ch]">Quantity</th>
                <th class="th-sm text-right w-[14ch]">Price (₱)</th>
                <th class="th-sm text-right w-[10ch]">D1%</th>
                <th class="th-sm text-right w-[10ch]">D2%</th>
                <th class="th-sm text-right w-[10ch]">D3%</th>
                <th class="th-sm text-right w-[14ch]">Amount</th>
                <th class="th-sm text-right w-[14ch]">Net</th>
                <th v-if="isEditing" class="th-sm w-10"></th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(line, index) in lineItems"
                :key="index"
                class="border-t border-black/5 hover:bg-zinc-50/50">
                <td class="px-3 py-2 text-right text-black/40">{{ index + 1 }}</td>
                <td class="px-3 py-2">
                  <UISearchableSelect
                    v-if="isEditing"
                    sr-only
                    label="Item"
                    :model-value="line.item_id"
                    @update:model-value="onItemSelect(index, $event)"
                    v-model:search-term="itemSearch"
                    :options="itemOptions"
                    :is-searching="isSearchingItems"
                    :selected-label="itemLabel(line)"
                    async
                    placeholder="Search item..." />
                  <span v-else>{{ line.item_description || line.item_code }}</span>
                </td>
                <td class="px-3 py-2">
                  <UISelect
                    v-if="isEditing"
                    sr-only
                    label="Return Type"
                    v-model="line.ret_type"
                    :options="returnTypeOptions"
                    class="text-xs" />
                  <span v-else class="text-xs">{{ returnTypeLabel(line.ret_type) }}</span>
                </td>
                <td class="px-3 py-2">
                  <UISelect
                    v-if="isEditing"
                    sr-only
                    label="UOM"
                    v-model="line.uom"
                    :options="uomOptions"
                    class="text-xs" />
                  <span v-else>{{ line.uom }}</span>
                </td>
                <td class="px-3 py-2 text-right">
                  <UINumberInput
                    v-if="isEditing"
                    sr-only
                    label="Qty"
                    v-model="line.qty"
                    :min="0"
                    class="text-xs text-right"
                    @update:model-value="recalcLine(line)" />
                  <span v-else class="tabular-nums">{{ line.qty }}</span>
                </td>
                <td class="px-3 py-2 text-right">
                  <UINumberInput
                    v-if="isEditing"
                    sr-only
                    label="Price"
                    v-model="line.price"
                    :min="0"
                    class="text-xs text-right"
                    @update:model-value="recalcLine(line)" />
                  <span v-else class="tabular-nums">{{ formatCurrency(line.price) }}</span>
                </td>
                <td class="px-3 py-2 text-right">
                  <UINumberInput
                    v-if="isEditing"
                    sr-only
                    label="D1"
                    v-model="line.disc_1"
                    :min="0"
                    class="text-xs text-right"
                    @update:model-value="recalcLine(line)" />
                  <span v-else class="tabular-nums">{{ line.disc_1 || 0 }}</span>
                </td>
                <td class="px-3 py-2 text-right">
                  <UINumberInput
                    v-if="isEditing"
                    sr-only
                    label="D2"
                    v-model="line.disc_2"
                    :min="0"
                    class="text-xs text-right"
                    @update:model-value="recalcLine(line)" />
                  <span v-else class="tabular-nums">{{ line.disc_2 || 0 }}</span>
                </td>
                <td class="px-3 py-2 text-right">
                  <UINumberInput
                    v-if="isEditing"
                    sr-only
                    label="D3"
                    v-model="line.disc_3"
                    :min="0"
                    class="text-xs text-right"
                    @update:model-value="recalcLine(line)" />
                  <span v-else class="tabular-nums">{{ line.disc_3 || 0 }}</span>
                </td>
                <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.amount) }}</td>
                <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.gross) }}</td>
                <td v-if="isEditing" class="px-3 py-2 text-center">
                  <button
                    class="text-black/30 hover:text-red-600 cursor-pointer"
                    @click="removeLine(index)">
                    <PhTrash class="size-3.5" />
                  </button>
                </td>
              </tr>
              <tr v-if="lineItems.length === 0">
                <td :colspan="isEditing ? 12 : 11" class="px-3 py-6 text-center text-black/40">
                  <span v-if="!form.customer_id">Select a customer to add return items.</span>
                  <span v-else>No return items.</span>
                </td>
              </tr>
            </tbody>
            <tfoot class="border-t border-black/10 bg-zinc-50 font-medium">
              <tr>
                <td colspan="4"></td>
                <td class="px-3 py-2 text-right tabular-nums">
                  <span v-if="lineItems.length">{{ totalQty }}</span>
                  <span v-else>—</span>
                </td>
                <td colspan="4"></td>
                <td class="px-3 py-2 text-right tabular-nums">
                  {{ formatCurrency(headerTotals.grossAmount) }}
                </td>
                <td class="px-3 py-2 text-right tabular-nums">
                  {{ formatCurrency(headerTotals.itemAmount) }}
                </td>
                <td v-if="isEditing"></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <UIFormSection title="Totals & Header Discounts" :default-open="true" :cols="3">
          <div class="col-span-full grid grid-cols-2 sm:grid-cols-6 gap-4">
            <UINumberInput label="Disc 1 %" v-model="form.pdisc_1" :min="0" :readonly="!isEditing" />
            <UINumberInput label="Disc 2 %" v-model="form.pdisc_2" :min="0" :readonly="!isEditing" />
            <UINumberInput label="Disc 3 %" v-model="form.pdisc_3" :min="0" :readonly="!isEditing" />
            <UINumberInput label="Disc 4 %" v-model="form.pdisc_4" :min="0" :readonly="!isEditing" />
            <UINumberInput label="Disc 5 %" v-model="form.pdisc_5" :min="0" :readonly="!isEditing" />
            <UINumberInput
              label="Additional"
              v-model="form.additional_disc"
              :min="0"
              :readonly="!isEditing">
              <template #prepend>₱</template>
            </UINumberInput>
          </div>
          <div class="col-span-full border-black/10 grid grid-cols-2 sm:grid-cols-4 gap-4">
            <UIReadOnlyField label="Gross Amount" :value="headerTotals.grossAmount" format="currency" />
            <UIReadOnlyField
              label="Item Amount (after line disc)"
              :value="headerTotals.itemAmount"
              format="currency" />
            <UIReadOnlyField
              label="Header Discount"
              :value="headerTotals.discountAmount"
              format="currency" />
            <UIReadOnlyField label="Net Amount" :value="headerTotals.finalAmount" format="currency" />
            <UIReadOnlyField label="VAT (12%, inclusive)" :value="headerTotals.vat" format="currency" />
            <UIReadOnlyField label="Total Quantity" :value="totalQty" format="integer" />
          </div>
        </UIFormSection>

        <PickupAuthorityRelatedDocuments />
        <SharedAuditLog endpoint="pickup-authorities" :id="route.params.id?.toString()!" />
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhTrash } from "@phosphor-icons/vue";
import { calculateLineTotal, calculateHeaderTotals } from "~/composables/useSalesCalculation";
import type {
  PickupAuthority,
  PickupAuthorityItemPayload,
} from "~/composables/api/types/pickup-authority";

const route = useRoute();
const isNew = computed(() => route.params.id === "new");

const { data: pa, suspense } = usePickupAuthorityQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "pickup-authorities", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Pickup Authority";
    return `Pickup Authority #${pa.value?.id ?? ""}`;
  }),
});

const docStatus = computed(() => pa.value?.doc_status_name ?? null);

const returnTypeOptions = [
  { value: "B.O.", label: "Bad Order" },
  { value: "GOOD", label: "Good" },
  { value: "LOOSE", label: "Loose" },
];
const locationOptions = [
  { value: "BAD ORDER", label: "BAD ORDER" },
  { value: "STOCKROOM", label: "STOCKROOM" },
  { value: "SELLING AREA", label: "SELLING AREA" },
];
const uomOptions = [
  { value: "PC", label: "PC" },
  { value: "CS", label: "CS" },
  { value: "WH", label: "WH" },
];

// Optimistic-concurrency form: partial-patch on save, baseline diffing on the
// realtime refetch. mapItems reproduces save()'s exact line payload so the
// helper's change-detection matches what the server is sent.
const docForm = useDocumentForm<PickupAuthority>({
  formDefaults: {
    doc_date: new Date().toISOString().slice(0, 10),
    doc_type: "B.O.",
    customer_id: null,
    salesman_id: null,
    location: "BAD ORDER",
    ref_no: "",
    ref_date: null,
    si_number: null,
    si_date: null,
    due_date: null,
    remarks: "",
    pdisc_1: 0,
    pdisc_2: 0,
    pdisc_3: 0,
    pdisc_4: 0,
    pdisc_5: 0,
    additional_disc: 0,
  } as Partial<PickupAuthority>,
  mapItems: (lines: any[]) =>
    lines.map((l) => ({
      id: l.id,
      item_id: l.item_id,
      ret_type: l.ret_type,
      qty: l.qty,
      uom: l.uom,
      price: l.price,
      disc_1: l.disc_1 || 0,
      disc_2: l.disc_2 || 0,
      disc_3: l.disc_3 || 0,
      disc_4: l.disc_4 || 0,
      disc_5: l.disc_5 || 0,
    })),
});
const { form, lineItems, isEditing } = docForm;

// Detail pages open in readonly view; a new document goes straight to edit mode.
if (isNew.value) docForm.beginEdit();

watch(
  pa,
  (data) => {
    if (!data) return;
    // A remote change arrived while the user has unsaved edits — keep their work
    // and flag it rather than clobbering the form with the refetched record.
    if (!docForm.shouldApplyRemote()) {
      docForm.markRemoteChanged();
      return;
    }
    const {
      items,
      id,
      customer,
      salesman,
      doc_status_id,
      doc_status_name,
      pay_status_id,
      pay_status_name,
      ...fields
    } = data;
    Object.assign(form, fields);
    coerceNumbers(form, [
      "si_number",
      "pdisc_1",
      "pdisc_2",
      "pdisc_3",
      "pdisc_4",
      "pdisc_5",
      "additional_disc",
    ]);
    lineItems.value = (items || []).map((item: any) => {
      const line = {
        ...item,
        item_code: item.item?.code ?? "",
        item_description: item.item_description ?? item.item?.description ?? "",
      };
      coerceNumbers(line, [
        "qty",
        "price",
        "disc_1",
        "disc_2",
        "disc_3",
        "disc_4",
        "disc_5",
        "amount",
        "gross",
        "vat",
      ]);
      return line;
    });
    // Freeze the baseline this edit session diffs against (header + lines).
    docForm.captureBaseline(data);
  },
  { immediate: true },
);

const { itemSearch, itemOptions, isSearchingItems, itemLabel, resolveItem } = useLineItemSearch({
  readonly: computed(() => !isEditing.value),
});

function addLine() {
  lineItems.value = [
    ...lineItems.value,
    {
      item_id: null,
      item_code: "",
      item_description: "",
      ret_type: (form.doc_type as any) ?? "B.O.",
      uom: "PC",
      qty: 1,
      price: 0,
      disc_1: 0,
      disc_2: 0,
      disc_3: 0,
      disc_4: 0,
      disc_5: 0,
      amount: 0,
      gross: 0,
      vat: 0,
    },
  ];
}

function removeLine(index: number) {
  const updated = [...lineItems.value];
  updated.splice(index, 1);
  lineItems.value = updated;
}

function recalcLine(line: Record<string, any>) {
  const calc = calculateLineTotal(
    Number(line.qty) || 0,
    Number(line.price) || 0,
    Number(line.disc_1) || 0,
    Number(line.disc_2) || 0,
    Number(line.disc_3) || 0,
    Number(line.disc_4) || 0,
    Number(line.disc_5) || 0,
  );
  line.amount = calc.amount;
  line.gross = calc.gross;
  line.vat = calc.vat;
}

function onItemSelect(index: number, itemId: string | number | null) {
  if (!itemId) return;
  const item = resolveItem(itemId);
  if (!item) return;
  const line = lineItems.value[index] as any;
  line.item_id = item.id;
  line.item_code = item.code ?? "";
  line.item_description = item.description ?? item.short_description ?? "";
  recalcLine(line);
}

const headerTotals = computed(() =>
  calculateHeaderTotals(
    lineItems.value.map((l) => ({ amount: Number(l.amount) || 0, gross: Number(l.gross) || 0 })),
    Number(form.pdisc_1) || 0,
    Number(form.pdisc_2) || 0,
    Number(form.pdisc_3) || 0,
    Number(form.pdisc_4) || 0,
    Number(form.pdisc_5) || 0,
    Number(form.additional_disc) || 0,
  ),
);

const totalQty = computed(() =>
  lineItems.value.reduce((sum, l) => sum + (Number(l.qty) || 0), 0),
);

const { formatCurrency } = useFormatters();

provide("doc", pa);
provide("form", form);
provide("lineItems", lineItems);
provide("docForm", docForm);
</script>
