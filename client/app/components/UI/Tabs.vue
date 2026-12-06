<template>
  <TabsRoot v-model="model" class="flex flex-col">
    <TabsList :class="['flex px-4 shrink-0 z-5 w-[calc(100%-0.5rem)] bg-white rounded-xl border border-black/10 ', listClass]">
      <TabsTrigger
        v-for="tab in tabs"
        :key="tab.value"
        :value="tab.value"
        class="pl-0 pr-4 py-2.5 text-sm text-left font-medium text-black/50 hover:text-black cursor-pointer border-b-2 border-transparent data-[state=active]:text-black data-[state=active]:border-black">
        {{ tab.label }}
      </TabsTrigger>
    </TabsList>
    <div class="pt-4">
      <TabsContent v-for="tab in tabs" :key="tab.value" :value="tab.value">
        <slot :name="tab.value" />
      </TabsContent>
    </div>
  </TabsRoot>
</template>

<script setup lang="ts">
import { TabsRoot, TabsList, TabsTrigger, TabsContent } from "reka-ui";

export interface TabItem {
  value: string;
  label: string;
}

defineProps<{
  tabs: TabItem[];
  listClass?: string;
}>();

const model = defineModel<string>();
</script>
