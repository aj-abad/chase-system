<template>
  <!--
    The party a stock transfer goes to or comes from. Legacy called the field
    "Branch", but its branch table was the supplier list (V37 BEVI ASIA
    PACIFIC on TTO1 #3368), so the supplier picker leads; the branch select is
    for the company warehouse and the few destinations that are not a
    supplier. Picking one clears the other.
  -->
  <SharedSelectSupplier v-model="supplierId" :readonly="readonly" />
  <UISelect
    :label="branchLabel"
    v-model="branchId"
    :options="branchOptions"
    placeholder="Not a supplier? Pick a branch..."
    :readonly="readonly" />
</template>

<script setup lang="ts">
withDefaults(defineProps<{ readonly?: boolean; branchLabel?: string }>(), { branchLabel: "…or Branch" });

const supplierId = defineModel<number | string | null>("supplierId");
const branchId = defineModel<number | string | null>("branchId");

// The branches table carries the legacy list — mostly suppliers under their
// V-code or the older bare number (121 = V121). Those are offered through the
// supplier picker; keep here only what is not a supplier.
const { records: branches } = useLookup("branches");
const { records: suppliers } = useLookup("suppliers", undefined, { perPage: 200 });
const branchOptions = computed(() => {
  const codes = new Set((suppliers.value ?? []).map((s: any) => String(s.code)));
  return (branches.value ?? [])
    .filter((b: any) => !codes.has(String(b.code)) && !codes.has(`V${b.code}`))
    .map((b: any) => ({ value: b.id, label: `${b.code} — ${b.name}` }));
});

watch(supplierId, (v) => {
  if (v) branchId.value = null;
});
watch(branchId, (v) => {
  if (v) supplierId.value = null;
});
</script>
