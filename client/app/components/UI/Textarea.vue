<template>
  <div class="space-y-1.5" :class="containerClass || ''">
    <template v-if="!readonly">
      <label :for="id" :class="srOnly ? 'sr-only' : 'field-label'">{{
        label
      }}</label>
      <textarea
        :id="id"
        v-model="model"
        v-bind="$attrs"
        class="w-full rounded-lg border border-black/20 px-3 py-2 text-sm outline-none focus:border-black focus:ring-2 focus:ring-black/10 focus:ring-offset-2 resize-none disabled:opacity-50 disabled:cursor-not-allowed" />
    </template>
    <template v-else>
      <dl>
        <dt class="field-label">{{ label }}</dt>
        <dd class="field-value">
          {{ model || '\u2014' }}
        </dd>
      </dl>
    </template>
  </div>
</template>

<script setup lang="ts">
defineOptions({ inheritAttrs: false });

const { label, srOnly = false } = defineProps<{
  label: string;
  srOnly?: boolean;
  containerClass?: string;
  readonly?: boolean;
}>();

const model = defineModel<string | null>();
const id = useId();
</script>
