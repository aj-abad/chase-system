<template>
  <div class="space-y-1.5">
    <template v-if="!readonly">
      <label :for="id" :class="srOnly ? 'sr-only' : 'field-label'">{{ label }}</label>
      <SelectRoot v-model="selectedValue" :disabled="props.disabled">
        <SelectTrigger
          :id="id"
          :class="[
            'flex items-center justify-between w-full rounded-lg border border-black/20 outline-none focus:border-black focus:ring-2 focus:ring-black/10 focus:ring-offset-2 cursor-pointer data-placeholder:text-black/40 data-disabled:opacity-50 data-disabled:cursor-not-allowed',
            sizeClasses[props.size],
          ]">
          <SelectValue :placeholder="placeholder || 'Select...'" />
          <SelectIcon class="ml-2 mr-0.5 text-black/40">
            <PhCaretUpDown class="size-4" />
          </SelectIcon>
        </SelectTrigger>
        <SelectPortal>
          <SelectContent
            position="popper"
            :side-offset="4"
            class="z-50 max-h-60 w-(--reka-select-trigger-width) overflow-hidden rounded-lg border border-black/10 bg-white shadow-lg">
            <SelectScrollUpButton class="flex items-center justify-center py-1 text-black/40">
              <PhCaretUp class="size-3.5" />
            </SelectScrollUpButton>
            <SelectViewport class="p-1">
              <SelectItem
                v-for="opt in options"
                :key="opt.value"
                :value="String(opt.value)"
                class="relative flex items-center rounded-md px-2 py-1.5 pl-7 text-sm cursor-pointer  outline-none data-highlighted:bg-zinc-100">
                <SelectItemIndicator class="absolute left-1.5 inline-flex items-center">
                  <PhCheck class="size-3.5" />
                </SelectItemIndicator>
                <SelectItemText>{{ opt.label }}</SelectItemText>
              </SelectItem>
            </SelectViewport>
            <SelectScrollDownButton class="flex items-center justify-center py-1 text-black/40">
              <PhCaretDown class="size-3.5" />
            </SelectScrollDownButton>
          </SelectContent>
        </SelectPortal>
      </SelectRoot>
    </template>
    <template v-else>
      <dl>
        <dt class="field-label">{{ label }}</dt>
        <dd class="field-value">
          {{ readonlyLabel }}
        </dd>
      </dl>
    </template>
  </div>
</template>

<script setup lang="ts">
import {
  SelectRoot,
  SelectTrigger,
  SelectValue,
  SelectIcon,
  SelectPortal,
  SelectContent,
  SelectViewport,
  SelectItem,
  SelectItemText,
  SelectItemIndicator,
  SelectScrollUpButton,
  SelectScrollDownButton,
} from "reka-ui";
import { PhCaretUpDown, PhCaretUp, PhCaretDown, PhCheck } from "@phosphor-icons/vue";

export interface SelectOption {
  value: string | number;
  label: string;
}

const props = withDefaults(
  defineProps<{
    label: string;
    options: SelectOption[];
    placeholder?: string;
    disabled?: boolean;
    srOnly?: boolean;
    readonly?: boolean;
    size?: "sm" | "md";
  }>(),
  { size: "md" },
);

const sizeClasses: Record<"sm" | "md", string> = {
  md: "px-3 py-2 text-sm",
  sm: "px-2 py-1 text-xs",
};

const modelValue = defineModel<string | number | null>();
const id = useId();

const readonlyLabel = computed(() => {
  if (modelValue.value == null) return '\u2014';
  const match = props.options.find((opt) => String(opt.value) === String(modelValue.value));
  return match?.label || '\u2014';
});

// Reka UI Select works with strings, so we bridge the conversion
const selectedValue = computed({
  get() {
    return modelValue.value != null ? String(modelValue.value) : undefined;
  },
  set(val: string | undefined) {
    if (val === undefined) {
      modelValue.value = null;
      return;
    }
    // Try to preserve the original type from options
    const match = props.options.find((opt) => String(opt.value) === val);
    modelValue.value = match ? match.value : val;
  },
});
</script>
