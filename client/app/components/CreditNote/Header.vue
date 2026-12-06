<template>
  <div class="space-y-2">
    <UIFormSection title="Document Info" :default-open="true" :cols="3">
      <UISelect
        label="Site"
        v-model="form.site_code"
        :options="siteOptions"
        :readonly="readonly"
        placeholder="Select site..." />
      <UISearchableSelect
        label="Customer"
        v-model="form.customer_code"
        v-model:search-term="customerSearch"
        :options="customerOptions"
        :is-searching="customerSearching"
        :selected-label="customerSelectedLabel"
        :readonly="readonly"
        async
        placeholder="Search customer code or name..."
        @select="(v) => onCustomerSelect(v as string)" />
      <UIInput label="Prepared By" v-model="form.prepared_by" :readonly="readonly" />

      <UIDatePicker label="Credit Date" v-model="form.credit_date" :readonly="readonly" />
      <UIDatePicker label="Document Date" v-model="form.doc_date" :readonly="readonly" />
      <UISelect
        label="Principal"
        v-model="form.principal_code"
        :options="principalOptions"
        :readonly="readonly"
        placeholder="Select principal..." />

      <UISearchableSelect
        label="Program"
        v-model="form.program_code"
        v-model:search-term="programSearch"
        :options="programOptions"
        :is-searching="programSearching"
        :selected-label="programSelectedLabel"
        :readonly="readonly"
        async
        placeholder="Search program..."
        @select="(v) => onProgramSelect(v as string)" />
    </UIFormSection>

    <UIFormSection title="Print Titles" :default-open="false" :cols="2">
      <UIInput label="Title 1" v-model="form.title_1" :readonly="readonly" />
      <UIInput label="Title 2" v-model="form.title_2" :readonly="readonly" />
      <UIInput label="Title 3" v-model="form.title_3" :readonly="readonly" />
      <UIInput label="Title 4" v-model="form.title_4" :readonly="readonly" />
    </UIFormSection>

    <p
      v-if="doc?.doc_status_name === 'CANCELLED' && doc?.cancelled_reason"
      class="rounded-lg border border-black/10 bg-zinc-50 px-4 py-3 text-sm text-black/70">
      <span class="text-black/60">Cancellation Reason:</span> {{ doc.cancelled_reason }}
    </p>
  </div>
</template>

<script setup lang="ts">
import type { CreditNote } from "~/composables/api/types/credit-note";

const { readonly = false } = defineProps<{ readonly?: boolean }>();

const form = inject<Partial<CreditNote>>("form")!;
const doc = inject<Ref<CreditNote | undefined>>("doc")!;

const readonlyRef = computed(() => readonly);

// Site + principal are tiny lookups — fetch all, present as fixed selects.
const { records: sites } = useLookup("sites");
const siteOptions = computed(() =>
  sites.value.map((s: any) => ({ value: s.site_code, label: s.site_code })),
);
const { records: principals } = useLookup("principals");
const principalOptions = computed(() =>
  principals.value.map((p: any) => ({ value: p.principal_code, label: p.principal_code })),
);

// Customer — async server search over cn_customers, keyed by legacy_code.
const customerSearch = ref("");
const {
  options: customerOptions,
  isSearching: customerSearching,
  selectedLabel: customerSelectedLabel,
  onSelect: onCustomerSelect,
} = useServerSearch("cn-customers", customerSearch, {
  labelFn: (c: any) => `${c.legacy_code}${c.name ? " – " + c.name : ""}`,
  valueFn: (c: any) => c.legacy_code,
  initialValue: computed(() => form.customer_code),
  readonly: readonlyRef,
});

// Program — async server search over programs, keyed by program_code.
const programSearch = ref("");
const {
  options: programOptions,
  isSearching: programSearching,
  selectedLabel: programSelectedLabel,
  onSelect: onProgramSelect,
} = useServerSearch("programs", programSearch, {
  labelFn: (p: any) => `${p.program_code}${p.description ? " – " + p.description : ""}`,
  valueFn: (p: any) => p.program_code,
  initialValue: computed(() => form.program_code),
  readonly: readonlyRef,
});
</script>
