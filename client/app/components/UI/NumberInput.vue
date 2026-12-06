<template>
  <div class="space-y-1.5" :class="containerClass">
    <template v-if="!readonly">
      <label :for="id" :class="srOnly ? 'sr-only' : 'field-label'">{{
        label
      }}</label>
      <div class="relative">
        <span
          v-if="hasPrepend"
          :class="['absolute inset-y-0 flex items-center text-black/40 pointer-events-none', prependIconClasses[props.size]]">
          <slot name="prepend" />
        </span>
        <input
          :id="id"
          type="number"
          :value="modelValue"
          :step="step"
          :min="min"
          :max="max"
          v-bind="$attrs"
          :class="['tabular-nums w-full rounded-lg border border-black/20 outline-none focus:border-black focus:ring-2 focus:ring-black/10 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none', hasPrepend ? prependSizeClasses[props.size] : sizeClasses[props.size]]"
          @input="
            $emit(
              'update:modelValue',
              ($event.target as HTMLInputElement).value === ''
                ? null
                : Number(($event.target as HTMLInputElement).value),
            )
          " />
      </div>
    </template>
    <template v-else>
      <dl>
        <dt class="field-label" :class="{'sr-only': srOnly}">{{ label }}</dt>
        <dd class="field-value tabular-nums" v-bind="$attrs">
          <span v-if="hasPrepend && modelValue != null" class="mr-0.5 text-black/40">
            <slot name="prepend" />
          </span>
          {{ modelValue }}
        </dd>
      </dl>
    </template>
  </div>
</template>

<script setup lang="ts">
defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    label: string;
    modelValue?: number | null;
    step?: string;
    min?: number;
    max?: number;
    containerClass?: string;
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

const prependSizeClasses: Record<"sm" | "md", string> = {
  md: "pl-9 pr-3 py-2 text-sm",
  sm: "pl-7 pr-2 py-1 text-xs",
};

const prependIconClasses: Record<"sm" | "md", string> = {
  md: "left-3 text-sm",
  sm: "left-2 text-xs",
};

const slots = useSlots();
const hasPrepend = computed(() => !!slots.prepend);

defineEmits<{
  "update:modelValue": [value: number | null];
}>();

const id = useId();
</script>
