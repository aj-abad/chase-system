<template>
  <ScanItemsTable
    :items="scanItems"
    title="Scanned Items"
    group-by="supplier"
    empty-label="No scanned items recorded for this release." />
</template>

<script setup lang="ts">
import type { Ref } from "vue";

// Read-only scanned-items inquiry on the WRR detail page. Sourced from the WRR's
// own released lines (legacy WRR3 → warehouse_manifest_line_items): wrr_no-scoped,
// 100% populated, with scan_qty = the scanned/released qty. Mapped onto the shared
// ScanItem shape so it renders identically to the picklist/scan-device table.
const doc = inject<Ref<{ line_items?: any[] } | undefined>>("doc")!;

const scanItems = computed(() =>
  (doc.value?.line_items ?? []).map((l: any) => ({
    id: l.id,
    item_id: l.item_id,
    item_description: l.item_description,
    uom: l.uom,
    scanned_qty: Number(l.scan_qty) || 0,
    ordered_qty: Number(l.qty) || 0,
    item: l.item,
  })),
);
</script>
