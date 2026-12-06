<template>
  <template v-for="filter in filters" :key="filter.key">
    <!-- Period -->
    <UIDateRangePicker
      v-if="filter.type === 'date_range'"
      v-model="dateRange"
      :label="filter.label || 'Period'" />

    <!-- Document status -->
    <UIMultiSelect
      v-else-if="filter.type === 'status'"
      v-model="multi[filter.key]"
      :label="filter.label || 'Status'"
      :options="statusOptions" />

    <!-- Payment status -->
    <UIMultiSelect
      v-else-if="filter.type === 'pay_status'"
      v-model="multi[filter.key]"
      :label="filter.label || 'Pay Status'"
      :options="payStatusOptions" />

    <!-- Server-searched lookups (suppliers, customers) -->
    <UIMultiSelect
      v-else-if="filter.type === 'lookup_multi' && asyncSources[filter.source!]"
      v-model="multi[filter.key]"
      v-model:search-term="asyncSources[filter.source!].search.value"
      :label="filter.label || filter.key"
      :options="asyncSources[filter.source!].options.value"
      async
      :is-searching="asyncSources[filter.source!].isSearching.value" />

    <!-- Small client-side lookups (departments, customer-groups) -->
    <UIMultiSelect
      v-else-if="filter.type === 'lookup_multi'"
      v-model="multi[filter.key]"
      :label="filter.label || filter.key"
      :options="staticSources[filter.source!] || []" />

    <!-- Stock sign -->
    <UISelect
      v-else-if="filter.type === 'stock_sign'"
      v-model="filterModel(filter.key).value"
      :label="filter.label || 'Stocks'"
      :options="stockSignOptions" />

    <!-- Fixed-option select (limit, price level) -->
    <UISelect
      v-else-if="filter.type === 'select'"
      v-model="filterModel(filter.key).value"
      :label="filter.label || filter.key"
      :options="(filter.options as any) || []" />

    <!-- Single date (as-of) -->
    <UIDatePicker
      v-else-if="filter.type === 'date'"
      v-model="filterModel(filter.key).value"
      :label="filter.label || filter.key"
      container-class="w-44" />

    <!-- Boolean toggle -->
    <label
      v-else-if="filter.type === 'boolean'"
      class="flex items-center gap-2 text-xs text-black/70 h-9 mt-5">
      <UICheckbox v-model="filterModel(filter.key).value" :label="filter.label || filter.key" />
    </label>

    <!-- Free text -->
    <UIInput
      v-else-if="filter.type === 'text'"
      v-model="filterModel(filter.key).value"
      :label="filter.label || filter.key"
      container-class="w-44"
      class="bg-white text-xs" />

    <!-- Numeric threshold (slow-moving qty / amount) -->
    <UIInput
      v-else-if="filter.type === 'number'"
      v-model="filterModel(filter.key).value"
      type="number"
      :label="filter.label || filter.key"
      container-class="w-40"
      class="bg-white text-xs" />
  </template>
</template>

<script setup lang="ts">
import type { WritableComputedRef } from "vue";
import type { ReportFilterDef } from "~/composables/api/queries/useReports";

const props = defineProps<{ filters: ReportFilterDef[] }>();
const params = defineModel<Record<string, any>>("params", { required: true });

// Period <-> start_date/end_date.
const dateRange = useDateRangeParam(params, { fromKey: "start_date", toKey: "end_date" });

/**
 * Model for a scalar filter control. Writing one changes which rows the report
 * matches, so the paging window has to start over — page 5 of the old result
 * set says nothing about the new one. Cached per key: a fresh computed on every
 * render would drop the control's binding.
 */
const scalarModels = new Map<string, WritableComputedRef<any>>();
function filterModel(key: string) {
  if (!scalarModels.has(key)) {
    scalarModels.set(
      key,
      computed({
        get: () => params.value[key],
        set: (v) => {
          params.value = { ...params.value, [key]: v, page: 1 };
        },
      }),
    );
  }
  return scalarModels.get(key)!;
}

// Document + payment statuses.
const { namesAsOptions: statusOptions } = useDocStatuses();
const { namesAsOptions: payStatusOptions } = usePayStatuses();

const stockSignOptions = [
  { value: "all", label: "All stocks" },
  { value: "nonzero", label: "Non-zero" },
  { value: "positive", label: "Positive" },
  { value: "negative", label: "Negative" },
  { value: "zero", label: "Zero" },
];

// Server-side searched lookups, keyed by source endpoint.
const supplierSearch = ref("");
const customerSearch = ref("");
const itemSearch = ref("");
const salesmanSearch = ref("");
const suppliers = useServerSearch("suppliers", supplierSearch, {
  labelFn: (s: any) => s.name || s.code,
  valueFn: (s: any) => s.id,
});
const customers = useServerSearch("customers", customerSearch, {
  labelFn: (c: any) => `${c.code} – ${c.name}`,
  valueFn: (c: any) => c.id,
});
const items = useServerSearch("items", itemSearch, {
  labelFn: (i: any) => `${i.code} – ${i.description}`,
  valueFn: (i: any) => i.id,
});
const salesmen = useServerSearch("salesmen", salesmanSearch, {
  labelFn: (s: any) => s.name || s.code,
  valueFn: (s: any) => s.id,
});
const asyncSources: Record<string, any> = {
  suppliers: { options: suppliers.options, isSearching: suppliers.isSearching, search: supplierSearch },
  customers: { options: customers.options, isSearching: customers.isSearching, search: customerSearch },
  items: { options: items.options, isSearching: items.isSearching, search: itemSearch },
  salesmen: { options: salesmen.options, isSearching: salesmen.isSearching, search: salesmanSearch },
};

// Small client-side lookups (departments: 2 rows, customer-groups: 6 rows).
// useLookup returns { records } (not { data }) — destructuring the wrong key
// left these undefined and crashed staticSources for any static lookup_multi.
const { records: departments } = useLookup("departments", undefined, { perPage: 200 });
const { records: groups } = useLookup("customer-groups");
// Merchandising hierarchy + item type: the item-set narrowing the legacy
// costing/off-take reports offered. Each is a few hundred rows at most.
const { records: classifications } = useLookup("classifications", undefined, { perPage: 500 });
const { records: categories } = useLookup("categories", undefined, { perPage: 500 });
const { records: subCategories } = useLookup("sub-categories", undefined, { perPage: 500 });
const { records: itemTypes } = useLookup("item-types", undefined, { perPage: 200 });
// Channel = the customer's type (legacy CUSTTYPE): a few dozen rows.
const { records: customerTypes } = useLookup("customer-types", undefined, { perPage: 200 });

const byId = (rows: any[]) => (rows ?? []).map((r: any) => ({ value: r.id, label: r.name || r.code }));

const staticSources = computed<Record<string, { value: any; label: string }[]>>(() => ({
  departments: byId(departments.value),
  "customer-groups": byId(groups.value),
  classifications: byId(classifications.value),
  categories: byId(categories.value),
  "sub-categories": byId(subCategories.value),
  "customer-types": byId(customerTypes.value),
  // Item type scopes items.type BY VALUE (a single character), not by FK —
  // see the item_types migration — so the option value is the code.
  "item-types": (itemTypes.value ?? []).map((t: any) => ({
    value: t.code,
    label: t.name && t.name !== t.code ? `${t.code} — ${t.name}` : t.code,
  })),
}));

// Multi-select state (arrays) bridged to CSV params, hydrated from the URL on setup.
function parseCsv(v: unknown): (string | number)[] {
  return typeof v === "string" && v !== "" ? v.split(",").filter(Boolean) : [];
}

const multiKeys = computed(() =>
  props.filters
    .filter((f) => f.type === "status" || f.type === "pay_status" || f.type === "lookup_multi")
    .map((f) => f.key),
);

const multi = reactive<Record<string, (string | number)[]>>({});
watchEffect(() => {
  for (const key of multiKeys.value) {
    if (!(key in multi)) multi[key] = parseCsv(params.value[key]);
  }
});
// Only write when a selection actually moved. The hydration pass above settles
// every key to the value it already had, and treating that as a filter change
// would snap a deep-linked `?page=3` back to page 1 on every load.
watch(
  multi,
  (val) => {
    const next = { ...params.value };
    let changed = false;
    for (const key of multiKeys.value) {
      const csv = (val[key] ?? []).join(",");
      if ((next[key] ?? "") === csv) continue;
      next[key] = csv;
      changed = true;
    }
    if (changed) params.value = { ...next, page: 1 };
  },
  { deep: true },
);

// Apply select defaults when the param is empty.
onMounted(() => {
  for (const f of props.filters) {
    if (f.type === "select" && f.default !== undefined && !params.value[f.key]) {
      params.value[f.key] = f.default;
    }
  }
});
</script>
