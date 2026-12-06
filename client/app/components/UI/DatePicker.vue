<template>
  <div class="space-y-1.5" :class="containerClass || ''">
    <template v-if="!readonly">
      <label :for="id" :class="srOnly ? 'sr-only' : 'field-label'">{{
        label
      }}</label>

      <PopoverRoot v-model:open="open">
        <PopoverTrigger as-child>
          <button
            :id="id"
            type="button"
            :disabled="disabled"
            class="w-full flex items-center gap-2 rounded-lg border border-black/20 bg-white px-3 py-2 text-sm text-left outline-none focus:border-black focus:ring-2 focus:ring-black/10 focus:ring-offset-2"
            :class="disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'">
            <PhCalendarBlank class="size-4 shrink-0 text-black/40" />
            <span v-if="model" class="tabular-nums">{{ displayText }}</span>
            <span v-else class="text-black/40">{{ placeholder }}</span>
          </button>
        </PopoverTrigger>
        <PopoverPortal>
          <PopoverContent
            :side-offset="6"
            align="start"
            class="z-50 rounded-xl border border-black/10 bg-white p-4 shadow-lg outline-none"
            @open-auto-focus.prevent>
            <CalendarRoot
              :model-value="calendarValue"
              @update:model-value="handleSelect"
              v-model:placeholder="calendarPlaceholder"
              :locale="locale"
              weekday-format="short"
              :fixed-weeks="true"
              v-slot="{ weekDays, grid }">
              <div class="flex items-center justify-between pb-3">
                <CalendarPrev
                  class="inline-flex size-7 items-center justify-center rounded-md hover:bg-black/5 cursor-pointer">
                  <PhCaretLeft :size="14" />
                </CalendarPrev>

                <CalendarHeading class="text-sm font-medium" />

                <CalendarNext
                  class="inline-flex size-7 items-center justify-center rounded-md hover:bg-black/5 cursor-pointer">
                  <PhCaretRight :size="14" />
                </CalendarNext>
              </div>

              <table>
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
                  <tr v-for="(weekDates, wi) in grid[0]?.rows" :key="wi">
                    <CalendarCell
                      v-for="weekDate in weekDates"
                      :key="weekDate.toString()"
                      :date="weekDate">
                      <CalendarCellTrigger
                        :day="weekDate"
                        :month="grid[0]?.value!"
                        class="inline-flex size-8 items-center justify-center rounded-md text-xs data-outside-month:text-black/20 data-selected:bg-black data-selected:text-white data-today:font-bold data-disabled:text-black/15 data-disabled:cursor-not-allowed data-unavailable:line-through data-unavailable:text-black/15 hover:bg-black/5 focus:outline-none focus:ring-1 focus:ring-black/20 cursor-pointer" />
                    </CalendarCell>
                  </tr>
                </tbody>
              </table>
            </CalendarRoot>
          </PopoverContent>
        </PopoverPortal>
      </PopoverRoot>
    </template>
    <template v-else>
      <dl>
        <dt class="field-label">{{ label }}</dt>
        <dd class="field-value">
          {{ displayText || '\u2014' }}
        </dd>
      </dl>
    </template>
  </div>
</template>

<script setup lang="ts">
import {
  PopoverRoot,
  PopoverTrigger,
  PopoverPortal,
  PopoverContent,
  CalendarRoot,
  CalendarHeading,
  CalendarCell,
  CalendarCellTrigger,
  CalendarNext,
  CalendarPrev,
} from "reka-ui";
import { CalendarDate, today, getLocalTimeZone, type DateValue } from "@internationalized/date";
import { PhCalendarBlank, PhCaretLeft, PhCaretRight } from "@phosphor-icons/vue";

defineOptions({ inheritAttrs: false });

const {
  label,
  srOnly = false,
  placeholder = "Pick a date",
  locale = "en",
  disabled = false,
  readonly = false,
} = defineProps<{
  label: string;
  srOnly?: boolean;
  containerClass?: string;
  placeholder?: string;
  locale?: string;
  disabled?: boolean;
  readonly?: boolean;
}>();

const model = defineModel<string | null>();
const open = ref(false);
const id = useId();

const MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

const calendarPlaceholder = ref(today(getLocalTimeZone())) as Ref<DateValue>;

function parseDateStr(value: string) {
  return value.slice(0, 10).split("-").map(Number) as [number, number, number];
}

const calendarValue = computed(() => {
  if (!model.value) return undefined;
  const [y, m, d] = parseDateStr(model.value);
  return new CalendarDate(y, m, d);
});

watch(open, (isOpen) => {
  if (isOpen) {
    calendarPlaceholder.value = calendarValue.value ?? today(getLocalTimeZone());
  }
});

const displayText = computed(() => {
  if (!model.value) return "";
  const [y, m, d] = parseDateStr(model.value);
  return `${MONTHS[m - 1]} ${d}, ${y}`;
});

function handleSelect(date: DateValue | undefined) {
  if (!date) return;
  model.value = `${date.year}-${String(date.month).padStart(2, "0")}-${String(date.day).padStart(2, "0")}`;
  open.value = false;
}
</script>
