<template>
  <SharedStatusBadge :status="status" :palette="palette" />
</template>

<script setup lang="ts">
// SMS-message processing statuses. These mirror SmsMessage::STATUS_* on the
// server and are NOT DocumentStatus values. Thin wrapper over SharedStatusBadge.
interface Props {
  status?: string;
}

const palette: Record<string, { dot: string; text: string; label?: string }> = {
  POSTED: { dot: "bg-emerald-500", text: "text-emerald-900", label: "Built" },
  PENDING: { dot: "bg-zinc-400", text: "text-zinc-600", label: "Pending" },
  DUPLICATE: { dot: "bg-amber-500", text: "text-amber-900", label: "Duplicate" },
  INVALID_SALESMAN: { dot: "bg-rose-500", text: "text-rose-900", label: "Invalid salesman" },
  INVALID_CUSTOMER: { dot: "bg-rose-500", text: "text-rose-900", label: "Invalid customer" },
  INVALID_ITEM: { dot: "bg-rose-500", text: "text-rose-900", label: "Invalid item" },
  INVALID_TRX: { dot: "bg-rose-500", text: "text-rose-900", label: "Invalid type" },
  UNROUTED: { dot: "bg-indigo-500", text: "text-indigo-900", label: "Bad-order" },
  UNPARSEABLE: { dot: "bg-rose-500", text: "text-rose-900", label: "Unparseable" },
};

const { status } = defineProps<Props>();
</script>
