<template>
  <UIScrollArea>
    <div class="p-6 pb-2">
      <header class="mb-6">
        <h1 class="text-2xl font-medium">Reports and Insights</h1>
      </header>
      <div v-if="isLoading" class="text-sm text-black/40">Loading reports…</div>
      <div
        v-for="(group, i) in grouped"
        :key="group.category"
        :class="{ 'mb-4': !!grouped.at(i + 1) }">
        <h2 class="mb-2 text-sm font-medium text-black/50">
          {{ group.category }}
        </h2>
        <ul class="flex flex-col bg-white rounded-xl border border-black/10 overflow-hidden">
          <li v-for="(item, j) in group.items" :key="item.slug">
            <NuxtLink
              :to="`/reports/${item.slug}`"
              class="flex items-center gap-2 px-2 py-2 hover:bg-gray-50"
              :class="{
                'border-t border-t-black/10': !!group.items.at(j) && j > 0,
              }"
              draggable="false">
              <component :is="reportIcon(item.icon)" class="size-4 shrink-0" weight="duotone" />
              <div>
                <h3 class="font-medium text-sm">{{ item.title }}</h3>
              </div>
            </NuxtLink>
          </li>
        </ul>
      </div>
    </div>
  </UIScrollArea>
</template>

<script setup lang="ts">
import type { ReportDefinition } from "~/composables/api/queries/useReports";

const { data: registry, isLoading } = useReportsRegistry();
const reports = computed<ReportDefinition[]>(() => registry.value ?? []);

const grouped = computed(() => {
  const byCategory = new Map<string, ReportDefinition[]>();
  for (const def of reports.value) {
    const cat = def.category || "Other";
    if (!byCategory.has(cat)) byCategory.set(cat, []);
    byCategory.get(cat)!.push(def);
  }
  return [...byCategory.entries()].map(([category, items]) => ({ category, items }));
});
</script>
