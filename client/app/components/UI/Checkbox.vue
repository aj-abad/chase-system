<template>
  <label
    :for="id"
    :class="srOnly ? 'sr-only' : 'inline-flex items-center gap-2 text-sm align-middle'">
    <CheckboxRoot
      :id="id"
      :model-value="checkedValue"
      :disabled="disabled"
      class="size-4 shrink-0 rounded border border-black/20 bg-white inline-flex items-center justify-center outline-none focus-visible:ring-2 focus-visible:ring-black/10 focus-visible:ring-offset-2 data-[state=checked]:bg-black data-[state=checked]:border-black data-[state=indeterminate]:bg-black data-[state=indeterminate]:border-black disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
      @update:model-value="$emit('update:modelValue', $event === true)">
      <CheckboxIndicator class="text-white inline-flex items-center justify-center">
        <PhMinus v-if="indeterminate" class="size-3" weight="bold" />
        <PhCheck v-else class="size-3" weight="bold" />
      </CheckboxIndicator>
    </CheckboxRoot>
    <span v-if="label">{{ label }}</span>
  </label>
</template>

<script setup lang="ts">
import { CheckboxRoot, CheckboxIndicator } from "reka-ui";
import { PhCheck, PhMinus } from "@phosphor-icons/vue";

const props = defineProps<{
  label: string;
  modelValue?: boolean;
  indeterminate?: boolean;
  disabled?: boolean;
  srOnly?: boolean;
}>();

defineEmits<{
  "update:modelValue": [value: boolean];
}>();

const id = useId();

const checkedValue = computed<boolean | "indeterminate">(() =>
  props.indeterminate ? "indeterminate" : !!props.modelValue,
);
</script>
