<template>
  <PopoverRoot v-if="hasChanges">
    <PopoverTrigger
      class="p-2 rounded-full hover:bg-black/5 text-black/60 hover:text-black/80 transition-colors cursor-pointer"
      aria-label="View changes">
      <PhSwap weight="bold" :size="16" />
    </PopoverTrigger>
    <PopoverPortal>
      <PopoverContent
        side="top"
        :side-offset="8"
        class="z-50 rounded-lg border border-black/10 bg-white shadow-lg p-3 max-w-sm w-max">
        <div class="text-xs" v-for="field in filteredFields" :key="field">
          <span class="py-1 pr-4 text-black/50 font-mono">{{ field }}</span>
          <span> {{ formatValue(oldValues?.[field]) }} </span>
          <span class=" text-black/30">&nbsp; -> &nbsp;</span>
          <span>
            {{ formatValue(newValues?.[field]) }}
          </span>
        </div>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<script setup lang="ts">
import { PhSwap } from "@phosphor-icons/vue";
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from "reka-ui";
import { changedFields, formatValue } from "../diff";

interface Props {
  oldValues: Record<string, unknown> | null;
  newValues: Record<string, unknown> | null;
}

const { oldValues, newValues } = defineProps<Props>();

const filteredFields = computed(() => changedFields(oldValues, newValues));

const hasChanges = computed(() => filteredFields.value.length > 0);
</script>
