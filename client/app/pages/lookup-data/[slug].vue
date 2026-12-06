<template>
  <div v-if="!config" class="p-6">
    <div class="mb-2 flex items-center gap-2 text-sm text-black/40">
      <NuxtLink to="/lookup-data" class="hover:text-black">Maintenance</NuxtLink>
      <span>/</span>
      <span class="text-black">Unknown</span>
    </div>
    <div class="py-12 text-center text-black/40">Lookup table not found.</div>
  </div>

  <!-- Keyed by slug so navigating between tables remounts and rebinds useCrud. -->
  <LookupCrud v-else :key="slug" :config="config" />
</template>

<script setup lang="ts">
import { lookupTables } from "~/config/lookupTables";

const route = useRoute();
const slug = computed(() => route.params.slug as string);
const config = computed(() => lookupTables[slug.value]);
</script>
