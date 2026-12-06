<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea>
      <SharedDetailsPageTopBar entityName="Item" :rawEntityData="item">
        <template #back-button>
          <UIBackButton to="/items" />
        </template>
        <template #extra-details>
          <span class="text-sm text-black/60 mr-2">{{ form.description }}</span>
          <span class="inline-flex items-center gap-1.5 text-xs">
            <span
              class="size-1.5 rounded-full"
              :class="form.inactive ? 'bg-black/20' : 'bg-emerald-500'" />
            {{ form.inactive ? "Inactive" : "Active" }}
          </span>
        </template>
        <template #actions>
          <ItemActions :item="item" :is-new="isNew" :is-saving="isSaving" @save="save" />
        </template>
      </SharedDetailsPageTopBar>
      <UITabs v-model="activeTab" :tabs="tabs" list-class="sticky top-18.5">
        <template #basic>
          <div class="space-y-2 pb-4 pr-2">
            <UIFormSection title="Identity" :cols="2">
              <!-- The code is server-issued (10000, 10001, …) — see CodeGeneratorService. -->
              <template #prepend>
                <div class="text-sm">
                  Item code:
                  <strong class="font-medium">
                    {{ isNew ? "assigned on save" : form.code || form.id }}
                  </strong>
                  <hr class="my-4 text-black/20" />
                </div>
              </template>
              <UIInput v-model="form.lookup_code" label="Lookup Code" maxlength="12" />
              <UISelect
                v-model="form.type"
                label="Item Type"
                :options="typeOptions"
                placeholder="Select..." />
              <UIInput
                v-model="form.short_description"
                label="Short Description"
                maxlength="35"
                container-class="col-span-full" />
              <UITextarea
                v-model="form.description"
                label="Long Description"
                maxlength="50"
                rows="3"
                container-class="col-span-full" />
            </UIFormSection>
            <UIFormSection title="Classification" :cols="4">
              <UISelect
                v-model="form.department_id"
                label="Department"
                :options="departmentOptions"
                placeholder="Select..." />
              <UISelect
                v-model="form.classification_id"
                label="Classification"
                :options="classificationOptions"
                placeholder="Select..." />
              <UISelect
                v-model="form.category_id"
                label="Category"
                :options="categoryOptions"
                placeholder="Select..." />
              <UISelect
                v-model="form.sub_category_id"
                label="Sub-Category"
                :options="subcategoryOptions"
                placeholder="Select..." />
            </UIFormSection>
            <UIFormSection title="Flags" :cols="4">
              <UICheckbox v-model="form.inactive" label="Inactive" />
              <UICheckbox v-model="form.taxable" label="Taxable" />
              <UICheckbox v-model="form.track_inventory" label="Track Inventory" />
              <UICheckbox v-model="form.with_serial" label="With Serial" />
              <UICheckbox v-model="form.with_expiry" label="With Expiry" />
              <UICheckbox v-model="form.with_alias" label="With Alias" />
              <UICheckbox v-model="form.senior_discount" label="Senior Discount" />
              <UICheckbox v-model="form.multi_supplier" label="Multi Supplier" />
            </UIFormSection>
            <UIFormSection title="Dimensions" :cols="4">
              <UINumberInput v-model="form.weight" label="Weight" step="0.01" :min="0" />
              <UIInput v-model="form.weight_uom" label="Weight Unit of Measure" maxlength="3" />
              <UINumberInput v-model="form.volume" label="Volume" step="0.01" :min="0" />
              <UIInput v-model="form.volume_uom" label="Volume Unit of Measure" maxlength="3" />
            </UIFormSection>
            <UIFormSection v-if="!isNew" title="Activity" :cols="3" :default-open="false">
              <UIReadOnlyField
                label="Last Delivered"
                :value="form.last_delivered_at"
                format="date" />
              <UIReadOnlyField label="Last Sold" :value="form.last_sold_at" format="date" />
              <UIReadOnlyField
                label="Last Inventory"
                :value="form.last_inventory_at"
                format="date" />
            </UIFormSection>
            <SharedAuditLog endpoint="items" :id="route.params.id as string" />
          </div>
        </template>
        <template #supplier>
          <div class="space-y-2 pb-4 pr-2">
            <UIFormSection title="Supplier" :cols="3">
              <UISearchableSelect
                v-model="form.supplier_id"
                label="Supplier"
                :options="supplierSearchOptions" />
              <UINumberInput v-model="form.order_minimum" label="Minimum Order" step="0.01" />
              <UIInput v-model="form.order_uom" label="Order UOM" maxlength="6" />
              <UINumberInput v-model="form.order_conversion" label="Order Conversion" step="0.01" />
            </UIFormSection>
            <UIFormSection title="Supplier Cost" :cols="4">
              <UINumberInput v-model="form.supplier_cost" label="Supplier Cost" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.cost_discount" label="Cost Discount" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.cost_add" label="Cost Add-on" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UIReadOnlyField label="Cost Net" :value="computedCostNet" format="number" />
            </UIFormSection>
            <UIFormSection title="Unit Costs" :cols="4">
              <UINumberInput v-model="form.unit_supplier_cost" label="Unit Cost" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.unit_cost_discount" label="Unit Discount" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.unit_cost_add" label="Unit Add-on" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UIReadOnlyField label="Unit Net" :value="computedUnitCostNet" format="number" />
            </UIFormSection>
            <UIFormSection title="Discounts" :cols="3">
              <UINumberInput v-model="form.discount_1" label="Discount 1" step="0.01" />
              <UINumberInput v-model="form.discount_2" label="Discount 2" step="0.01" />
              <UINumberInput v-model="form.discount_3" label="Discount 3" step="0.01" />
              <UINumberInput v-model="form.discount_4" label="Discount 4" step="0.01" />
              <UINumberInput v-model="form.discount_5" label="Discount 5" step="0.01" />
              <UINumberInput v-model="form.discount_amount" label="Discount Amount" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
            </UIFormSection>
            <UIFormSection title="Add-ons" :cols="3">
              <UINumberInput v-model="form.addon_1" label="Add-on 1" step="0.01" />
              <UINumberInput v-model="form.addon_2" label="Add-on 2" step="0.01" />
              <UINumberInput v-model="form.addon_3" label="Add-on 3" step="0.01" />
              <UINumberInput v-model="form.addon_4" label="Add-on 4" step="0.01" />
              <UINumberInput v-model="form.addon_5" label="Add-on 5" step="0.01" />
              <UINumberInput v-model="form.addon_amount" label="Add-on Amount" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
            </UIFormSection>
            <UIFormSection title="Stock Levels" :cols="4">
              <UIReadOnlyField
                label="Selling Area"
                :value="form.stock_selling_area"
                format="number" />
              <UIReadOnlyField label="Stockroom" :value="form.stock_stockroom" format="number" />
              <UIReadOnlyField label="BIN" :value="form.stock_bin" format="number" />
              <UIReadOnlyField label="Bad Order" :value="form.stock_bad_order" format="number" />
              <UIReadOnlyField label="Booked" :value="form.stock_book" format="number" />
              <UIReadOnlyField label="On Order" :value="form.stock_on_order" format="number" />
              <UINumberInput v-model="form.stock_reorder_point" label="Reorder Point" step="0.01" />
              <UINumberInput v-model="form.stock_limit" label="Stock Limit" step="0.01" />
            </UIFormSection>
            <ItemLocations v-if="!isNew" :itemId="route.params.id?.toString?.() || ''" />
          </div>
        </template>
        <template #pricing>
          <div class="grid grid-cols-3 gap-2">
            <UIFormSection title="Piece (PC)" :cols="1" default-open>
              <UIInput
                v-model="form.piece_barcode"
                label="Barcode"
                maxlength="15"
                class="sm:col-span-2" />
              <UINumberInput value="1" label="Pcs per Unit" disabled />
              <UINumberInput v-model="form.piece_price_1" label="Price 1 (Regular)" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.piece_price_2" label="Price 2" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.piece_price_3" label="Price 3" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.piece_price_4" label="Price 4 (Main)" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.piece_price_5" label="Price 5" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.piece_price_6" label="Price 6" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.piece_price_7" label="Price 7" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
            </UIFormSection>
            <UIFormSection title="Case (CS)" :cols="1" default-open>
              <UIInput v-model="form.case_barcode" label="Barcode" maxlength="15" />
              <UINumberInput v-model="form.case_conversion" label="Pcs per Case" step="0.01" />
              <UINumberInput v-model="form.case_price_1" label="Price 1 (Regular)" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.case_price_2" label="Price 2" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.case_price_3" label="Price 3" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.case_price_4" label="Price 4 (Main)" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.case_price_5" label="Price 5" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.case_price_6" label="Price 6" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.case_price_7" label="Price 7" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
            </UIFormSection>
            <UIFormSection title="Whole (WH)" :cols="1" default-open>
              <UIInput v-model="form.whole_barcode" label="Barcode" maxlength="15" />
              <UINumberInput v-model="form.whole_conversion" label="Pcs per WH Unit" step="0.01" />
              <UINumberInput v-model="form.whole_price_1" label="Price 1 (Regular)" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.whole_price_2" label="Price 2" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.whole_price_3" label="Price 3" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.whole_price_4" label="Price 4 (Main)" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.whole_price_5" label="Price 5" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.whole_price_6" label="Price 6" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
              <UINumberInput v-model="form.whole_price_7" label="Price 7" step="0.01">
                <template #prepend>₱</template>
              </UINumberInput>
            </UIFormSection>
            <UIFormSection title="Markups" :cols="4" :default-open="false" class="col-span-3">
              <UINumberInput v-model="form.markup_1" label="Markup 1" step="0.01" />
              <UINumberInput v-model="form.markup_2" label="Markup 2" step="0.01" />
              <UINumberInput v-model="form.markup_3" label="Markup 3" step="0.01" />
              <UINumberInput v-model="form.markup_4" label="Markup 4" step="0.01" />
              <UINumberInput v-model="form.markup_5" label="Markup 5" step="0.01" />
              <UINumberInput v-model="form.markup_6" label="Markup 6" step="0.01" />
              <UINumberInput v-model="form.markup_7" label="Markup 7" step="0.01" />
              <UINumberInput v-model="form.markup_8" label="Markup 8" step="0.01" />
              <UINumberInput v-model="form.markup_9" label="Markup 9" step="0.01" />
              <UINumberInput v-model="form.markup_10" label="Markup 10" step="0.01" />
            </UIFormSection>
          </div>
        </template>
        <template #booked>
          <ItemBookedOrderSlips v-if="!isNew" :itemId="route.params.id?.toString?.() || ''" />
        </template>
        <template #ledger>
          <ItemLedger v-if="!isNew" :itemId="route.params.id?.toString?.() || ''" />
        </template>
        <template #statistics>
          <ItemStatistics v-if="!isNew" :itemId="route.params.id?.toString?.() || ''" />
        </template>
        <template #cost-history>
          <ItemCostHistory v-if="!isNew" :itemId="route.params.id?.toString?.() || ''" />
        </template>
        <template #purchases>
          <ItemPurchaseHistory v-if="!isNew" :itemId="route.params.id?.toString?.() || ''" />
        </template>
      </UITabs>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
const route = useRoute();

const isNew = computed(() => route.params.id === "new");
const activeTab = ref("basic");

const tabs = computed(() => [
  { value: "basic", label: "Basic Info" },
  { value: "supplier", label: "Supplier & Stock" },
  { value: "pricing", label: "Price Scheme" },
  ...(isNew.value
    ? []
    : [
        { value: "booked", label: "Booked" },
        { value: "ledger", label: "Ledger" },
        { value: "statistics", label: "Statistics" },
        { value: "cost-history", label: "Cost History" },
        { value: "purchases", label: "Purchases" },
      ]),
]);

// Form state — initialize with empty values
const form = ref<Record<string, any>>({
  id: null,
  code: "",
  lookup_code: "",
  description: "",
  short_description: "",
  type: "",
  tag: "",
  department_id: null,
  classification_id: null,
  category_id: null,
  sub_category_id: null,
  inactive: false,
  taxable: false,
  track_inventory: false,
  with_serial: false,
  with_expiry: false,
  with_alias: false,
  senior_discount: false,
  multi_supplier: false,
  weight: null,
  weight_uom: "",
  volume: null,
  volume_uom: "",
  supplier_id: null,
  order_minimum: null,
  order_uom: "",
  order_conversion: null,
  supplier_cost: null,
  cost_discount: null,
  cost_add: null,
  cost_net: null,
  unit_supplier_cost: null,
  unit_cost_discount: null,
  unit_cost_add: null,
  unit_cost_net: null,
  discount_1: null,
  discount_2: null,
  discount_3: null,
  discount_4: null,
  discount_5: null,
  discount_amount: null,
  addon_1: null,
  addon_2: null,
  addon_3: null,
  addon_4: null,
  addon_5: null,
  addon_amount: null,
  stock_selling_area: 0,
  stock_stockroom: 0,
  stock_bin: 0,
  stock_bad_order: 0,
  stock_book: 0,
  stock_on_order: 0,
  stock_reorder_point: null,
  stock_limit: null,
  piece_barcode: "",
  piece_price_1: null,
  piece_price_2: null,
  piece_price_3: null,
  piece_price_4: null,
  piece_price_5: null,
  piece_price_6: null,
  piece_price_7: null,
  case_barcode: "",
  case_conversion: null,
  case_price_1: null,
  case_price_2: null,
  case_price_3: null,
  case_price_4: null,
  case_price_5: null,
  case_price_6: null,
  case_price_7: null,
  whole_barcode: "",
  whole_conversion: null,
  whole_price_1: null,
  whole_price_2: null,
  whole_price_3: null,
  whole_price_4: null,
  whole_price_5: null,
  whole_price_6: null,
  whole_price_7: null,
  markup_1: null,
  markup_2: null,
  markup_3: null,
  markup_4: null,
  markup_5: null,
  markup_6: null,
  markup_7: null,
  markup_8: null,
  markup_9: null,
  markup_10: null,
  created_by: null,
  created_at: null,
  updated_at: null,
  last_delivered_at: null,
  last_sold_at: null,
  last_inventory_at: null,
});

// Item type dropdown: A/B/C for new records, plus legacy O or 1 if the loaded record has one
const typeOptions = computed(() => {
  const base = [
    { value: "A", label: "A" },
    { value: "B", label: "B" },
    { value: "C", label: "C" },
  ];
  const current = form.value.type;
  if (current === "O" || current === "1") {
    base.push({ value: current, label: current });
  }
  return base;
});

// Numeric fields that arrive from the API as strings (decimals) and must be
// coerced to numbers — shared by the edit-load watch and the duplicate prefill.
const NUMERIC_FIELDS = [
  "weight",
  "volume",
  "order_minimum",
  "order_conversion",
  "supplier_cost",
  "cost_discount",
  "cost_add",
  "cost_net",
  "unit_supplier_cost",
  "unit_cost_discount",
  "unit_cost_add",
  "unit_cost_net",
  "discount_1",
  "discount_2",
  "discount_3",
  "discount_4",
  "discount_5",
  "discount_amount",
  "addon_1",
  "addon_2",
  "addon_3",
  "addon_4",
  "addon_5",
  "addon_amount",
  "stock_selling_area",
  "stock_stockroom",
  "stock_bin",
  "stock_bad_order",
  "stock_book",
  "stock_on_order",
  "stock_reorder_point",
  "stock_limit",
  "case_conversion",
  "whole_conversion",
  "piece_price_1",
  "piece_price_2",
  "piece_price_3",
  "piece_price_4",
  "piece_price_5",
  "piece_price_6",
  "piece_price_7",
  "case_price_1",
  "case_price_2",
  "case_price_3",
  "case_price_4",
  "case_price_5",
  "case_price_6",
  "case_price_7",
  "whole_price_1",
  "whole_price_2",
  "whole_price_3",
  "whole_price_4",
  "whole_price_5",
  "whole_price_6",
  "whole_price_7",
  "markup_1",
  "markup_2",
  "markup_3",
  "markup_4",
  "markup_5",
  "markup_6",
  "markup_7",
  "markup_8",
  "markup_9",
  "markup_10",
];

// Load item data if editing
const { data: item, suspense } = useItemQuery(route.params.id as string);
if (!isNew.value) await suspense();

if (!isNew.value) {
  useRealtimeInvalidation({ endpoint: "items", id: () => route.params.id as string });
}

useHead({
  title: computed(() => {
    if (isNew.value) return "New Item";
    return `Item ${item.value?.code ?? item.value?.id ?? ""}`;
  }),
});

watch(
  item,
  (data) => {
    if (!data) return;
    Object.assign(form.value, data);
    coerceNumbers(form.value, NUMERIC_FIELDS);
  },
  { immediate: true },
);

// Load dropdown options
const { records: departments } = useLookup("departments");
const { records: classifications } = useLookup("classifications");
const { records: categories } = useLookup("categories");
const { records: subcategories } = useLookup("sub-categories");
const { records: suppliers } = useLookup("suppliers", undefined, { perPage: 200 });

const departmentOptions = computed(() =>
  departments.value.map((d: any) => ({ value: d.id, label: d.name || d.code })),
);

const classificationOptions = computed(() =>
  classifications.value
    .filter((c: any) => !form.value.department_id || c.department_id == form.value.department_id)
    .map((c: any) => ({ value: c.id, label: c.name || String(c.code) })),
);

const categoryOptions = computed(() =>
  categories.value
    .filter(
      (c: any) =>
        !form.value.classification_id || c.classification_id == form.value.classification_id,
    )
    .map((c: any) => ({ value: c.id, label: c.name || String(c.code) })),
);

const subcategoryOptions = computed(() =>
  subcategories.value
    .filter((sc: any) => !form.value.category_id || sc.category_id == form.value.category_id)
    .map((s: any) => ({ value: s.id, label: s.name || String(s.code) })),
);

const supplierSearchOptions = computed(() =>
  suppliers.value.map((s: any) => ({ value: s.id, label: `${s.code} — ${s.name}` })),
);

// Computed cost net
const computedCostNet = computed(() => {
  const cost = Number(form.value.supplier_cost) || 0;
  const disc = Number(form.value.cost_discount) || 0;
  const add = Number(form.value.cost_add) || 0;
  return cost - disc + add;
});

const computedUnitCostNet = computed(() => {
  const cost = Number(form.value.unit_supplier_cost) || 0;
  const disc = Number(form.value.unit_cost_discount) || 0;
  const add = Number(form.value.unit_cost_add) || 0;
  return cost - disc + add;
});

// Save
const { create, update, isCreating, isUpdating } = useItemMutations();
const isSaving = computed(() => isCreating.value || isUpdating.value);

async function save() {
  try {
    if (isNew.value) {
      const created = await create(form.value);
      navigateTo(`/items/${created.id}`);
    } else {
      await update({ id: route.params.id as string, payload: form.value });
    }
  } catch (err: any) {
    console.error("Save failed:", err);
  }
}

// Duplicate: ?from=<id> on the new-item page prefills the form from an existing
// item, minus the identity fields so the user assigns a fresh code + barcodes.
// Runs last (after every composable) so its await is the only one in setup.
if (isNew.value && route.query.from) {
  const { $api } = useNuxtApp();
  const source = await $api<Record<string, any>>(`/items/${route.query.from}`).catch(() => null);
  if (source) {
    for (const k of [
      "id",
      "code",
      "lookup_code",
      "piece_barcode",
      "case_barcode",
      "whole_barcode",
      "created_at",
      "updated_at",
      "created_by",
      "updated_by",
      "deleted_at",
    ]) {
      delete source[k];
    }
    Object.assign(form.value, source);
    coerceNumbers(form.value, NUMERIC_FIELDS);
  }
}
</script>
