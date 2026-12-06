<template>
  <PopoverRoot>
    <PopoverTrigger
      class="p-2 rounded-full hover:bg-black/5 text-black/60 hover:text-black/80 transition-colors cursor-pointer"
      aria-label="View grouped events">
      <PhStack weight="bold" :size="16" />
    </PopoverTrigger>
    <PopoverPortal>
      <PopoverContent
        side="top"
        :side-offset="8"
        class="z-50 rounded-lg border border-black/10 bg-white shadow-lg p-3 max-w-sm w-max max-h-80 overflow-auto">
        <ul class="flex flex-col gap-1.5">
          <li v-for="m in members" :key="m.id" class="text-xs flex items-baseline gap-2">
            <span class="text-black/40 font-mono shrink-0 ">{{ m.time }}</span>
            <span v-if="m.diff.length" class="text-black/80">
              <template v-for="(f, idx) in m.diff" :key="f.field">
                <span class="text-black/50 font-mono">{{ f.field }}</span>
                <span> {{ f.old }} </span>
                <span class=" text-black/30">-></span>
                <span> {{ f.new }}</span>
                <span v-if="idx < m.diff.length - 1" class="text-black/30">, </span>
              </template>
            </span>
            <span v-else class="text-black/80">{{ m.desc }}</span>
          </li>
        </ul>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<script setup lang="ts">
import { PhStack } from "@phosphor-icons/vue";
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from "reka-ui";
import { format } from "date-fns";
import { changedFields, formatValue } from "../diff";
import { memberDescription, type AuditGroupKind } from "../groupable";

interface Props {
  events: AuditTrailEvent[];
  groupKind: AuditGroupKind;
}
const { events, groupKind } = defineProps<Props>();

// Adds/removes have no meaningful field delta — name the row instead. Updates
// and scans render their changed fields (e.g. scanned_qty 3 -> 4).
const showsDiff = computed(() => groupKind === "line-updated" || groupKind === "scan");

const members = computed(() =>
  events.map((e) => ({
    id: e.id,
    time: format(new Date(e.created_at), "h:mm:ss a"),
    desc: memberDescription(e),
    diff: showsDiff.value
      ? changedFields(e.old_values, e.new_values).map((field) => ({
          field,
          old: formatValue(e.old_values?.[field]),
          new: formatValue(e.new_values?.[field]),
        }))
      : [],
  })),
);
</script>
