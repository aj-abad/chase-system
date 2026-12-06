<template>
  <tr class="border-t border-black/5">
    <td class="px-3 py-2 font-mono">{{ selected.id }}</td>
    <td class="px-3 py-2">{{ selected.customer_name }}</td>
    <td class="px-3 py-2 text-right tabular-nums">{{ selected.items_count ?? "—" }}</td>
    <td class="px-3 py-2 text-right tabular-nums">{{ selected.volume ?? "—" }}</td>
    <td class="px-3 py-2 text-right tabular-nums">{{ selected.weight ?? "—" }}</td>
    <td class="px-3 py-2 text-right tabular-nums">
      {{ formatCurrency(selected.os_amount) }}
    </td>
    <td class="px-3 py-2 text-center">
      <button class="text-black/30 hover:text-red-600 cursor-pointer" @click="emit('remove')">
        <PhX class="size-3.5" />
      </button>
    </td>
  </tr>
</template>

<script setup lang="ts">
import { PhX } from "@phosphor-icons/vue";
import type { PicklistSelectedOs } from "~/composables/api/types/picklist";

interface Props {
  selected: PicklistSelectedOs;
}

defineProps<Props>();

const emit = defineEmits<{
  remove: [];
}>();

const { formatCurrency } = useFormatters();
</script>
