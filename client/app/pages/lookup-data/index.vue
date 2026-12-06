<template>
  <UIScrollArea>
    <div class="p-6">
      <header class="mb-6">
        <h1 class="text-2xl font-medium">Maintenance</h1>
        <p class="mt-1 text-sm text-black/50">Manage lookup and reference tables.</p>
      </header>

      <div v-for="cat in lookupCategories" :key="cat.key" class="mb-4">
        <h2 class="mb-2 text-sm font-medium text-black/50">{{ cat.label }}</h2>
        <div class="flex max-w-5xl">
          <ul class="grid w-full grid-cols-3 gap-2">
            <li v-for="(config, slug) in tablesInCategory(cat.key)" :key="slug">
              <NuxtLink
                :to="`/lookup-data/${slug}`"
                class="bg-white border border-black/10 hover:bg-gray-50 p-3 rounded-xl flex items-start gap-3"
                draggable="false">
                <component
                  :is="lookupCardMeta[slug]?.icon ?? LOOKUP_CARD_FALLBACK_ICON"
                  class="size-6 mt-0.5 shrink-0"
                  weight="duotone" />
                <div>
                  <h3 class="font-medium leading-tight mb-0.5">{{ config.name }}</h3>
                  <p v-if="lookupCardMeta[slug]?.description" class="text-sm text-black/40">
                    {{ lookupCardMeta[slug]?.description }}
                  </p>
                </div>
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </UIScrollArea>
</template>

<script setup lang="ts">
import { lookupTables, lookupCategories } from "~/config/lookupTables";
import { lookupCardMeta, LOOKUP_CARD_FALLBACK_ICON } from "~/config/lookupCardMeta";

function tablesInCategory(category: string) {
  return Object.fromEntries(
    Object.entries(lookupTables).filter(
      ([, config]) => config.category === category && !config.hidden,
    ),
  );
}
</script>
