<template>
  <div
    v-if="status"
    class="inline-flex items-baseline gap-1.5 text-sm px-2 rounded-full">
    <div class="size-2 rounded-full relative bottom-px" :class="resolved.dot" />
    <span :class="resolved.text">{{ resolved.label }}</span>
  </div>
</template>

<script setup lang="ts">
/**
 * Generic status pill — a colored dot + colored, Title-Cased label. This is the
 * shared primitive behind SharedDocStatusBadge, SharedPayStatusBadge,
 * SmsOrdersStatusBadge and any other status column. Pass a `palette` keyed by
 * the raw status value; an unmapped value falls back to a neutral grey pill so
 * an unexpected status can never crash the table.
 */
interface PaletteEntry {
  dot: string;
  text: string;
  /** Override the auto Title-Cased label (e.g. "Built" for POSTED). */
  label?: string;
}

const props = defineProps<{
  status?: string | null;
  palette: Record<string, PaletteEntry>;
}>();

const FALLBACK: PaletteEntry = { dot: "bg-black/20", text: "text-neutral-400" };

const resolved = computed(() => {
  const raw = props.status ?? "";
  const entry = props.palette[raw] ?? FALLBACK;
  return {
    dot: entry.dot,
    text: entry.text,
    label: entry.label ?? raw.charAt(0) + raw.slice(1).toLowerCase(),
  };
});
</script>
