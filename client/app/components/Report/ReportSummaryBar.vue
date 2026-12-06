<template>
  <div
    class="shrink-0 flex flex-wrap items-center justify-between gap-x-6 gap-y-2 rounded-xl border border-black/10 bg-white px-4 py-2.5">
    <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-xs text-black/50 tabular-nums">
      <span v-if="!totals.length" class="text-black/30">No totals for this report.</span>
      <span v-for="t in totals" :key="t.key" class="flex items-baseline gap-1.5">
        {{ t.label }}
        <span class="font-semibold text-black/80">{{ formatTotal(t) }}</span>
      </span>
    </div>

    <div class="flex items-center gap-1 shrink-0">
      <UIButton size="xs" variant="secondary" :disabled="disabled" @click="emit('export', 'pdf')">
        <template #prepend><PhFilePdf weight="bold" /></template>PDF
      </UIButton>
      <UIButton size="xs" variant="secondary" :disabled="disabled" @click="emit('export', 'xlsx')">
        <template #prepend><PhFileXls weight="bold" /></template>Excel
      </UIButton>
      <UIButton size="xs" variant="secondary" :disabled="disabled" @click="emit('export', 'csv')">
        <template #prepend><PhFileCsv weight="bold" /></template>CSV
      </UIButton>
    </div>
  </div>
</template>

<script setup lang="ts">
import { PhFilePdf, PhFileXls, PhFileCsv } from "@phosphor-icons/vue";

interface TotalEntry {
  key: string;
  label: string;
  value: number;
  /** Column format the total inherits (currency | number | percent). */
  format?: string;
}

defineProps<{
  totals: TotalEntry[];
  /** No rows → nothing to export. */
  disabled?: boolean;
}>();

const emit = defineEmits<{ export: [format: "pdf" | "xlsx" | "csv"] }>();

const { formatCurrency, formatPercentage } = useFormatters();

// Totals respect their column's format — a qty total renders as a plain number,
// not as currency (the old header hard-coded currency for every total).
function formatTotal(t: TotalEntry): string {
  if (t.format === "number")
    return Number(t.value).toLocaleString("en", { maximumFractionDigits: 2 });
  if (t.format === "percent") return formatPercentage(t.value);
  return formatCurrency(t.value);
}
</script>
