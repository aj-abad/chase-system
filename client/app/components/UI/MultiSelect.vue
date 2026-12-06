<template>
  <PopoverRoot v-model:open="open">
    <PopoverTrigger as-child>
      <button
        type="button"
        class="bg-white inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium cursor-pointer transition-colors"
        :class="
          selected.length > 0
            ? 'border-black/30 bg-black/5 text-black'
            : 'border-black/15 text-black/50 hover:border-black/30 hover:text-black/70'
        ">
        <PhFunnel class="size-3.5 shrink-0" weight="bold" />
        <span v-if="selected.length === 0">{{ label }}</span>
        <span v-else-if="selected.length === 1">{{ getLabel(selected[0]!) }}</span>
        <span v-else>{{ selected.length }} selected</span>
        <PhX
          v-if="selected.length > 0"
          class="size-3 shrink-0 text-black/40 hover:text-black"
          @click.stop="handleClear" />
      </button>
    </PopoverTrigger>
    <PopoverPortal>
      <PopoverContent
        :side-offset="6"
        :align="'start'"
        class="z-50 w-56 rounded-xl border border-black/10 bg-white shadow-lg outline-none overflow-hidden"
        @open-auto-focus.prevent>
        <ListboxRoot
          :model-value="selected"
          multiple
          selection-behavior="toggle"
          class="flex flex-col"
          @update:model-value="$emit('update:modelValue', $event as (string | number)[])">
          <div class="border-b border-black/10 overflow-hidden py-2 px-2">
            <!-- Plain input in async mode to avoid Reka UI's built-in client-side filtering -->
            <input
              v-if="props.async"
              ref="asyncSearchEl"
              v-model="search"
              placeholder="Search..."
              class="w-full rounded-md bg-zinc-100 px-2.5 py-1.5 text-xs outline-none placeholder:text-black/30" />
            <ListboxFilter
              v-else
              v-model="search"
              auto-focus
              placeholder="Search..."
              class="w-full rounded-md bg-zinc-100 px-2.5 py-1.5 text-xs outline-none placeholder:text-black/30" />
          </div>
          <ListboxContent>
            <UIScrollArea root-class="max-h-52 w-full" viewport-class="max-h-52">
              <div
                v-if="props.async && props.isSearching"
                class="px-2 py-3 text-center text-xs text-black/40">
                Searching...
              </div>
              <template v-else>
                <ListboxItem
                  v-for="(opt, i) in filteredOptions"
                  :key="opt.value"
                  :value="opt.value"
                  :class="[
                    'flex items-center justify-between text-xs cursor-pointer  py-1.5 px-2',
                    'hover:bg-zinc-100',
                    filteredOptions.at(i + 1) ? 'border-b border-black/6' : '',
                  ]">
                  <span class="truncate">{{ opt.label }}</span>
                  <ListboxItemIndicator>
                    <span class="size-1.5 rounded-full bg-black block ml-4" />
                  </ListboxItemIndicator>
                </ListboxItem>
                <div
                  v-if="filteredOptions.length === 0"
                  class="px-2 py-3 text-center text-xs text-black/40">
                  {{ props.async && !search ? "Type to search..." : "No matches" }}
                </div>
              </template>
            </UIScrollArea>
          </ListboxContent>
        </ListboxRoot>
        <div v-if="selected.length > 0" class="border-t border-black/10 overflow-hidden">
          <button
            type="button"
            class="w-full px-2 py-3 text-xs text-black/50 hover:bg-zinc-100 hover:text-black cursor-pointer rounded-b-lg outline-none focus:bg-zinc-100 focus:text-black"
            @click="
              handleClear();
              open = false;
            ">
            Clear filter
          </button>
        </div>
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
  ListboxRoot,
  ListboxContent,
  ListboxFilter,
  ListboxItem,
  ListboxItemIndicator,
} from "reka-ui";
import { PhFunnel, PhX } from "@phosphor-icons/vue";

export interface MultiSelectOption {
  value: string | number;
  label: string;
}

const props = withDefaults(
  defineProps<{
    label: string;
    options: MultiSelectOption[];
    modelValue: (string | number)[];
    async?: boolean;
    isSearching?: boolean;
  }>(),
  {
    async: false,
    isSearching: false,
  },
);

const emit = defineEmits<{
  "update:modelValue": [value: (string | number)[]];
}>();

const searchTerm = defineModel<string>("searchTerm", { default: "" });

// Defensive alias — Reka UI slot rendering can momentarily pass undefined
const selected = computed(() => props.modelValue ?? []);

const open = ref(false);
const search = ref("");
const asyncSearchEl = ref<HTMLInputElement | null>(null);

// Label cache for async mode — preserves labels when selected items leave search results
const labelCache = ref(new Map<string | number, string>());

// Sync internal search ↔ searchTerm model in async mode
watch(search, (val) => {
  if (props.async) searchTerm.value = val;
});
watch(searchTerm, (val) => {
  if (props.async && search.value !== val) search.value = val;
});

// Cache labels from options whenever selection or options change
watch(
  [() => props.modelValue, () => props.options],
  () => {
    if (!props.async) return;
    for (const val of props.modelValue) {
      const opt = props.options.find((o) => String(o.value) === String(val));
      if (opt) labelCache.value.set(val, opt.label);
    }
  },
  { deep: true },
);

const filteredOptions = computed(() => {
  if (props.async) return props.options;
  if (!search.value) return props.options;
  const term = search.value.toLowerCase();
  return props.options.filter((opt) => opt.label.toLowerCase().includes(term));
});

function getLabel(value: string | number) {
  if (props.async) {
    return (
      labelCache.value.get(value) ??
      props.options.find((opt) => String(opt.value) === String(value))?.label ??
      String(value)
    );
  }
  return props.options.find((opt) => opt.value === value)?.label ?? String(value);
}

function handleClear() {
  emit("update:modelValue", []);
  labelCache.value.clear();
}

// Reset search when popover closes; auto-focus in async mode on open
watch(open, (isOpen) => {
  if (!isOpen) {
    search.value = "";
  } else if (props.async) {
    nextTick(() => asyncSearchEl.value?.focus());
  }
});
</script>
