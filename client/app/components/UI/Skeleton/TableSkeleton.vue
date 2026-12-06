<template>
  <tr v-for="i in rows" :key="i" class="border-b border-black/5 last:border-0">
    <td class="td-base w-[14ch]">
      <div class="h-3 w-[10ch] rounded bg-black/8 animate-pulse" />
    </td>
    <td class="td-base w-[14ch]">
      <div class="h-3 w-[10ch] rounded bg-black/8 animate-pulse" />
    </td>
    <td class="td-base">
      <div class="h-3 w-[24ch] rounded bg-black/8 animate-pulse" />
    </td>
    <td class="td-base w-[20ch]">
      <div class="h-3 w-[14ch] rounded bg-black/8 animate-pulse" />
    </td>
    <td class="td-base text-right w-[16ch]">
      <div class="h-3 w-[10ch] rounded bg-black/8 animate-pulse ml-auto" />
    </td>
    <td class="td-base">
      <div class="h-5 w-[8ch] rounded-full bg-black/8 animate-pulse" />
    </td>
  </tr>
</template>

<script setup lang="ts">
const { rows = 50 } = defineProps<{ rows?: number }>();
</script>
