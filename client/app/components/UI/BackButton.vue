<template>
  <button
    class="rounded-full p-1.5 hover:bg-zinc-100 cursor-pointer"
    aria-label="Go back"
    @click="navigateTo(to)">
    <PhArrowLeft class="size-5" />
  </button>
</template>

<script setup lang="ts">
import { PhArrowLeft } from "@phosphor-icons/vue";

defineProps<{
  to: string;
}>();
</script>
