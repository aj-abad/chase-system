<template>
  <SharedStatusBadge :status="status" :palette="palette" />
</template>

<script setup lang="ts">
// Cheque clearing lifecycle: ON_HAND → DEPOSITED → CLEARED | BOUNCED.
// Thin wrapper over SharedStatusBadge.
const { status } = defineProps<{ status?: string | null }>();

const palette: Record<string, { dot: string; text: string; label?: string }> = {
  ON_HAND: { dot: "bg-zinc-400", text: "text-zinc-600", label: "On hand" },
  DEPOSITED: { dot: "bg-blue-500", text: "text-blue-900" },
  CLEARED: { dot: "bg-emerald-500", text: "text-emerald-900" },
  BOUNCED: { dot: "bg-red-500", text: "text-red-900" },
};
</script>
