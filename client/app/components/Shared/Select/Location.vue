<template>
  <UISearchableSelect
    label="Location"
    v-model="model"
    :options="locationOptions"
    placeholder="Select location..."
    :readonly="readonly" />
</template>

<script setup lang="ts">
const props = defineProps<{
  readonly?: boolean;
  /** Restrict the offered locations. Defaults to the full stock-location enum. */
  allowed?: string[];
}>();

const model = defineModel<string>();

const ALL_LOCATIONS = ["STOCKROOM", "SELLING AREA", "BAD ORDER"];

const locationOptions = computed(() =>
  (props.allowed ?? ALL_LOCATIONS).map((v) => ({ value: v, label: v })),
);
</script>
