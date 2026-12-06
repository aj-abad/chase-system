<template>
  <fieldset class="rounded-lg border border-black/10 overflow-hidden bg-white isolate">
    <button
      type="button"
      class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-black/80 hover:bg-zinc-50 cursor-pointer "
      @click="open = !open">
      <span>{{ title }}</span>
      <PhCaretDown
        class="size-4 text-black/40 transition-transform"
        :class="{ '-rotate-180': open }" />
    </button>
    <div v-show="open" :class="cn('border-t border-black/10 px-4 py-4 space-y-4', contentClass)">
      <slot name="prepend" />
      <div :class="gridClass">
        <slot />
      </div>
    </div>
  </fieldset>
</template>

<script setup lang="ts">
import { PhCaretDown } from "@phosphor-icons/vue";

const {
  title,
  cols = 3,
  defaultOpen = true,
  contentClass = "",
} = defineProps<{
  title: string;
  cols?: 1 | 2 | 3 | 4;
  defaultOpen?: boolean;
  contentClass?: string;
}>();

const open = ref(defaultOpen);

const gridClass = computed(() => {
  const colMap: Record<number, string> = {
    1: "grid grid-cols-1 gap-4",
    2: "grid grid-cols-1 sm:grid-cols-2 gap-4",
    3: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4",
    4: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4",
  };
  return colMap[cols];
});
</script>
