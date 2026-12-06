<template>
  <UISelect sr-only size="sm" label="UOM" v-model="model" :options="options" />
</template>

<script setup lang="ts">
const { allowed } = defineProps<{
  /** UOM codes the item is configured for; omit to allow all. */
  allowed?: string[];
}>();

const model = defineModel<string>();

const options = computed(() => {
  const uoms = allowed?.length ? [...allowed] : [...ALL_UOMS];
  // Keep the line's current UOM selectable even when the item no longer
  // carries it (legacy documents) so the select doesn't render blank.
  if (model.value && !uoms.includes(model.value)) uoms.unshift(model.value);
  return uoms.map((u) => ({ value: u, label: u }));
});
</script>
