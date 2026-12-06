<template>
  <div class="space-y-1.5" :class="containerClass || ''">
    <template v-if="!readonly">
      <label :for="id" :class="srOnly ? 'sr-only' : 'field-label'">{{ label }}</label>
      <div class="relative">
        <span
          v-if="hasPrepend"
          :class="['absolute inset-y-0 flex items-center text-black/40 pointer-events-none', prependIconClasses[size]]">
          <slot name="prepend" />
        </span>
        <input
          :id="id"
          v-model="model"
          v-bind="$attrs"
          :class="['w-full bg-white rounded-lg border border-black/20 outline-none focus:border-black focus:ring focus:ring-black focus:ring-inset disabled:opacity-50 disabled:cursor-not-allowed', hasPrepend ? prependSizeClasses[size] : sizeClasses[size]]" />
      </div>
    </template>
    <template v-else>
      <dl>
        <dt class="field-label">{{ label }}</dt>
        <dd class="field-value">
          <span v-if="hasPrepend && model" class="mr-0.5 text-black/40">
            <slot name="prepend" />
          </span>
          {{ model || '\u2014' }}
        </dd>
      </dl>
    </template>
  </div>
</template>

<script setup lang="ts">
defineOptions({ inheritAttrs: false });

const { label, srOnly = false, size = "md" } = defineProps<{
  label: string;
  srOnly?: boolean;
  containerClass?: string;
  readonly?: boolean;
  size?: "sm" | "md";
}>();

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

const model = defineModel<string | null>();
const id = useId();
</script>
