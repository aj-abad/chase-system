<template>
  <SharedStatusBadge :status="payStatus" :palette="palette" />
</template>

<script setup lang="ts">
// Pay statuses — Sales/AR (UNPAID → PAID) and Memo (UNCLAIMED → CLAIMED).
// Thin wrapper over SharedStatusBadge.
const { payStatus } = defineProps<{ payStatus?: string | null }>();

const palette: Record<string, { dot: string; text: string }> = {
  PAID: { dot: "bg-emerald-500", text: "text-emerald-900" },
  CLAIMED: { dot: "bg-emerald-500", text: "text-emerald-900" },
  UNPAID: { dot: "bg-red-500", text: "text-red-900" },
  UNCLAIMED: { dot: "bg-amber-500", text: "text-amber-900" },
};
</script>
