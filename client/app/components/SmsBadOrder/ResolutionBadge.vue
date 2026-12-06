<template>
  <SharedStatusBadge :status="normalized" :palette="palette" />
</template>

<script setup lang="ts">
// Review state of an AB bad-order SMS. NULL resolution = pending review.
// Thin wrapper over SharedStatusBadge (null normalizes to PENDING so the pill
// always renders).
const { resolution } = defineProps<{ resolution?: string | null }>();

const palette: Record<string, { dot: string; text: string; label?: string }> = {
  PENDING: { dot: "bg-indigo-500", text: "text-indigo-900", label: "Pending" },
  RESOLVED: { dot: "bg-emerald-500", text: "text-emerald-900" },
  DISMISSED: { dot: "bg-zinc-400", text: "text-zinc-600" },
};

const normalized = computed(() => (resolution ? resolution.toUpperCase() : "PENDING"));
</script>
