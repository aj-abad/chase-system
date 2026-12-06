<template>
  <UIFormSection title="Document Info" :default-open="true" :cols="3">
    <UISearchableSelect
      label="Salesman"
      v-model="form.salesman_id"
      :options="salesmanOptions"
      placeholder="Select salesman..."
      :readonly="readonly"
      async
      v-model:search-term="salesmanSearch"
      :is-searching="isSearchingSalesmen"
      :selected-label="selectedSalesmanLabel"
      @select="onSalesmanSelect" />
    <UIDatePicker label="Delivery Date" v-model="form.delivery_date" :readonly="readonly" />
    <UISearchableSelect
      label="Location"
      v-model="form.location"
      :options="locationOptions"
      placeholder="Select location..."
      :readonly="readonly" />
    <UISearchableSelect
      label="Area"
      v-model="form.area"
      :options="areaOptions"
      placeholder="Select area..."
      :readonly="readonly" />
    <UISelect
      label="Route"
      v-model="form.route"
      :options="routeOptions"
      placeholder="Select route..."
      :readonly="readonly" />
    <UIInput label="Vehicle" v-model="form.vehicle" :readonly="readonly" />
    <div class="col-span-full">
      <UIInput label="Remarks" v-model="form.remarks" :readonly="readonly" />
      <p
        v-if="doc?.status === 'CANCELLED'"
        class="mt-2 rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
        <span v-if="!!doc?.cancelled_reason">
          <span class="text-black/60">Cancellation Reason:</span> {{ doc.cancelled_reason }}
        </span>
        <span v-else> No cancellation reason provided. </span>
      </p>
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
import type { VanLoading, VanLoadingPayload } from "~/composables/api/types/van-loading";

defineProps<{ readonly?: boolean }>();

const doc = inject<Ref<VanLoading | undefined>>("doc")!;
const form = inject<Partial<VanLoadingPayload>>("form")!;

const salesmanSearch = ref("");
const {
  options: salesmanOptions,
  isSearching: isSearchingSalesmen,
  selectedLabel: selectedSalesmanLabel,
  onSelect: onSalesmanSelect,
} = useServerSearch("salesmen", salesmanSearch, {
  labelFn: (s: any) => `${s.code} — ${s.name}`,
  valueFn: (s: any) => s.id,
  initialValue: computed(() => form.salesman_id ?? null),
});

const locationOptions = [
  { value: "STOCKROOM", label: "STOCKROOM" },
  { value: "SELLING AREA", label: "SELLING AREA" },
];

const { records: areaRecords } = useLookup("areas");
const areaOptions = computed(() =>
  areaRecords.value.map((a: any) => ({
    value: a.name || a.code,
    label: `${a.code} — ${a.name || ""}`.trim(),
  })),
);

const { records: routeRecords } = useLookup("routes");
const routeOptions = computed(() =>
  routeRecords.value.map((r: any) => ({
    value: r.id,
    label: `${r.code} — ${r.name || ""}`.trim(),
  })),
);
</script>
