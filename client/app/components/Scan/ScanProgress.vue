<template>
  <div class="rounded-xl border border-black/10 bg-white p-4">
    <div class="flex items-baseline justify-between mb-2">
      <p class="text-sm font-medium">{{ completedItems }} of {{ totalItems }} items complete</p>
      <span class="text-sm tabular-nums text-black/50">{{ progressPercent }}%</span>
    </div>
    <div class="w-full bg-zinc-200 rounded-full h-2">
      <div
        class="h-2 rounded-full transition-all duration-300"
        :class="progressPercent === 100 ? 'bg-emerald-500' : 'bg-amber-500'"
        :style="{ width: progressPercent + '%' }" />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { ScanItem } from "./types";

interface Props {
  items: ScanItem[];
}

const props = defineProps<Props>();

const totalItems = computed(() => props.items.length);
const completedItems = computed(
  () => props.items.filter((si) => Number(si.scanned_qty) >= Number(si.ordered_qty)).length,
);
const progressPercent = computed(() =>
  totalItems.value > 0 ? Math.round((completedItems.value / totalItems.value) * 100) : 0,
);
</script>
