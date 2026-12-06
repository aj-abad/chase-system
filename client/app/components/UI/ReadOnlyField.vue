<template>
  <dl>
    <dt class="field-label">{{ label }}</dt>
    <dd class="field-value text-black/70" :class="{ 'tabular-nums': isNumeric }">
      {{ displayValue }}
    </dd>
  </dl>
</template>

<script setup lang="ts">
const props = defineProps<{
  label: string;
  value?: string | number | null;
  format?: "text" | "number" | "currency" | "date" | "integer";
}>();

const { formatCurrency } = useFormatters();

const isNumeric = computed(() => props.format === "number" || props.format === "currency");

const displayValue = computed(() => {
  if (props.value === null || props.value === undefined || props.value === "") return "\u2014";
  if (props.format === "currency" && typeof props.value === "number") {
    return formatCurrency(props.value);
  }
  if (props.format === "number" && typeof props.value === "number") {
    return props.value.toLocaleString("en", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  if (props.format === "integer" && typeof props.value === "number") {
    return props.value.toLocaleString("en", { maximumFractionDigits: 0 });
  }
  if (props.format === "date") {
    const d = new Date(String(props.value));
    if (isNaN(d.getTime())) return String(props.value);
    return d.toLocaleString("en", {
      month: "short",
      day: "numeric",
      year: "numeric",
      hour: "numeric",
      minute: "2-digit",
    });
  }
  return String(props.value);
});
</script>
