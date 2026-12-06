<template>
  <header
    class="px-4 py-3 bg-white border-b border-black/10 flex items-center justify-between shrink-0">
    <div class="flex items-center gap-3">
      <button
        class="rounded-full p-1.5 hover:bg-zinc-100 cursor-pointer"
        aria-label="Go back"
        @click="navigateTo('/scan/')">
        <PhX class="size-5" />
      </button>
      <div>
        <slot name="heading" />
      </div>
    </div>
    <slot name="actions" />
  </header>
</template>

<script setup lang="ts">
import { PhX } from "@phosphor-icons/vue";
</script>
