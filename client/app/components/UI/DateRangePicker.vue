<template>
  <PopoverRoot v-model:open="open">
    <PopoverTrigger as-child>
      <button
        type="button"
        :disabled="disabled"
        class="bg-white inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium cursor-pointer transition-colors"
        :class="
          hasValue
            ? 'border-black/30 bg-black/5 text-black'
            : 'border-black/15 text-black/50 hover:border-black/30 hover:text-black/70'
        ">
        <PhCalendarBlank class="size-3.5 shrink-0" weight="bold" />
        <span v-if="!hasValue">{{ label }}</span>
        <span v-else>{{ displayText }}</span>
        <PhX
          v-if="hasValue"
          class="size-3 shrink-0 text-black/40 hover:text-black"
          @click.stop="handleClear" />
      </button>
    </PopoverTrigger>
    <PopoverPortal>
      <PopoverContent
        :side-offset="6"
        align="start"
        class="z-50 rounded-xl border border-black/10 bg-white p-4 shadow-lg outline-none "
        @open-auto-focus.prevent>
        <RangeCalendarRoot
          v-model="model"
          v-model:placeholder="placeholder"
          :number-of-months="2"
          :locale="locale"
          weekday-format="narrow"
          :fixed-weeks="true"
          v-slot="{ weekDays, grid }">
          <div class="flex items-center justify-between pb-3">
            <RangeCalendarPrev
              class="inline-flex size-7 items-center justify-center rounded-md hover:bg-black/5 cursor-pointer">
              <PhCaretLeft :size="14" />
            </RangeCalendarPrev>

            <RangeCalendarHeading class="text-sm font-medium" />

            <RangeCalendarNext
              class="inline-flex size-7 items-center justify-center rounded-md hover:bg-black/5 cursor-pointer">
              <PhCaretRight :size="14" />
            </RangeCalendarNext>
          </div>

          <div class="flex gap-6">
            <table v-for="(month, i) in grid" :key="i">
              <thead>
                <tr>
                  <th
                    v-for="day in weekDays"
                    :key="day"
                    class="w-8 pb-2 text-center text-xs font-normal text-black/40">
                    {{ day }}
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(weekDates, wi) in month.rows" :key="wi">
                  <RangeCalendarCell
                    class="border-b border-white "
                    v-for="weekDate in weekDates"
                    :key="weekDate.toString()"
                    :date="weekDate">
                    <RangeCalendarCellTrigger
                      :day="weekDate"
                      :month="month.value"
                      class="inline-flex tabular-nums size-8 items-center justify-center text-xs cursor-pointer calendar-cell" />
                  </RangeCalendarCell>
                </tr>
              </tbody>
            </table>
          </div>
        </RangeCalendarRoot>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<script setup lang="ts">
import {
  PopoverRoot,
  PopoverTrigger,
  PopoverPortal,
  PopoverContent,
  RangeCalendarRoot,
  RangeCalendarHeading,
  RangeCalendarCell,
  RangeCalendarCellTrigger,
  RangeCalendarNext,
  RangeCalendarPrev,
  type DateRange,
} from "reka-ui";
import { today, getLocalTimeZone, type DateValue } from "@internationalized/date";
import { PhCalendarBlank, PhCaretLeft, PhCaretRight, PhX } from "@phosphor-icons/vue";

const {
  label = "Date range",
  locale = "en",
  disabled = false,
} = defineProps<{
  label?: string;
  locale?: string;
  disabled?: boolean;
}>();

const model = defineModel<DateRange>();
const open = ref(false);
const placeholder = ref(today(getLocalTimeZone())) as Ref<DateValue>;

const hasValue = computed(() => model.value?.start && model.value?.end);

watch(open, (isOpen) => {
  if (isOpen) {
    placeholder.value = model.value?.start ?? today(getLocalTimeZone());
  }
});

const MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

const displayText = computed(() => {
  const s = model.value?.start;
  const e = model.value?.end;
  if (!s || !e) return "";

  const sameYear = s.year === e.year;
  const sameMonth = sameYear && s.month === e.month;

  if (sameMonth) {
    // Jan 2-6, 2026
    return `${MONTHS[s.month - 1]} ${s.day}–${e.day}, ${s.year}`;
  }
  if (sameYear) {
    // Jan 2-Feb 6, 2026
    return `${MONTHS[s.month - 1]} ${s.day}–${MONTHS[e.month - 1]} ${e.day}, ${s.year}`;
  }
  // Dec 1, 2025-Jan 2, 2026
  return `${MONTHS[s.month - 1]} ${s.day}, ${s.year}–${MONTHS[e.month - 1]} ${e.day}, ${e.year}`;
});

function handleClear() {
  model.value = { start: undefined, end: undefined };
}
</script>

<style>
@reference "tailwindcss";

.calendar-cell {
  @apply hover:bg-black/5 focus:outline-none focus:ring-1 focus:ring-black/20 cursor-pointer;

  &[data-outside-view] {
    @apply text-black/20;
  }

  &[data-selection-start] {
    @apply bg-black text-white;
    @apply rounded-l-lg;
  }
  &:not([data-highlighted], [data-selected]) {
    @apply rounded-lg;
  }

  &[data-highlighted-start] {
    @apply rounded-l-lg;
  }
  &[data-highlighted-end] {
    @apply rounded-r-lg;
  }
  &[data-selection-end] {
    @apply bg-black text-white;
    @apply rounded-r-lg;
  }
  &[data-highlighted] {
    &:not([data-selection-start]):not([data-selection-end]) {
      @apply bg-black/5;
    }
  }
  &[data-disabled] {
    @apply text-black/15 cursor-not-allowed;
  }
  &[data-unavailable] {
    @apply line-through text-black/15;
  }
  &[data-selected] {
    &:not([data-selection-start]):not([data-selection-end]) {
      @apply bg-black text-white;
    }
  }
}
</style>
