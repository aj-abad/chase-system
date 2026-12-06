<template>
  <UISelect label="Pay Type" v-model="model" :readonly="readonly" :options="payTypeOptions" />
</template>

<script setup lang="ts">
const props = defineProps<{
  readonly?: boolean;
}>();

const model = defineModel<string>();
const payTypeOptions = [
  { value: "CASH", label: "Cash" },
  { value: "CREDIT", label: "Credit" },
];
</script>
