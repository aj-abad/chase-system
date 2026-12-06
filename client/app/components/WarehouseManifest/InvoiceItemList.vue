<template>
  <div class="space-y-2">
    <div class="flex items-center justify-between">
      <h3 class="text-sm font-medium">
        Invoice {{ index + 1 }} — {{ doc.company }}
        <span v-if="doc.si_number" class="text-black/40 ml-2">SI# {{ doc.si_number }}</span>
      </h3>
      <div class="flex items-center gap-3 text-xs text-black/50">
        <span>OS# {{ doc.os_number }}</span>
        <span>{{ doc.salesman?.name }}</span>
        <span v-if="doc.si_amount" class="tabular-nums font-medium text-black">
          {{ formatCurrency(doc.si_amount) }}
        </span>
        <template v-if="editable">
          <UIButton v-if="!isEditing" variant="secondary" size="sm" @click="beginEdit">Edit Items</UIButton>
          <template v-else>
            <UIButton variant="secondary" size="sm" @click="cancelEdit">Cancel</UIButton>
            <UIButton size="sm" :disabled="isSavingLines" @click="save">
              {{ isSavingLines ? "Saving..." : "Save" }}
            </UIButton>
          </template>
        </template>
      </div>
    </div>

    <div class="rounded-xl border border-black/10 overflow-x-auto bg-white">
      <table class="w-full text-xs">
        <thead class="bg-zinc-50">
          <tr>
            <th class="th-sm text-left w-10">#</th>
            <th class="th-sm text-left">Item</th>
            <th class="th-sm text-left w-[8ch]">UOM</th>
            <th class="th-sm text-right w-[10ch]">Qty</th>
            <th class="th-sm text-right w-[12ch]">Price</th>
            <template v-if="isEditing">
              <th class="th-sm text-right w-[7ch]">D1%</th>
              <th class="th-sm text-right w-[7ch]">D2%</th>
              <th class="th-sm text-right w-[7ch]">D3%</th>
              <th class="th-sm text-center w-[13ch]">Charge To</th>
              <th class="th-sm text-left w-[15ch]">Location</th>
              <th class="th-sm text-center w-[7ch]">Trx</th>
            </template>
            <th class="th-sm text-right w-[13ch]">Amount</th>
            <th class="th-sm text-right w-[13ch]">Net</th>
            <th v-if="isEditing" class="th-sm w-10" />
          </tr>
        </thead>

        <tbody v-if="!isEditing">
          <tr v-for="line in doc.line_items" :key="line.id" class="border-t border-black/5">
            <td class="px-3 py-2 text-black/40">{{ line.line_number }}</td>
            <td class="px-3 py-2">
              <span class="font-mono text-black/50">{{ line.item?.code }}</span>
              <span class="ml-1.5">{{ line.item_description }}</span>
            </td>
            <td class="px-3 py-2">{{ line.uom }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ line.qty }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.price) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.gross) }}</td>
          </tr>
          <tr v-if="doc.line_items.length === 0">
            <td colspan="7" class="px-3 py-6 text-center text-black/40">No released items on this invoice.</td>
          </tr>
        </tbody>

        <tbody v-else>
          <tr v-for="(line, i) in draft" :key="i" class="border-t border-black/5">
            <td class="px-3 py-2 text-black/40">{{ i + 1 }}</td>
            <td class="px-2 py-1">
              <UISearchableSelect
                v-model="line.item_code"
                sr-only
                label="Item"
                :options="itemOptions"
                placeholder="Search item..."
                async
                v-model:search-term="itemSearch"
                :is-searching="isSearchingItems"
                :selected-label="line.item_label"
                @select="(opt: any) => onItemPicked(line, opt)" />
            </td>
            <td class="px-2 py-1">
              <SharedSelectUnit v-model="line.uom" :allowed="availableUoms(line.item)" @update:model-value="recalc(line)" />
            </td>
            <td class="px-2 py-1">
              <UINumberInput v-model="line.qty" sr-only label="Qty" :min="0" class="text-right" @update:model-value="recalc(line)" />
            </td>
            <td class="px-2 py-1">
              <UINumberInput v-model="line.price" sr-only label="Price" :min="0" class="text-right" @update:model-value="recalc(line)" />
            </td>
            <td v-for="tier in [1, 2, 3]" :key="tier" class="px-2 py-1">
              <UINumberInput
                v-model="line[`discount_${tier}`]"
                sr-only
                :label="`Discount ${tier}`"
                :min="0"
                :max="100"
                class="text-right"
                @update:model-value="recalc(line)" />
            </td>
            <td class="px-2 py-1">
              <UISelect v-model="line.discount_charge" sr-only label="Charge To" :options="chargeOptions" size="sm" />
            </td>
            <td class="px-2 py-1">
              <UISelect v-model="line.location" sr-only label="Location" :options="locationOptions" size="sm" />
            </td>
            <td class="px-2 py-1">
              <UISelect v-model="line.transaction_type" sr-only label="Trx Type" :options="trxOptions" size="sm" />
            </td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.amount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums">{{ formatCurrency(line.gross) }}</td>
            <td class="px-2 py-1 text-center">
              <button
                class="text-red-700/70 hover:text-red-800 cursor-pointer"
                aria-label="Remove line"
                @click="draft.splice(i, 1)">
                <PhTrash class="size-4" />
              </button>
            </td>
          </tr>
          <tr>
            <td :colspan="14" class="px-3 py-2">
              <UIButton variant="secondary" size="sm" @click="addLine">Add Item</UIButton>
            </td>
          </tr>
        </tbody>

        <tfoot class="bg-zinc-50 border-t border-black/10">
          <tr>
            <td :colspan="isEditing ? 12 : 5" class="th-sm text-right">Totals:</td>
            <td class="px-3 py-2 text-right tabular-nums font-medium">{{ formatCurrency(totalAmount) }}</td>
            <td class="px-3 py-2 text-right tabular-nums font-medium">{{ formatCurrency(totalNet) }}</td>
            <td v-if="isEditing" />
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { PhTrash } from "@phosphor-icons/vue";
import type { WrrDocument } from "~/composables/api/types/warehouse-manifest";
import { availableUoms } from "~/utils/uom";

/**
 * The legacy Invoice Item List (TWRR) for one WRR document — read-only until
 * the biller opens it, then Insert / Change / Delete / Save over the released
 * lines. The WRR is the last point where a release can be corrected before the
 * invoice is cut, so this is where the corrections happen.
 *
 * `editable` is the caller's decision: only an OPEN release with nothing
 * dispatched or remitted against it can be edited, and the server enforces the
 * same rule.
 */
const props = defineProps<{
  doc: WrrDocument;
  index: number;
  wrrId: number | string;
  editable?: boolean;
}>();

const { formatCurrency } = useFormatters();
const { saveLines, isSavingLines } = useWarehouseManifestMutations();

const chargeOptions = [
  { value: "", label: "—" },
  { value: "INHOUSE", label: "In-House" },
  { value: "SUPPLIER", label: "Supplier" },
];

const locationOptions = [
  { value: "STOCKROOM", label: "Stockroom" },
  { value: "SELLING AREA", label: "Selling Area" },
  { value: "BAD ORDER", label: "Bad Order" },
];

// Per-line transaction type. S is the only value in the live data (all 4.3M
// invoice lines), but the column exists and legacy exposed the choice.
const trxOptions = [
  { value: "S", label: "S" },
  { value: "D", label: "D" },
  { value: "R", label: "R" },
];

const isEditing = ref(false);
const draft = ref<Record<string, any>[]>([]);

const itemSearch = ref("");
const {
  options: itemOptions,
  isSearching: isSearchingItems,
  onSelect: onItemSelect,
} = useServerSearch("items", itemSearch, {
  labelFn: (i: any) => `${i.code} — ${i.description ?? i.short_description ?? ""}`,
  valueFn: (i: any) => i.code,
});

function beginEdit() {
  draft.value = props.doc.line_items.map((l: any) => ({
    item_code: l.item?.code ?? "",
    item_label: `${l.item?.code ?? ""} — ${l.item_description ?? ""}`,
    item: l.item ?? null,
    uom: l.uom ?? "PC",
    qty: Number(l.qty) || 0,
    price: Number(l.price) || 0,
    discount_1: Number(l.discount_1) || 0,
    discount_2: Number(l.discount_2) || 0,
    discount_3: Number(l.discount_3) || 0,
    discount_additional: Number(l.discount_additional) || 0,
    discount_charge: l.discount_charge ?? "",
    location: l.location ?? "STOCKROOM",
    transaction_type: l.transaction_type ?? "S",
    amount: Number(l.amount) || 0,
    gross: Number(l.gross) || 0,
  }));
  isEditing.value = true;
}

function cancelEdit() {
  draft.value = [];
  isEditing.value = false;
}

function addLine() {
  draft.value.push({
    item_code: "",
    item_label: "",
    item: null,
    uom: "PC",
    qty: 1,
    price: 0,
    discount_1: 0,
    discount_2: 0,
    discount_3: 0,
    discount_additional: 0,
    discount_charge: "",
    location: "STOCKROOM",
    transaction_type: "S",
    amount: 0,
    gross: 0,
  });
}

function onItemPicked(line: Record<string, any>, option: any) {
  onItemSelect(option);
  line.item_label = option?.label ?? "";
  recalc(line);
}

/**
 * Preview arithmetic only. The server recomputes from the item master on save —
 * it resolves the CS/WH conversion itself rather than trusting the client — so
 * these figures are for the operator's eye, not the record.
 */
function recalc(line: Record<string, any>) {
  const conversion = Number(line.item?.case_conversion && line.uom === "CS" ? line.item.case_conversion : 1) || 1;
  const amount = Math.round((Number(line.qty) || 0) * conversion * (Number(line.price) || 0) * 100) / 100;
  line.amount = amount;

  let net = amount;
  for (const tier of [1, 2, 3]) {
    const pct = Number(line[`discount_${tier}`]) || 0;
    if (pct > 0) net *= 1 - pct / 100;
  }
  net -= Number(line.discount_additional) || 0;
  line.gross = Math.round(Math.max(0, net) * 100) / 100;
}

const totalAmount = computed(() =>
  isEditing.value
    ? draft.value.reduce((s, l) => s + (Number(l.amount) || 0), 0)
    : Number(props.doc.gross_amount) || 0,
);

const totalNet = computed(() =>
  isEditing.value
    ? draft.value.reduce((s, l) => s + (Number(l.gross) || 0), 0)
    : Number(props.doc.si_amount) || 0,
);

async function save() {
  await saveLines({
    id: props.wrrId,
    documentId: props.doc.id,
    lines: draft.value.map((l) => ({
      item_code: l.item_code,
      qty: Number(l.qty) || 0,
      uom: l.uom,
      price: Number(l.price) || 0,
      // Empty select values are "not set", not a value the server should parse.
      location: l.location || null,
      transaction_type: l.transaction_type || null,
      discount_charge: l.discount_charge || null,
      discount_1: Number(l.discount_1) || 0,
      discount_2: Number(l.discount_2) || 0,
      discount_3: Number(l.discount_3) || 0,
      discount_additional: Number(l.discount_additional) || 0,
    })),
  });
  cancelEdit();
}
</script>
