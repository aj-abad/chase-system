<template>
  <ScanItemsTable :items="doc?.scan_items ?? []" title="Picklist Items" group-by="supplier" />
</template>

<script setup lang="ts">
import type { Ref } from "vue";
import type { Picklist } from "~/composables/api/types/picklist";

// Read-only scan-progress view embedded in the picklist transaction detail page.
// The interactive scan flow lives at /scan/picklist/[id] and shares the same table.
const doc = inject<Ref<Picklist | null>>("doc")!;
</script>
