<template>
  <button
    type="button"
    class="flex w-full min-w-0 items-center gap-1 cursor-pointer  group"
    :class="justifyClass"
    @click="cycle">
    <span class="truncate min-w-0"><slot /></span>
    <span
      class="shrink-0 text-black/20 transition-colors"
      :class="active ? 'text-black/60' : 'group-hover:text-black/30'">
      <PhSortDescending v-if="active && sortDirection === 'asc'" class="size-3.5" weight="bold" />
      <PhSortAscending v-else-if="active && sortDirection === 'desc'" class="size-3.5" weight="bold" />
      <PhCaretUpDown v-else class="size-3.5" />
    </span>
  </button>
</template>

<script setup lang="ts">
import { PhCaretUpDown, PhSortAscending, PhSortDescending } from "@phosphor-icons/vue";

const props = defineProps<{
  column: string;
  sortBy: string;
  sortDirection: string;
  /** Horizontal alignment of the label + sort caret. Defaults to "left". */
  align?: "left" | "right" | "center";
}>();

const emit = defineEmits<{
  sort: [column: string, direction: string];
}>();

const active = computed(() => props.sortBy === props.column);

const justifyClass = computed(() => {
  switch (props.align) {
    case "right":
      return "justify-end";
    case "center":
      return "justify-center";
    default:
      return "justify-start";
  }
});

function cycle() {
  if (!active.value) {
    emit("sort", props.column, "asc");
  } else if (props.sortDirection === "asc") {
    emit("sort", props.column, "desc");
  } else {
    emit("sort", "", "");
  }
}
</script>
