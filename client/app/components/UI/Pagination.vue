<template>
  <div v-if="lastPage > 1" class="flex items-center justify-between text-xs py-2 tabular-nums">
    <p class="text-black/40 text-xs">
      Showing {{ from.toLocaleString() }}–{{ to.toLocaleString() }} of
      {{ total.toLocaleString() }} records
    </p>
    <div class="flex items-center gap-1">
      <button
        :disabled="currentPage <= 1"
        class="rounded-lg px-2 py-1.5 text-black/60 hover:bg-zinc-100 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
        @click="$emit('update:currentPage', currentPage - 1)">
        <PhCaretLeft class="size-4" />
      </button>
      <template v-for="page in visiblePages" :key="page">
        <span v-if="page === '...'" class="px-2 text-black/30  pointer-events-none">...</span>
        <button
          v-else
          :class="page === currentPage ? 'bg-black text-white' : 'text-black/60 hover:bg-zinc-100'"
          class="rounded-lg px-2 py-1.5 font-medium cursor-pointer"
          @click="$emit('update:currentPage', page as number)">
          <div class="min-w-[2ch]">{{ page }}</div>
        </button>
      </template>
      <button
        :disabled="currentPage >= lastPage"
        class="rounded-lg px-2 py-1.5 text-black/60 hover:bg-zinc-100 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer"
        @click="$emit('update:currentPage', currentPage + 1)">
        <PhCaretRight class="size-4" />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { PhCaretLeft, PhCaretRight } from "@phosphor-icons/vue";

const props = defineProps<{
  currentPage: number;
  lastPage: number;
  total: number;
  from: number;
  to: number;
}>();

defineEmits<{
  "update:currentPage": [page: number];
}>();

const visiblePages = computed(() => {
  const pages: (number | string)[] = [];
  const { currentPage, lastPage } = props;

  if (lastPage <= 9) {
    for (let i = 1; i <= lastPage; i++) pages.push(i);
    return pages;
  }

  pages.push(1);
  if (currentPage > 4) pages.push("...");

  const start = Math.max(2, currentPage - 2);
  const end = Math.min(lastPage - 1, currentPage + 2);
  for (let i = start; i <= end; i++) pages.push(i);

  if (currentPage < lastPage - 3) pages.push("...");
  pages.push(lastPage);

  return pages;
});
</script>
