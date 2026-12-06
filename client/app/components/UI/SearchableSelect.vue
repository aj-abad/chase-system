<template>
  <div class="space-y-1.5">
    <template v-if="!readonly">
      <label :for="id" :class="srOnly ? 'sr-only' : 'field-label'">{{ label }}</label>
      <ComboboxRoot
        :key="comboboxKey"
        v-model="selectedValue"
        v-model:open="open"
        :filter-function="props.async ? undefined : filterFunction"
        :ignore-filter="props.async"
        :disabled="disabled"
        class="relative">
        <ComboboxAnchor
          class="flex items-center w-full rounded-lg border border-black/20 focus-within:border-black focus-within:ring-2 focus-within:ring-black/10 focus-within:ring-offset-2"
          :class="{ 'opacity-50 cursor-not-allowed': disabled }">
          <ComboboxInput
            :id="id"
            ref="inputRef"
            :display-value="displayValue"
            :class="['w-full outline-none bg-transparent rounded-lg', sizeClasses[props.size]]"
            :placeholder="placeholder || 'Search...'"
            :disabled="disabled"
            @update:model-value="onInputChange"
            @focus="onInputFocus"
            @click="open = true" />
          <div v-if="isSearching" class="px-2 text-black/40">
            <PhSpinner class="size-4 animate-spin" />
          </div>
          <ComboboxTrigger
            v-else
            class="px-2 text-black/40 hover:text-black cursor-pointer"
            :disabled="disabled">
            <PhCaretUpDown class="size-4" />
          </ComboboxTrigger>
        </ComboboxAnchor>
        <ComboboxPortal>
          <ComboboxContent
            position="popper"
            :side-offset="6"
            align="start"
            class="z-300 w-(--reka-combobox-trigger-width) rounded-lg border border-black/10 bg-white shadow-lg">
            <UIScrollArea viewport-class="max-h-60">
              <ComboboxEmpty class="px-3 py-2 text-sm text-black/40">
                {{ emptyText }}
              </ComboboxEmpty>
              <ComboboxItem
                v-for="opt in props.options"
                :key="opt.value"
                :value="opt.value"
                :class="[
                  'flex items-center px-3 py-2 text-sm cursor-pointer hover:bg-zinc-50 data-highlighted:bg-zinc-100 data-[state=checked]:text-black data-[state=checked]:font-medium',
                  opt.muted ? 'text-black/40' : 'text-black/80',
                ]"
                @select="handleSelect(opt.value)">
                <ComboboxItemIndicator>
                  <PhDotOutline weight="fill" class="mr-2 size-5" />
                </ComboboxItemIndicator>
                <span class="inline-flex">{{ opt.label }}</span>
              </ComboboxItem>
            </UIScrollArea>
          </ComboboxContent>
        </ComboboxPortal>
      </ComboboxRoot>
    </template>
    <template v-else>
      <dl>
        <dt class="field-label">{{ label }}</dt>
        <dd class="field-value">
          {{ readonlyLabel }}
        </dd>
      </dl>
    </template>
  </div>
</template>

<script setup lang="ts">
import {
  ComboboxRoot,
  ComboboxAnchor,
  ComboboxInput,
  ComboboxTrigger,
  ComboboxPortal,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxItem,
  ComboboxItemIndicator,
} from "reka-ui";
import { PhCaretUpDown, PhCheck, PhDot, PhDotOutline, PhSpinner } from "@phosphor-icons/vue";

export interface SearchableOption {
  value: string | number;
  label: string;
  /** Render the option dimmed (e.g. out-of-stock items). Still selectable. */
  muted?: boolean;
}

const props = withDefaults(
  defineProps<{
    label: string;
    options: SearchableOption[];
    placeholder?: string;
    disabled?: boolean;
    async?: boolean;
    isSearching?: boolean;
    selectedLabel?: string;
    srOnly?: boolean;
    readonly?: boolean;
    size?: "sm" | "md";
  }>(),
  {
    disabled: false,
    async: false,
    isSearching: false,
    srOnly: false,
    readonly: false,
    size: "md",
  },
);

const sizeClasses: Record<"sm" | "md", string> = {
  md: "px-3 py-2 text-sm",
  sm: "px-2 py-1 text-xs",
};

const emit = defineEmits<{
  select: [value: string | number];
}>();

const selectedValue = defineModel<string | number | null>();
const searchTerm = defineModel<string>("searchTerm", { default: "" });
const open = ref(false);
const id = useId();

const inputRef = ref<{ $el?: HTMLInputElement } | HTMLInputElement | null>(null);
const suppressFocusOpen = ref(false);

// Force ComboboxRoot to re-render when options change for the current value
// This is needed because Reka UI's displayValue only evaluates on value change
const comboboxKey = computed(() => {
  if (!selectedValue.value) return "empty";
  const match = props.options.find((opt) => String(opt.value) === String(selectedValue.value));
  return match ? `resolved-${match.value}` : `pending-${selectedValue.value}`;
});

const emptyText = computed(() => (props.isSearching ? "Searching..." : "No results found."));

const readonlyLabel = computed(() => {
  if (selectedValue.value == null) return "\u2014";
  if (props.selectedLabel) return props.selectedLabel;
  const match = props.options.find((opt) => String(opt.value) === String(selectedValue.value));
  return match?.label || "\u2014";
});

function onInputChange(value: string) {
  if (!props.async) return;
  // Reka UI resets the input to the display value on selection/mount — skip those
  if (selectedValue.value != null && displayValue(selectedValue.value as string | number) === value)
    return;
  searchTerm.value = value;
}

function onInputFocus() {
  // handleSelect refocuses the input after picking an option; suppress the
  // auto-open so the dropdown doesn't immediately reappear.
  if (suppressFocusOpen.value) {
    suppressFocusOpen.value = false;
    return;
  }
  open.value = true;
}

function handleSelect(value: string | number) {
  emit("select", value);
  // Reka UI's portaled popover unmounts on select, dropping focus to
  // document.body — which makes Tab jump back to the top of the page.
  // Pull focus back to the input so Tab continues naturally to the next field.
  suppressFocusOpen.value = true;
  nextTick(() => {
    const r = inputRef.value;
    const el = r instanceof HTMLElement ? r : (r as { $el?: HTMLInputElement } | null)?.$el;
    if (el instanceof HTMLElement) {
      el.focus({ preventScroll: true });
    }
    // Safety net: clear the flag even if the focus event didn't fire
    // (e.g., the input was already focused during keyboard selection).
    // setTimeout 0 lets any synchronous focus event run onInputFocus first.
    setTimeout(() => {
      suppressFocusOpen.value = false;
    }, 0);
  });
}

function displayValue(val: string | number) {
  const fromOptions = props.options.find((opt) => String(opt.value) === String(val))?.label;
  if (fromOptions) return fromOptions;
  if (props.selectedLabel) return props.selectedLabel;
  return "";
}

function focus() {
  const r = inputRef.value;
  const el = r instanceof HTMLElement ? r : (r as { $el?: HTMLInputElement } | null)?.$el;
  if (el instanceof HTMLElement) {
    el.focus();
    open.value = true;
  }
}

defineExpose({ focus });

function filterFunction(values: (string | number)[], term: string) {
  if (!term) return values;
  const t = term.toLowerCase();
  return values.filter((val) => {
    const opt = props.options.find((o) => String(o.value) === String(val));
    return opt?.label.toLowerCase().includes(t);
  });
}
</script>
