<template>
  <UIFormSection title="Reconciliation Summary" :default-open="true" :cols="1">
    <div class="col-span-full grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
      <div
        v-for="stat in stats"
        :key="stat.label"
        class="rounded-xl border border-black/10 bg-white px-4 py-3">
        <div class="text-[11px] uppercase tracking-wide text-black/40">{{ stat.label }}</div>
        <div class="mt-1 text-base font-medium tabular-nums" :class="stat.class">
          {{ money(stat.value) }}
        </div>
      </div>

      <div
        class="rounded-xl border px-4 py-3"
        :class="balanced ? 'border-emerald-200 bg-emerald-50/60' : 'border-red-200 bg-red-50/60'">
        <div class="flex items-center gap-1.5 text-[11px] uppercase tracking-wide text-black/40">
          <component :is="balanced ? PhCheckCircle : PhWarningCircle" weight="bold" class="size-3.5" />
          Offset
        </div>
        <div
          class="mt-1 text-base font-medium tabular-nums"
          :class="balanced ? 'text-emerald-700' : 'text-red-600'">
          {{ money(doc?.offset_total) }}
        </div>
        <div class="text-[11px] text-black/40">{{ balanced ? "Balanced" : "Does not reconcile" }}</div>
      </div>
    </div>
  </UIFormSection>
</template>

<script setup lang="ts">
import { PhCheckCircle, PhWarningCircle } from "@phosphor-icons/vue";
import type { DispatchClearing } from "~/composables/api/types/dispatch-clearing";

const doc = inject<Ref<DispatchClearing | undefined>>("doc")!;
const { formatCurrency } = useFormatters();

const money = (v: unknown) => formatCurrency(Number(v ?? 0));

const stats = computed(() => [
  { label: "WRR Released", value: doc.value?.amount_wrr, class: "" },
  { label: "RS Cash", value: doc.value?.rs_cash, class: "" },
  { label: "RS Cheque", value: doc.value?.rs_check, class: "" },
  { label: "Credit Memos", value: doc.value?.amount_cm, class: "" },
  { label: "Credit Notes", value: doc.value?.amount_cn, class: "" },
  { label: "A/R Residual", value: doc.value?.amount_ar, class: "text-amber-700" },
]);

const balanced = computed(() => Math.abs(Number(doc.value?.offset_total ?? 0)) < 0.005);
</script>
